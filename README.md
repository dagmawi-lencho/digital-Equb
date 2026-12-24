# digital-Equb

Digital Equb is a local PHP app for Fayda-based member registration and a simple admin dashboard.

## Run locally

1. Copy `php.ini.example` to `php.ini` and set `extension_dir` to your PHP `ext` folder.
2. Start the server:

```bat
start-server.bat
```

3. Open http://127.0.0.1:8080/register.php
4. Log in to admin at http://127.0.0.1:8080/admin/login.php and add the Fayda API key in Settings.

Default admin login is `admin` / `admin123`. Change it after first login.

The SQLite database, session files, and member photos stay in `data/` and are not committed.
