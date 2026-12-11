# Acme Legacy import

Sample DeskMethod importer `acme/legacy-import`: it imports the clients of a fictional billing platform, Acme Legacy, that serves them as JSON at `https://<host>/api/clients`. Copy this folder to `modules/addons/acme-legacy-import` in your installation, then run `php artisan platform:install-module acme/legacy-import`. The importer appears in **Imports** (`/admin/imports`).

See the [main README](../../README.md) and [Importers](https://developers.deskmethod.com/module-types/importers).
