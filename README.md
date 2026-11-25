# GETMS Management Preview — complete source package

This is the management preview, not the full approved GETMS application. Local fictional data only; mandatory MFA and training workflows are not implemented.

Extract into a new folder, open the folder containing composer.json, run composer install. Copy the original .env from your working installation (preserve APP_KEY); otherwise copy .env.example to .env, configure database credentials, and generate a key only for a new environment. Back up the database, then run php artisan optimize:clear, php artisan migrate, php artisan serve. Existing administrator accounts are preserved. For a new empty database only, provision an administrator with php artisan getms:provision-dev-admin.

PHP 8.5 recommended for the included lock file. No vendor directory or secrets included.
