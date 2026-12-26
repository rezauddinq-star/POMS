# Post Office Management System
Core PHP 8, MySQL, Bootstrap 5 (CDN, needs internet).

## Install
1. Install XAMPP (PHP 8+). Start Apache and MySQL.
2. Copy the `POMS` folder into `C:\xampp\htdocs\`.
3. In phpMyAdmin (http://localhost/phpmyadmin), Import `database/database.sql`.
4. If MySQL has a password, edit `config/database.php`.
5. Open http://localhost/POMS/ and create the first admin account. Add staff under Users.

## Structure
`module.php` handles add, view, edit, delete, search and pagination for all record types.
Fields and permissions are defined in `includes/functions.php`.

## Permissions
Staff: register and view customers, letters, parcels and transfers; edit letters and parcels (including status); run reports. No delete, employees or users.

## Test checklist
Admin and staff login; each module add/view/edit/delete/search; duplicate CNIC; reports and print to PDF;
staff opening module.php?m=users (must be denied); deactivated account; logout then Back and reload.
