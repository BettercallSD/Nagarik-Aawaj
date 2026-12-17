# Backend setup

You need PHP 8.1 or newer with the `pdo_mysql` and `mbstring` extensions, and MySQL 8.
Run every command from the project's root folder, in PowerShell.

1. Install MySQL Server from <https://dev.mysql.com/downloads/mysql/>, keep port 3306, and remember the root password you choose.
2. Create your settings file, then put that password after `DB_PASSWORD=` in `backend/.env`:

   ```powershell
   Copy-Item backend/.env.example backend/.env
   ```

3. Create the database, tables and sample data:

   ```powershell
   php backend/bin/migrate.php --seed
   ```

4. Start the API and leave the window open:

   ```powershell
   php -S 127.0.0.1:8000 -t backend/public backend/public/index.php
   ```

5. Open <http://127.0.0.1:8000/api/health>. `"database":"connected"` means Phase 3's milestone is reached.

6. Create your administrator account. It asks for a name, email and password:

   ```powershell
   php backend/bin/create-admin.php
   ```

   Staff accounts are then created by this administrator, and citizens register themselves.

## Endpoints

Login and account endpoints are in [api-auth.md](api-auth.md).

| Method and path | Returns |
|---|---|
| `GET /api/health` | Whether PHP can query MySQL |
| `GET /api/wards` | All wards, without boundaries |
| `GET /api/wards/{id}` | One ward, with its GeoJSON boundary |
| `GET /api/departments` | All departments |
| `GET /api/categories` | All categories; filter with `?department_id=2` |

Success: `{"success": true, "data": ...}`

Error: `{"success": false, "error": {"code": "...", "message": "..."}}`. Validation errors (422) also have `error.fields`, with one message per field.

## How a request travels

`public/index.php` → `routes/api.php` → role and CSRF checks in `middleware/` → a controller → a model → MySQL, then back out as JSON.

## Updating after a pull

When a teammate adds a migration (for example `006_create_password_resets.sql`), run this once after `git pull`:

```powershell
php backend/bin/migrate.php
```

Also compare `backend/.env.example` with your `backend/.env` and copy over any new lines, such as `MAIL_DRIVER=log`.

After migration 006, everyone who was logged in has to log in again. That's expected.

## Changing the database

Never edit a migration a teammate has already run. Add the next numbered file in `database/migrations/` and run `php backend/bin/migrate.php`.
