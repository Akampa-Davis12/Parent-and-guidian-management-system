# PGMS website

The project is organized into two main folders:

- `frontend/` contains the PHP pages and styles/assets served to site visitors.
- `backend/` contains database/authentication code, the SQL schema, and database setup.
- `api/v1/` contains the versioned JSON API used by the mobile app.
- `mobile/` contains the React Native Expo app for parents/guardians and school staff.

The root `.htaccess` keeps the existing page URLs working while routing requests to `frontend/`. It also prevents direct web requests to backend files. Apache's `mod_rewrite` must be enabled and `.htaccess` overrides must be allowed.

Run the site through Apache as before. To initialize the database, open `setup_database.php` through the local site.

See [`api/API_CATALOG.md`](./api/API_CATALOG.md) for the mobile API base URLs, authentication instructions, and endpoint list.
See [`mobile/README.md`](./mobile/README.md) for Expo setup and platform-specific API URLs.

## Fees and payments

For an existing database, import [`backend/database/fees_migration.sql`](./backend/database/fees_migration.sql) into `school_parent_db` with phpMyAdmin before using the finance pages. The website also checks and creates the finance schema during startup; its database account needs permission to alter tables and create tables.

Finance amounts are displayed in Ugandan shillings (UGX) as whole shillings. Create a staff account with the **Bursar** role in Staff Management. Parents can view charges and confirmed receipts, submit payment details for an offline payment made through a school-approved method, and message the bursar. A payment notice remains pending and does not reduce the balance until the bursar confirms receipt. Online checkout is not enabled; it requires selecting and integrating a payment provider.

For local XAMPP development, the API base URL is `http://localhost/pgms_website/api/v1`.

## Attendance

Attendance is available to administrators, head teachers, and class teachers from the **Attendance** link in the staff navigation. Class teachers can mark attendance only for their assigned class. To open it directly on a local XAMPP installation, sign in and visit `http://localhost/pgms_website/attendance.php`. The attendance table is created automatically on startup; to initialize or update the database manually, open `http://localhost/pgms_website/setup_database.php`.
