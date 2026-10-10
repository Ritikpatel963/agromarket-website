# Admin MySQL setup

The active admin uses MySQL through PHP PDO. It needs PHP's `pdo_mysql` extension; it has no Composer package dependencies. This admin uses a dedicated `agromarket_admin` database by default to avoid colliding with the separate legacy application in `OldAgaro/admin`.

## Create the database

Run `database.sql` using a MySQL account that can create databases and tables:

```powershell
mysql -u root -p -e "source database.sql"
```

Create a separate MySQL user with access to `agromarket_admin` for the web application. Do not use the database administrator account in the site.

For example, replace the password placeholder with a private, strong password:

```sql
CREATE USER 'agromarket_admin'@'127.0.0.1' IDENTIFIED BY 'replace-with-a-private-password';
GRANT SELECT, INSERT, UPDATE, DELETE ON agromarket_admin.* TO 'agromarket_admin'@'127.0.0.1';
```

## Configure the connection

Set these variables in the PHP/web-server process:

- `AGROMARKET_MYSQL_HOST` (defaults to `127.0.0.1`)
- `AGROMARKET_MYSQL_DATABASE` (defaults to `agromarket_admin`)
- `AGROMARKET_MYSQL_USERNAME` (required)
- `AGROMARKET_MYSQL_PASSWORD` (may be empty for a local development account)

Alternatively, return these keys from the project-local `config.local.php`: `mysql_host`, `mysql_database`, `mysql_username`, and `mysql_password`. Keep credentials out of source control.

Example for a local PowerShell process:

```powershell
$env:AGROMARKET_MYSQL_HOST = "127.0.0.1"
$env:AGROMARKET_MYSQL_DATABASE = "agromarket_admin"
$env:AGROMARKET_MYSQL_USERNAME = "agromarket_admin"
$env:AGROMARKET_MYSQL_PASSWORD = "set-a-private-password"
```

Restart the PHP/web-server process after configuring it. The connection is checked when the admin signs in. Create the first administrator with a password hash generated locally:

```powershell
php -r "echo bin2hex(random_bytes(16)), PHP_EOL; echo password_hash('replace-with-a-strong-password', PASSWORD_DEFAULT), PHP_EOL;"
```

Use those generated values in this SQL, along with the desired name and email:

```sql
INSERT INTO admins (id, name, email, password, role, status)
VALUES ('32-character-hex-id', 'Admin Name', 'admin@example.com', 'generated-password-hash', 'super_admin', 'active');
```

## Data migration

Changing the connection does not copy existing records. Export/import any existing admins, leads, categories, and blog posts into the corresponding tables before switching production traffic if those records must be retained. IDs remain 32-character hexadecimal strings, and deleting a blog category automatically unassigns its posts.
