# Pennywhere

Know where every penny went. Pennywhere turns bank statement PDFs into a real ledger. To learn how each part works, read [the module guides](docs/modules/README.md). For what comes next, see [the build plan](docs/build-plan.md).

## Run it

Needs PHP 8.3+, Composer, MySQL and Node. Statement import also needs `qpdf` and `pdftotext`.

```sh
# Backend, http://localhost:8000
cd backend
composer install
cp .env.example .env        # first time only; then fill in the DB_ values
php artisan key:generate    # first time only
php artisan migrate --seed  # also adds the roles and banks
php artisan app:create-admin # optional: makes an admin
php artisan dev              # the server, plus the worker that reads statements

# Frontend, http://localhost:5173 (open this one)
cd frontend
npm install
npm run dev
```

PHP often limits uploads to 2 MB. For larger statements, raise `upload_max_filesize` in `php.ini`.

## Check it

Backend tests use a separate MySQL database named `expense_tracker_test`, which must exist. They wipe it on each run.

```sh
cd backend  && php artisan test && vendor/bin/pint --test
cd frontend && npm run typecheck && npm run lint && npm test && npm run build
```
