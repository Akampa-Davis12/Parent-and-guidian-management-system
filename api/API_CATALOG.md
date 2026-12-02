# PGMS mobile API v1

## Base URL

For a local XAMPP installation:

```text
http://localhost/pgms_website/api/v1
```

On an Android emulator, use:

```text
http://10.0.2.2/pgms_website/api/v1
```

On a physical phone, replace `localhost` with the computer's LAN IP address, for example `http://192.168.1.20/pgms_website/api/v1`. The phone and computer must be on the same network, Apache must be reachable through the firewall, and the address must use your actual computer IP. For production, use your hosted HTTPS domain, such as `https://school.example.com/api/v1`.

## Authentication

Sign in using `POST /auth/login` with a JSON body:

```json
{
  "username": "your-account",
  "password": "your-password",
  "account_type": "parent"
}
```

`account_type` is `parent` or `staff`; it may be omitted when the username is unique across both account types. A successful response includes a 30-day bearer token. Send it on protected requests as:

```text
Authorization: Bearer <access_token>
```

Call `POST /auth/logout` to revoke the current token. Use HTTPS in production and keep access tokens out of logs and public app code.

## Endpoints

All request/response bodies use JSON. Collection routes accept optional `limit` (1–100, default 50) and `offset` query parameters.

| Method | Path | Access | Purpose |
|---|---|---|---|
| GET | `/health` | Public | Check API availability |
| GET | `/dashboard` | Staff with dashboard access | Role-specific dashboard counts |
| GET, POST | `/attendance` | Staff with attendance access | Load or save daily attendance for a class; class teachers are limited to their assigned class |
| POST | `/auth/login` | Public | Sign in parent or staff; returns bearer token |
| GET | `/auth/me` | Bearer token | Get signed-in account |
| POST | `/auth/logout` | Bearer token | Revoke current token |
| GET | `/announcements` | Public | Current school-wide announcements |
| GET, POST | `/classes` | Public GET; authorized staff POST | List or create classes |
| GET | `/staff-directory` | Public | Public staff names and positions |
| GET | `/meetings` | Public | Upcoming meetings |
| GET | `/terms` | Public | School terms |
| GET | `/feedback` | Staff with feedback access | View feedback |
| POST | `/feedback` | Public | Submit feedback |
| GET | `/fees` | Staff with `fees.manage` (Administrator or Bursar) | View balances, charges, payments, and finance messages |
| POST | `/fees/charges` | Staff with `fees.manage` | Add a UGX fee charge |
| POST | `/fees/payments` | Staff with `fees.manage` | Record a received payment and issue a receipt |
| POST | `/fees/payments/{payment_id}/confirm` | Staff with `fees.manage` | Confirm a parent payment notice and issue a receipt |
| POST | `/fees/payments/{payment_id}/reject` | Staff with `fees.manage` | Reject a parent payment notice with a reason |
| POST | `/fees/messages` | Staff with `fees.manage` | Reply to a parent finance conversation |
| GET | `/me` | Parent token | Parent profile and linked children |
| PATCH | `/me/profile` | Parent token | Update parent contact/profile fields |
| GET | `/me/fees` | Parent token | View charges, confirmed receipts, payment notices, balances, and finance messages for linked children |
| POST | `/me/fees/payments` | Parent token | Submit an offline payment notice for bursar confirmation |
| POST | `/me/fees/messages` | Parent token | Start or reply to a finance conversation for a linked child |
| GET, POST | `/me/messages` | Parent token | List messages / start a conversation with a linked child or reply to an owned thread |
| GET | `/me/consents` | Parent token | List consent requests for linked children |
| PATCH | `/me/consents/{consent_id}` | Parent token | Respond `Granted` or `Denied` |
| GET | `/students` | Staff with student access; class teachers see assigned class | List students |
| POST | `/students` | Staff with student-management access | Add a student |
| PATCH | `/students/{student_id}` | Staff with student-management access | Update a student |
| POST | `/students/{student_id}/archive` | Staff with student-management access | Archive a student |
| POST | `/students/{student_id}/restore` | Staff with student-management access | Restore an archived student |
| GET | `/parents` | Staff with parent access | List parent records |
| POST | `/parents` | Staff with parent-registration access | Register a parent; optionally create their portal account |
| PATCH | `/parents/{parent_id}` | Staff with contact-update access | Update a parent contact record |
| POST | `/parents/{parent_id}/archive` | Staff with parent-registration access | Archive a parent record |
| POST | `/parents/{parent_id}/restore` | Staff with parent-registration access | Restore an archived parent record |
| GET | `/parent-accounts` | Staff with parent-account-management access | List parent portal accounts and their status |
| POST | `/parent-accounts/{account_id}/lock` | Staff with parent-account-management access | Lock a parent portal account |
| POST | `/parent-accounts/{account_id}/activate` | Staff with parent-account-management access | Activate a locked parent portal account |
| GET | `/staff-accounts` | Staff with staff-management access | List staff accounts and their status |
| POST | `/staff-accounts/{user_id}/lock` | Staff with staff-management access | Lock a staff account; administrator accounts remain active |
| POST | `/staff-accounts/{user_id}/activate` | Staff with staff-management access | Activate a staff account |
| GET, POST | `/staff` | Staff with staff-management access | List staff records / create staff member and account |
| POST | `/parent-student-links` | Staff with student-link access | Create or update a parent/child relationship with role-checked permissions |
| GET | `/parent-student-link-options` | Staff with student-link access | List active parent and student names for the mobile relationship picker |
| GET, POST | `/announcements` | Public GET; authorized staff POST | List or create announcements |
| GET, POST | `/meetings` | Public GET; authorized staff POST | List or create meetings |
| GET, POST | `/appointments` | Parent sees linked-child appointments; authorized staff can list/create | List or create appointments |
| GET, POST | `/consents` | Parent sees own; authorized staff can list/create | List or create consent requests |
| GET, POST | `/messages` | Parent sees own; authorized staff can list/reply | List messages or reply to a thread |
| GET | `/discussion-notes` | Class teachers with access | List discussion notes |
| GET | `/audit` | Staff with audit access | View audit log |

Marks are managed on the website: class teachers upload results in their class workspace, and parents view and comment on results in their family portal. Mark management is not available in the mobile app or mobile API.
Attendance is available in the staff mobile app for administrators, head teachers, and class teachers. GET accepts optional `attendance_date=YYYY-MM-DD` and `class_id` query parameters and returns the permitted classes and students with saved statuses. POST accepts `class_id`, `attendance_date`, and a `records` array containing each active class student's `student_id`, `status` (`Present`, `Absent`, `Late`, or `Excused`), and optional `remarks`. Every active student in the class must have one record; the API upserts records for the selected date and requires a current school term when the existing attendance table includes `term_id`.
Student and parent lists omit archived records by default. Authorized staff can request `?include_archived=1`; archiving preserves records and restore makes them active again.

## Example requests

Health check:

```http
GET /pgms_website/api/v1/health
```

Add bearer token to protected calls:

```http
GET /pgms_website/api/v1/me
Authorization: Bearer <access_token>
```

Parent message:

```json
{
  "student_id": 12,
  "message": "Please contact me about the next school meeting."
}
```

## Database setup

The API stores only hashed bearer tokens in the `api_tokens` table. Run [`v1/migration.sql`](./v1/migration.sql) once in phpMyAdmin or MySQL if the school database was created before this API was added. It creates the API token and student-mark/comment tables without changing existing school records.
