# A version that passes its first test, and then fails about one request in five of the visitors who get it.
# Only for the rehearsal, which expects everyone to be sent back to the old version.
ARG WEB_IMAGE
FROM ${WEB_IMAGE}
USER root
RUN sed -i \
    -e 's|^http {|http {\n    split_clients $request_id $unlucky { 27% 1; * 0; }\n    map "$unlucky $http_cookie" $fails { default 0; "~^1 .*release_" 1; }|' \
    -e 's|^\( *\)include fastcgi_params;|\1if ($fails) { return 500; }\n&|' \
    /etc/nginx/nginx.conf \
    && grep -q 'return 500' /etc/nginx/nginx.conf
USER nginx
RUN nginx -t
