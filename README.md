# digital-Equb

Digital Equb is a local PHP and SQLite platform for Fayda-based member registration, Super Admin operations, and member dashboards.

**Team:** Hikma Mustefa, Dagmawi Lencho, Biniam Selamu, Yeyis Tsegaye, Elroie Girma, Henok Abebe

Lecture notes: `docs/LECTURE.md` and `docs/notes.html`  
Lecture slides: `docs/lecture.html`  
PDF: `docs/Digital-Equb-Presentation.pdf`  
Live presentation: https://digitalequb.yegnarideservice.com/docs/lecture.html  
Live speaker notes: https://digitalequb.yegnarideservice.com/docs/notes.html  
Live PDF: https://digitalequb.yegnarideservice.com/docs/Digital-Equb-Presentation.pdf

## Run locally

1. Copy `php.ini.example` to `php.ini` and set `extension_dir` to your PHP `ext` folder.
2. Start the server:

```bat
start-server.bat
```

3. Open http://127.0.0.1:8080/register.php
4. Member dashboard: http://127.0.0.1:8080/app/index.php
5. Super Admin: http://127.0.0.1:8080/admin/login.php

Default admin login is `admin` / `admin123`. Change it after first login.

Fayda credentials stay on the server. Add or rotate the API key from Admin → Settings → API Integrations.

The SQLite database, session files, member photos, Equb images, and branding uploads stay in `data/` and are not committed.
