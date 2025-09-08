Setup (XAMPP/LAMP/WAMP):

1) Create DB
   - Open phpMyAdmin
   - Create a database named `logistics_db`
   - Import `schema.sql` (this file will create tables + sample data)

2) Files
   - Copy ALL files from this folder into your web root (e.g. htdocs/logistics/)
     * index.php
     * db.php
     * schema.sql

3) Credentials
   - If your MySQL username/password is different, edit `db.php` accordingly.

4) Run
   - Visit http://localhost/logistics/index.php  (or your chosen folder path)

Notes:
- Charts and cards load data directly from MySQL.
- You can modify seed data in `schema.sql` then re-import, or edit tables via phpMyAdmin.
