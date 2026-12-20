# Midterm Project Analysis — Hospital Admin Module

## 1. Source files inspected

Original archive: `Hospital_Admin_Module(1).zip`  
Extracted folder: `Hospital_Admin_Module/`

Files:

- `index.html`
- `style.css`
- `script.js`
- `README.txt`

## 2. Project identity and present state

**Project name:** Hospital Appointment & Healthcare Portal — Hospital Admin Module  
**Brand text:** CarePoint  
**Current implementation:** browser-only HTML, CSS, JavaScript and `localStorage`. It is a frontend classroom demonstration, not a PHP/MySQL application.

The README explicitly says that `localStorage` is only saved in the current browser, passwords are not saved, the appointment number is sample data (86), and the module is intended to connect to the group's common login and database during final integration.

## 3. Existing screens and functionality

### Dashboard (`index.html`, section `#dashboard`)

- Summary cards: Total Doctors, Total Patients, Total Appointments, Total Receptionists.
- Recent Staff Members table.
- The appointment number is initially hard-coded as `86` and the note says it is sample data.
- Dashboard counts are derived from current `users` array by role and active status, except appointment count.

### Staff Management (`#staff`)

Form fields:

- Full Name
- Email Address
- User Role (`Doctor` or `Receptionist`)
- Department (shown for Doctor)
- Consultation Fee (shown for Doctor)
- Temporary Password

Current behaviour in `script.js`:

- Add Doctor / Receptionist.
- Edit staff information.
- Activate / Deactivate account.
- Doctor has a department and consultation fee; Receptionist is stored as department `N/A`, fee `0`.
- Password is not stored in the current browser demo. On edit, blank password keeps the existing password (there is no actual saved password in the demo).
- Validation currently runs in JavaScript only; this old logic must be removed and replaced by PHP validation.

### Department Management (`#departments`)

Form fields:

- Department Name
- Consultation Fee (BDT)
- Assign Doctor (optional)

Current behaviour:

- Add, Edit and Delete department.
- Prevent duplicate department names case-insensitively.
- Department fee is copied to an assigned Doctor.
- When a department is renamed or fee changed, current JavaScript updates Doctors associated with the old department.
- Deleting a department clears the department and fee values from associated Doctors.

### Manage Users (`#users`)

- Shows Patients, Doctors and Receptionists.
- Search by name or email.
- Activate / Deactivate account.
- Search and rendering are currently performed entirely in JavaScript from the `localStorage` array.

## 4. Existing demo data

`script.js` includes six default users:

- 2 Doctors
- 1 Receptionist
- 3 Patients

It includes three default departments:

- Cardiology — 1200
- Neurology — 1000
- Orthopedics — 900

These are demo records, not a supplied production/shared database. They may be used as clearly labelled test seed data only if the student approves; do not silently present them as real hospital records.

## 5. File-by-file disposition

| Existing file | Recommended action | Reason |
|---|---|---|
| `index.html` | **Retain as reference; convert into PHP view(s)** | Keep content hierarchy, labels, forms, table columns, and screen intent. Add proper `name`, `method`, `action`, hidden fields, and IDs where needed. |
| `style.css` | **Do not reuse** | Student clarified the old Midterm CSS is excluded. Current plan uses plain HTML; no new CSS until instructor clarifies. |
| `script.js` | **Do not reuse** | It implements old Midterm localStorage and client-side validation. JavaScript is allowed only for new AJAX functionality. |
| `README.txt` | **Retain as project notes** | It records existing limitations and says common group login/database integration is expected. |

Do not mechanically convert the old JavaScript into new JavaScript. Rebuild CRUD, validation, calculations, and table output in PHP.

## 6. Main functional mapping to PHP/MySQL

| Current Midterm feature | Final implementation plan |
|---|---|
| Dashboard counts | PHP model queries/counts from DB and PHP view prints values. |
| Staff Add | HTML POST form → PHP controller validation → procedural MySQLi model INSERT. |
| Staff Edit | GET `?edit=id` loads row into PHP form; POST `action=update` runs validation and UPDATE. |
| Staff Activate/Deactivate | POST action; validate integer ID and allowed status; UPDATE in DB. |
| Department Add/Edit/Delete | PHP controller + model CRUD following GreenLeaf example. Delete is a POST form. |
| Assign Doctor | Validate that the selected ID belongs to an active Doctor; update the Doctor's department association. |
| Manage Users search | AJAX-only JavaScript uses `XMLHttpRequest` to call a PHP endpoint; endpoint returns JSON from a prepared SELECT. |
| Manage Users status | Normal POST form and PHP controller (not JavaScript). |
| Recent Staff | PHP SELECT sorted newest first, then PHP `foreach` in view. |
| Appointment count | Remove hard-coded 86. Count rows in the group's real shared `appointments` table if present and confirmed; otherwise clearly show unavailable/0 according to instructor/group requirement. No appointment CRUD screen exists in this Midterm. |

## 7. Important scope limits and dependencies

1. There is **no login page** in the Midterm. The left sidebar and topbar only display static “Hospital Admin” text. A real admin login / logout is needed if this module must use Session for access control. Prefer the group's common login because the README explicitly anticipates shared login integration.
2. There is **no appointment booking/list CRUD** in this module. The 86 count is only sample text. Do not invent an appointment management feature or fictional appointment records.
3. There is no SQL schema in the Midterm archive. `users`, `departments`, and `appointments` should not be created or altered until the common group database/schema is checked.
4. `Manage Users` includes patient records even though there is no Patient Management CRUD form. Preserve that distinction: list/status management only unless additional requirements arrive.
5. The old Demo users include passwords only in the Doctor/Receptionist input flow; the code deliberately does not persist them. Final storage must use password hashes if the shared application authenticates these users.
6. Current Department editing synchronizes assigned Doctors' department and fee. Preserve that relationship or document an approved schema change.

## 8. Code details observed in the old `script.js`

The file uses:

- `defaultUsers`, `defaultDepartments`
- `localStorage.getItem()` / `setItem()` with `hospitalUsers` and `hospitalDepartments`
- JavaScript form validation with regular expressions and numeric checks
- `renderDashboard()`, `renderStaff()`, `renderDepartments()`, `renderUsers()`
- `editStaff()`, `toggleUser()`, `editDepartment()`, `deleteDepartment()`
- `escapeHTML()` helper

All of these data operations/rendering functions should be replaced by PHP/DB functions and PHP loops. Retain the idea of HTML element IDs only when useful for the AJAX search result target or preserving existing view markup.


---

## 9. Verification against the extracted original source

The actual uploaded `Gemini_Bundle_04_Hospital_Midterm.zip` contains exactly these four source files:

- `Hospital_Admin_Module/index.html`
- `Hospital_Admin_Module/style.css`
- `Hospital_Admin_Module/script.js`
- `Hospital_Admin_Module/README.txt`

The README describes a browser-only classroom demo. The original JavaScript seeds six demo users (2 Doctors, 1 Receptionist, 3 Patients) and three demo departments (Cardiology 1200, Neurology 1000, Orthopedics 900). The appointment summary `86` is demonstration text, not a database count. There is no SQL file, no login/authentication flow, and no appointment CRUD in this archive.

The separate uploaded course bundles contain PHP samples and lectures, not the group's shared hospital database schema. In particular, the `DBBasic` sample schema creates a simple `people` table, which is not a hospital schema and is not treated as one.

## 10. What the delivered local PHP version does

The current `Hospital_Admin_Module/` folder preserves the four Midterm areas while replacing client-side data storage with a local MySQL schema:

- Dashboard counts active accounts from the local `users` table. Appointment count is displayed only when the configured `appointments` table exists; otherwise the page says it is not connected.
- Staff Management supports Doctor and Receptionist creation, editing, and activation/deactivation.
- Department Management supports add/edit/delete and Doctor assignment. The current Midterm rule that Department fee updates synchronize with assigned Doctors is implemented inside a database transaction.
- Manage Users lists Patient, Doctor, and Receptionist accounts and supports status changes. Search uses the one permitted JavaScript feature: `XMLHttpRequest` to a PHP JSON endpoint.
- A local first-Admin setup and login/logout are included because the uploaded Midterm has no login. This must be mapped to the group's common login during team integration.

## 11. Remaining external dependency

The group's shared login code, shared SQL schema, actual Patient / Doctor / Receptionist records, and real appointment table were not in the uploaded source bundles. Therefore the included schema is clearly separated as a local development database (`carepoint_hospital`). It must not be imported into or used to overwrite a shared group database without reviewing that database first.
