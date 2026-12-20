# Final Project Development Plan and Implementation Record — Hospital Admin Module

**Course:** AIUB Web Technologies  
**Project:** CarePoint — Hospital Admin Module  
**Status:** Local PHP/MySQL implementation prepared; group-schema integration and live XAMPP verification remain open.

## 1. Objective and constraints

Convert the Midterm frontend-only Hospital Admin Module into a PHP/MySQL procedural MVC application while preserving its scope:

1. Dashboard
2. Staff Management
3. Department Management
4. Manage Users

Applied course requirements: PHP server-side validation, database connection, Session, Cookie, AJAX and JSON. The student/course instructions specify that JavaScript is permitted only for AJAX. The original Midterm `style.css` and `script.js` are not reused; no new CSS has been added because permission for new styling was not established.

## 2. Delivered architecture

```text
Hospital_Admin_Module/
├── index.php
├── setup.php
├── config/config.php
├── database/schema.sql
├── model/
│   ├── db.php
│   ├── helpers.php
│   ├── userModel.php
│   ├── departmentModel.php
│   └── dashboardModel.php
├── controller/
│   ├── authController.php
│   ├── requestController.php
│   ├── staffController.php
│   ├── departmentController.php
│   └── userController.php
├── view/
│   ├── login.php
│   ├── dashboard.php
│   ├── staff.php
│   ├── departments.php
│   ├── users.php
│   └── layout/
├── ajax/searchUsers.php
└── js/ajax-users.js
```

All database access uses procedural MySQLi. The MVC pattern is separated by files and directories but uses procedural functions, not classes. The `DBBasic` archive uses object-oriented MySQLi; it was studied as a concept sample but not mixed into this project.

## 3. Implemented features

### Dashboard

- Reads active Doctor, Patient, and Receptionist counts from MySQL.
- Shows recent Doctor / Receptionist records.
- Does not reuse the demo appointment count `86`. It checks for a configured real appointments table and shows a clear not-connected message if the table is absent.

### Staff Management

- Add and edit Doctor / Receptionist records.
- Activate and deactivate staff.
- Validate name, email, role, Doctor department, consultation fee, and password server-side.
- Use prepared INSERT / UPDATE statements; passwords are stored as hashes.
- Blank password during editing leaves the existing hash unchanged.

### Department Management

- Add, edit, and delete departments.
- Validate duplicate name, fee and optional active Doctor selection.
- Department save and Doctor fee/assignment synchronization are handled in a transaction.
- Deleting a department unassigns Doctors before deleting it.

### Manage Users

- Lists Patient, Doctor and Receptionist accounts.
- Allows activation/deactivation but refuses to change the Admin account status.
- User search is the only JavaScript functionality. `XMLHttpRequest` calls the PHP endpoint, which returns JSON; the browser parses JSON and uses `textContent` for safe text insertion.

### Login, Session and Cookie

- Includes first-Admin setup because no login module was supplied with the Midterm files.
- Login checks the hashed password, regenerates the Session ID and protects admin pages/AJAX.
- Logout clears the Session.
- Optional 7-day Remember Email cookie stores only the email address, never a password, role or login state.
- POST forms use CSRF tokens.

## 4. Database boundary — do not skip this warning

The Midterm archive contains no hospital SQL schema. The uploaded `DBBasic` example creates a generic `simple_db.people` database and is not the group's hospital database. The Midterm README says final integration is expected to use the group's common login/database, but those group files were not present in the uploaded bundles.

For local development, `database/schema.sql` creates a separate database named `carepoint_hospital` with `departments` and `users` tables. It inserts no fake users, doctors, patients, or appointments. Use it only for the standalone local XAMPP prototype.

**Before group integration:** obtain the team's actual SQL export/schema and login module; map the actual table names, primary keys, password hash field, role labels, status field and department relationship. Then map the model/auth functions to those tables. Do not blindly import the local schema into a shared DB, and do not invent an appointments table or appointment rows.

## 5. How to run on Windows XAMPP

1. Extract the ZIP package.
2. Copy `Hospital_Admin_Module` into `C:\xampp\htdocs\`.
3. Start Apache and MySQL in XAMPP.
4. Open `http://localhost/phpmyadmin/`.
5. Import `Hospital_Admin_Module/database/schema.sql`. This creates the separate local database `carepoint_hospital`.
6. Check `Hospital_Admin_Module/config/config.php`. Defaults are `localhost`, user `root`, blank password, database `carepoint_hospital`.
7. Open `http://localhost/Hospital_Admin_Module/setup.php` and create your own Admin account. There is no default password.
8. Open `http://localhost/Hospital_Admin_Module/` and log in.
9. Add Departments first, then Doctor / Receptionist accounts.

Do not open the PHP project using VS Code Live Server; use the Apache `localhost` URL.

## 6. Verification performed here

- PHP syntax check: all 24 PHP files passed `php -l`.
- JavaScript syntax check: `node --check js/ajax-users.js` passed.
- Static scan: no `new mysqli`, `new PDO`, `localStorage`, `sessionStorage`, original `style.css`, or original `script.js` references in the delivered project.
- SQL schema reviewed for two tables, primary keys, unique email/name constraints, and department foreign key.
- Course source examples inspected: QuickClinic pages 7–9, GreenLeaf CRUD pages 1–6, PHP Validation Note pages 5–7, and relevant Week 08–13 slides.

**Not verified here:** MySQL import, browser login, CRUD transactions, AJAX with an actual database, cookie behaviour in a real browser, and team shared-database integration. The current tool container does not provide the PHP `mysqli` extension or MySQL server. These remain Windows XAMPP checks.

## 7. Final testing checklist

- [ ] Import `database/schema.sql` successfully in phpMyAdmin.
- [ ] Create the first Admin with `setup.php`.
- [ ] Correct credentials log in; wrong credentials are rejected.
- [ ] Login creates a fresh Session ID; logout prevents access to protected pages.
- [ ] Remember Email sets only an email cookie; unchecked option removes it.
- [ ] Add a Department and reject duplicate Department names.
- [ ] Add a Doctor with valid Department/fee; reject invalid values.
- [ ] Add a Receptionist without Doctor-only fields.
- [ ] Reject duplicate/invalid email, invalid role, invalid fee, missing required fields, and short new password.
- [ ] Edit Doctor/Receptionist; blank password retains the current hash.
- [ ] Department fee changes update its assigned Doctors; verify department deletion unassigns Doctors.
- [ ] Activate/deactivate Patient, Doctor and Receptionist; Admin cannot be toggled.
- [ ] Search Manage Users; inspect `ajax/searchUsers.php` and verify JSON-only responses.
- [ ] Empty AJAX results and unauthenticated AJAX requests show expected messages/status.
- [ ] Try SQL-like text and HTML tags in inputs; queries stay intact and output is escaped.
- [ ] Confirm Dashboard never shows the old hard-coded `86`.
- [ ] Test the application against the group's actual schema only after mapping and reviewing it.

## 8. Remaining work for the group submission

1. Confirm whether the group requires the existing common login; if yes, replace the local first-Admin authentication with the team's shared authentication flow.
2. Import/map actual Patient and other user records from the team's schema.
3. Confirm appointment table name and permissions; change `APPOINTMENTS_TABLE` only after confirming it.
4. Confirm whether new CSS is allowed. Current submission intentionally contains no CSS.
5. Complete every XAMPP test above and capture screenshots if the instructor requires evidence.
