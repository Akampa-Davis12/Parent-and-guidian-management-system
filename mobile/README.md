# Parent and Guardian Mgt System (PGMS) mobile app

The app uses Expo SDK 58.

This Expo/React Native app connects to the existing PGMS PHP API. It never
connects directly to MySQL. Native apps store the bearer token using Expo
SecureStore; web stores it for the current browser tab using `sessionStorage`.
The app uses the same school database and PHP authorization rules as the site.

## Run locally

1. Install Node.js and the Expo Go app (or Android Studio / Xcode for a native
   simulator).
2. From the project root, install dependencies and start the app:

   ```powershell
   npm --prefix .\mobile install
   $env:PGMS_ALLOW_CLEARTEXT_DEV = "true"
   npm --prefix .\mobile start
   ```

   The app picks the API host automatically: Android emulator uses
   `10.0.2.2`, iOS simulator uses `localhost`, and a physical device uses the
   host address Expo is connected to. Your phone and computer must be on the
   same Wi-Fi network. If needed, explicitly set
   `$env:EXPO_PUBLIC_API_URL = "http://YOUR_COMPUTER_LAN_IP/pgms_website/api/v1"`
   before starting Expo (for example, `http://10.40.1.136/pgms_website/api/v1`).
   Use a production HTTPS API URL for release builds. The cleartext flag enables
   local HTTP for development; keep it unset for production builds.
4. Confirm `GET /health` is reachable, Apache is running, and the API token
   migration in `../api/v1/migration.sql` has been applied.
5. Sign in as a parent/guardian or staff member using the website account.

To run in a browser, use `npm --prefix .\mobile run web`. The web app defaults
to the local API URL; set `EXPO_PUBLIC_API_URL` as above if the API is hosted
elsewhere. Browser storage is not equivalent to native secure storage.
The PHP API permits browser requests from localhost for development. For a
web app hosted on another origin, set the server environment variable
`PGMS_CORS_ORIGINS` to a comma-separated list of exact allowed origins
(including scheme and port, such as `https://school.example.com`).

Builds must use an HTTPS API URL outside local development. Do not put database
credentials or production secrets in the app.

## Screens

The role-aware app includes parent dashboard/linked children/profile, UGX fee
statements, payment notices, finance messages, consent responses, appointments,
school announcements and meetings. Bursar and administrator accounts can manage
charges, record received payments, confirm or reject parent notices, and reply to
finance conversations. Parent finance responses are scoped to active linked
children. Payment notices do not reduce balances until confirmed by a bursar;
online checkout is not enabled. Staff access
is filtered by role and includes student, parent, staff, class, appointment,
consent, message, announcement, meeting, feedback, discussion-note, and audit
views where the existing API grants access. Create forms use the corresponding
PHP API endpoints, which enforce server-side capabilities. Authorized staff
can manage parent portal accounts, including locking and reactivating them, and
can edit and archive/restore students and parents from the mobile list screens.
Archived records are hidden by default; authorized staff can toggle their
visibility to restore them.
The parent/student linking form selects active people by name and submits their
record IDs to the API.

Administrators, head teachers, and class teachers can also load and save daily
attendance from the **Attendance** tab. Class teachers are restricted to their
assigned class, and attendance is saved through the authenticated PHP API.
