# Versions that are broken on purpose. Only for the rehearsal, which expects everyone to be sent back.
ARG WEB_IMAGE
ARG API_IMAGE

# Passes its first test, and then fails about one request in four.
FROM ${WEB_IMAGE} AS sometimes
USER root
RUN sed -i \
    -e 's|^http {|http {\n    split_clients $request_id $unlucky { 27% 1; * 0; }\n    map "$unlucky $http_cookie" $fails { default 0; "~^1 .*release_" 1; }|' \
    -e 's|^\( *\)include fastcgi_params;|\1if ($fails) { return 500; }\n&|' \
    /etc/nginx/nginx.conf \
    && grep -q 'return 500' /etc/nginx/nginx.conf
USER nginx
RUN nginx -t

# Only the budgets fail. Our own requests never ask for those.
FROM ${WEB_IMAGE} AS one-page
USER root
RUN sed -i 's|^\( *\)include fastcgi_params;|\1if ($uri = /api/budgets) { return 500; }\n&|' /etc/nginx/nginx.conf \
    && grep -q 'return 500' /etc/nginx/nginx.conf
USER nginx
RUN nginx -t

# The worker runs, but does none of its jobs.
FROM ${API_IMAGE} AS worker
USER root
RUN sed -i '2i case "$*" in *queue:work*) trap "exit 0" QUIT TERM; while true; do sleep 1; done ;; esac' /app/docker/start.sh
USER www-data

# Renames a column that the version before it still uses.
FROM ${API_IMAGE} AS database
USER root
COPY <<'PHP' /app/database/migrations/2099_01_01_000000_rename_a_column.php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('budgets', fn (Blueprint $table) => $table->renameColumn('amount', 'most'));
    }
};
PHP
RUN chmod 644 /app/database/migrations/2099_01_01_000000_rename_a_column.php
USER www-data
