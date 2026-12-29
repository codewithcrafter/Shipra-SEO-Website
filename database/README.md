# Database setup

1. In phpMyAdmin, select Import and import `database.sql`. All core tables use `CREATE TABLE IF NOT EXISTS`, so existing records are retained.
2. For an existing installation, also import `admin-upgrade.sql`. It adds the category, enquiry read-state and settings tables without dropping or altering existing records. It is safe to import again.
3. Copy `config/config.example.php` to `config/config.php` and enter the local MySQL credentials. The existing local credentials were preserved.
4. Visit `/admin/setup.php` once. This setup page only works while there are no administrators. It creates the first Super Admin from a name, email, and password you provide; there is no public default password.
5. Sign in at `/admin/login.php`.

Apache must serve the project as `http://localhost/shipra-website/` (or update `APP_BASE_PATH`). Enable `mod_rewrite` and `AllowOverride All` so managed blog URLs work. PHP needs PDO MySQL and file uploads enabled. The untouched original `blog.html` remains available; the database driven listing is at `blog.php` until Apache is configured to rewrite `/blog.html` to it. The database blog links use `/blog/{slug}`.
