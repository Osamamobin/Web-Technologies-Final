# Instructor Code Reference — AIUB Web Technologies Final Project

**Course:** CSC 3215 Web Technologies  
**Project:** Hospital Appointment & Healthcare Portal — Hospital Admin Module  
**Purpose:** This document identifies the instructor-provided implementation patterns that Claude Code must follow. Page and slide references refer to the original uploaded files, not this Markdown document.

## 1. Implementation decisions and source priority

1. **Primary procedural MVC/CRUD reference:** `WT_Code_Writing_Practice questions and solutions.pdf` and `WT_Code_Writing_Update_Delete_Example.pdf`. These explicitly teach MySQLi **procedural** code, validation, Session, Cookie, and MVC in separate files; the first says “No classes”.
2. **Supporting MVC concept:** `Week08_WT_MVC.pptx`. Its classroom illustration uses classes, but the written code-writing solutions use plain procedural functions. For this project, keep the conceptual Model / Controller / View separation while following the instructor's procedural examples; do not introduce classes just because the MVC lecture illustrates them.
3. **Database choice:** `Week11_WT_PHP_Data_Access_MySQL.pptx`, slide 13, says PDO, MySQLi object-oriented, and MySQLi procedural are all permitted, but one style must be used throughout. Choose MySQLi procedural because the QuickClinic and GreenLeaf code-writing answers use it.
4. **AJAX style:** `Week12_WT_AJAX_JSON.pptx`, especially slides 45 and 47–51, provides `XMLHttpRequest`, PHP JSON output, JSON parsing, and DOM updates. Prefer these examples over fetch/jQuery for this implementation.
5. **Security support:** `Week13_WT_Web_Security_and_APIs.pptx` and the validation/session slides supplement the examples with prepared statements, escaping, password hashing, and session safety.

Do not combine `new mysqli()` / object-oriented MySQLi from some lecture or sample files with procedural calls in the same project. The procedural style is the selected project convention.

---

## 2. Most directly relevant example: QuickClinic appointment form

**Source:** `WT_Code_Writing_Practice questions and solutions.pdf`, pages 7–9.

This is the closest teaching example to the Hospital project because it is already a clinic appointment scenario.

### Page 7 — requirements and file layout

The QuickClinic exercise asks for four files in an MVC arrangement:

- `model/db.php`: `connectDB()` using `mysqli_connect()` and a clear failure message.
- `model/appointmentModel.php`: prepared `INSERT` with three values.
- `controller/appointmentController.php`: POST handling, PHP validation, Session messages, and a 7-day Cookie.
- `view/appointment_form.php`: simple HTML form and output of validation/success messages.

Its stated validation rules are:

- Patient name required and letters/spaces only.
- Phone exactly 11 digits and begins with `01`.
- Department must be one of a fixed allowed list.

### Page 8 — actual instructor code patterns

The example uses:

```php
function connectDB()
{
    $conn = mysqli_connect("127.0.0.1", "nurse", "care123", "clinic_db");
    if (!$conn) {
        die("Database connection failed: " . mysqli_connect_error());
    }
    return $conn;
}
```

Model insert pattern:

```php
$stmt = mysqli_prepare($conn,
    "INSERT INTO appointments (patient_name, phone, department) VALUES (?, ?, ?)");
mysqli_stmt_bind_param($stmt, "sss",
    $appt["patient_name"], $appt["phone"], $appt["department"]);
$ok = mysqli_stmt_execute($stmt);
```

Controller pattern:

- `session_start()` before output.
- `require_once` the model.
- Read `$_POST` with `?? ""` and `trim()`.
- Build `$errors = []`.
- Validate each field independently.
- If there are errors, put them in `$_SESSION["errors"]`.
- On success, put a one-time message in `$_SESSION["success"]` and call `setcookie()`.
- Redirect with `header()` and `exit()`.

### Page 9 — view pattern

- Start Session before HTML.
- Print error/success messages using `htmlspecialchars()`.
- `unset()` flash messages after printing so they only show once.
- Read Cookie with `$_COOKIE['patient_name'] ?? ''` and escape it in the field value.

**Hospital adaptation:** Use this as the base pattern for staff and department forms. Replace appointment-specific fields with the Hospital fields; do not copy the clinic database/table names or hard-coded sample credentials.

---

## 3. Add / View / Update / Delete example: GreenLeaf

**Source:** `WT_Code_Writing_Update_Delete_Example.pdf`, pages 1–6.

This is the main CRUD reference for Doctor, Receptionist, Department, and Manage Users operations.

### Page 1 — CRUD conventions

- Add: `INSERT ... VALUES (?, ...)`.
- View all: `SELECT ... ORDER BY id DESC`, then `mysqli_fetch_assoc()` in a loop.
- Read one row: `SELECT ... WHERE id = ?` with an integer binding; use it to pre-fill an edit form.
- Update: `UPDATE ... WHERE id = ?`; the `WHERE` clause is mandatory.
- Delete: `DELETE ... WHERE id = ?`; the `WHERE` clause is mandatory.
- Controller reads a hidden `action` field (`add`, `update`, `delete`).
- Delete is a POST form, not a GET link. The example recommends `confirm()` as a safety prompt.
- Cast browser-provided IDs to integers and reject IDs less than or equal to zero.

### Pages 2–6 — actual code flow

- Page 2: specification and file responsibilities (`model/db.php`, `model/plantModel.php`, `controller/plantController.php`, `view/plant_page.php`).
- Page 3: procedural `connectDB()`, `addPlant()`, `getPlants()`, `getPlantById()`.
- Page 4: `updatePlant()` and `deletePlant()` with prepared statements; controller action dispatch.
- Page 5: allowed-value validation, numeric checks, session error/success messages, and redirect.
- Page 6: edit form prefill, hidden action and ID, table display, Edit link, Delete POST form.

Representative binding patterns shown:

```php
// INSERT with text, text, decimal, integer
mysqli_stmt_bind_param($stmt, "ssdi", ...);

// UPDATE with text, text, decimal, integer, id
mysqli_stmt_bind_param($stmt, "ssdii", ...);

// SELECT/DELETE by integer ID
mysqli_stmt_bind_param($stmt, "i", $id);
```

**Hospital adaptation:** Reuse the same controller/model/view split and action handling for staff and department CRUD. Keep Delete actions as POST forms. For a role toggle, use a POST controller action that updates the `status` field.

---

## 4. Combined PHP + Session + Cookie + Database + MVC examples

**Source:** `PHP Combined Examples (1).pdf`.

- **Pages 1–2:** common four/five-file MVC pattern; same validation recipe (`$err = []`, field-by-field checks, continue only when `empty($err)`); use Session for login/flash messages and Cookie for harmless browser preferences.
- **Pages 3–5:** login example. It demonstrates `filter_var()` for email, required-password validation, `password_verify()`, `$_SESSION`, “Remember my email” Cookie, reading a Cookie, deleting a Cookie by past expiry, and redirect after login. This example uses `new mysqli()` (object-oriented); use its Session/Cookie ideas only, not its connection style.
- **Pages 21–26:** student CRUD example. Pages 22–25 show prepared `INSERT`, `SELECT`, `UPDATE`, `DELETE`, hidden ID for edit, one-time Session flash message, and a Cookie remembering the last department. Page 26 warns that the exam-style GET delete link is not appropriate for a real site; use POST delete as in GreenLeaf.
- **Pages 27–30:** result-entry login example. It demonstrates Session-based access gating, validation before save, a Cookie remembering a harmless last-used subject, and logout. It also uses object-oriented MySQLi in places, so adapt the logic, not its DB style.

---

## 5. PHP validation references

### `Week09_WT_PHP_Form_Submission_Validation.pptx`

- Slide 20: file upload form requires `method="post"` and `enctype="multipart/form-data"`; checks upload error, size, and file type.
- Slide 22: validate on the server because browser-side checks can be disabled or bypassed.
- Slide 23: distinction between validation (`filter_var` etc.), sanitizing input (`trim`), and escaping at output (`htmlspecialchars`).
- Slides 27–31: complete example: required fields, `test_input()`, `trim()`, `stripslashes()`, `preg_match()`, `filter_var()`, preserving entered values, and escaping output.

### `PHP_Form_Validation_Note.pdf`

- Page 5: `$_FILES`, `multipart/form-data`, `move_uploaded_file()`, file error/size/type checks; server validation rationale.
- Page 6: `test_input()` using `trim()` and `stripslashes()`; required checks and field-specific errors.
- Page 7: `preg_match()`, `filter_var()` for email/URL, built-in validation filters, and Post/Redirect/Get (`header()` then `exit`).
- Pages 9–25: reusable scenario-based PHP form-validation examples.

### `PHP_Form_Submission_and_Validation_Beginner_Note.pdf`

- Pages 8–9: `$_FILES` and upload flow.
- Pages 10–15 and 17–25: form request methods, PHP superglobals, data collection and validation examples.
- Pages 27–30: validation recipes and applied patterns (including AJAX mention near the final pages).

### `basicformvalidationstructure.zip`

Actual sample files:

- `student_registration/index.php`: simple HTML form, POST, multipart upload.
- `student_registration/process.php`: `$errors = []`; collect `$_POST`; use `empty()`, `filter_var(..., FILTER_VALIDATE_EMAIL)`, `strlen()`, `in_array()`, upload error/size/type checks, `move_uploaded_file()`, redirect.
- `student_registration/success.php`: uses `htmlspecialchars()` when printing URL values.

**Caution:** the sample checks `$_FILES["document"]["type"]`, which is supplied as request metadata and is not a robust server-side MIME verification method. The Hospital Midterm has no file-upload feature, so do not add uploads unless separately required.

---

## 6. Database connection and prepared-statement references

### `Week11_WT_PHP_Data_Access_MySQL.pptx`

- Slides 10–12: connection file (`db.php`) and `require`/`require_once` pattern.
- Slide 11: MySQLi procedural `mysqli_connect()` and `mysqli_set_charset()` example.
- Slide 13: PDO and both MySQLi styles are allowed; every user-supplied query value must use a prepared statement; do not mix styles within one project.
- Slide 16: procedural SELECT using `mysqli_query()` and `mysqli_fetch_assoc()`.
- Slides 17–18: unsafe SQL concatenation versus safe prepared statement.
- Slide 20: procedural INSERT using `mysqli_prepare()`, `mysqli_stmt_bind_param()`, `mysqli_stmt_execute()`.
- Slides 21–22: UPDATE / DELETE with `WHERE`, and the MySQLi procedural equivalents.
- Slides 23–27: CRUD concepts and the sample page/model/controller implementation.

### `DBBasic.zip`

Actual sample project `project1-simple-db/`:

- `database.sql`: creates `simple_db.people` with `id`, `name`, `id_number`.
- `config.php`: demonstrates `$conn = new mysqli(...)` (object-oriented style).
- `index.php`: simple POST, `trim()`, prepared insert with `$conn->prepare()` and `$stmt->bind_param("ss", ...)`.

Use this archive as a beginner database concept example only; it uses object-oriented MySQLi and must not be mixed with the chosen procedural project code.

---

## 7. Session and Cookie references

### `Week10_WT_PHP_Session_Cookie.pptx`

- Slides 10–17: Cookie create/read/change/delete; `setcookie()` must be called before output; Secure, HttpOnly, and SameSite flags.
- Slides 19–23: session concept, `session_start()`, setting/reading `$_SESSION`, unsetting and destroying.
- Slides 25–28: Session use for login, login flow, protected page checks, and logout.
- Slides 35–37: Cookie vs Session and safety: do not store passwords, roles, or prices in Cookies; use password hashes; regenerate session ID at login; protect every page; really destroy sessions on logout.
- Slide 38: practice example with login, home, logout, Session and “Remember my username” Cookie.

### Key instructor conventions

- `session_start()` is before any HTML/output.
- Check a login Session at the top of every protected page/controller.
- Login success stores logged-in identity in `$_SESSION`; session ID should be regenerated.
- Logout calls `session_start()`, `session_unset()`, and `session_destroy()`, then redirects.
- Cookie is only for harmless convenience (e.g. pre-fill email/username or last-used department), never password or authorization role.
- `setcookie()` and `header()` happen before output.

---

## 8. AJAX and JSON references

**Source:** `Week12_WT_AJAX_JSON.pptx`.

- Slides 10–16: `XMLHttpRequest`, `open()`, `send()`, GET and POST, `setRequestHeader()`, asynchronous flag.
- Slides 18–23: `readyState`, `status`, `responseText`, `onreadystatechange`, `onload`, and `onerror`.
- Slides 29–35: JSON format, `JSON.parse()`, `JSON.stringify()`, PHP `json_encode()` and `json_decode()`.
- Slide 42: why JSON files are not a replacement for MySQL in multi-user data; use a database.
- Slides 43–45: AJAX page + JavaScript using `XMLHttpRequest` and parsing JSON.
- Slides 47–49: PHP + MySQL returns JSON: set `header('Content-Type: application/json')`, collect rows, `echo json_encode($data)`; response should be pure JSON, no HTML.
- Slides 50–55: browser requests a PHP endpoint, parses JSON and builds table rows; slide 51 uses `createElement()`, `appendChild()` and `textContent` (safe output); slides 54–55 handle empty results and failed status.
- Slides 57–58: modern `fetch()` and JSON POST alternative. Do not use these unless specifically requested; XMLHttpRequest is the preferred project reference because it is the older explicit course example.

**Recommended Hospital AJAX application:** live search in the existing Manage Users screen. The existing input `userSearch` searches by name or email. Replace only that search behaviour with a new JavaScript AJAX file that calls a PHP search endpoint and receives JSON. Keep all other regular actions as normal HTML POST forms handled by PHP.

---

## 9. Security references

**Source:** `Week13_WT_Web_Security_and_APIs.pptx`.

- Slides 10–16: web security basics, data validation, safe output and secure database patterns.
- Slides 17–25: XSS and SQL injection examples and mitigations.
- Slides 35–38: prepared statements, password verification, Session ID regeneration, validating identifiers, least privilege, and avoiding SQL string concatenation.
- Slides 40–44: API / endpoint concepts and HTTP request-response structure.

Apply at least these principles where they fit the project:

- Every SQL query that contains outside input uses prepared statements.
- Escape user-controlled text at HTML output with `htmlspecialchars()`.
- Store passwords as hashes with `password_hash()` and verify with `password_verify()`.
- Regenerate the Session ID after successful login.
- Check Session authorization on every protected admin route.
- Never trust IDs, role names, or form values sent by the browser; validate and allow-list them on the server.
- AJAX endpoints return JSON only and check authorization too.

---

## 10. Exact implementation style chosen for Claude Code

Use this consistent pattern:

```text
model/db.php                  procedural mysqli_connect()
model/userModel.php           functions for user/staff data
model/departmentModel.php     functions for department data
controller/authController.php login/logout
controller/staffController.php add/update/status actions
controller/departmentController.php add/update/delete actions
controller/userController.php user listing/status actions
view/login.php                plain HTML + PHP output
view/dashboard.php            plain HTML + PHP output
view/staff.php                plain HTML + PHP output
view/departments.php          plain HTML + PHP output
view/users.php                plain HTML + PHP output
ajax/searchUsers.php          JSON-only response
js/ajax-users.js              JavaScript for AJAX only
```

This is a project-specific suggested structure, not an exact instructor-created folder tree. Preserve the instructor's Model / Controller / View separation and procedural MySQLi patterns. Keep HTML plain. Do not reuse the Midterm `style.css` or old `script.js`; do not add CSS unless the instructor clarifies that new CSS is permitted. JavaScript is allowed only for AJAX as the student clarified.


---

## 11. Final implementation mapping (delivered project)

The runnable local prototype applies the above examples as follows. This section describes the code that is actually included in `Hospital_Admin_Module/`.

| Requirement | Implemented file(s) | Applied pattern |
|---|---|---|
| Procedural DB connection | `model/db.php`, `config/config.php` | `mysqli_connect()`, `mysqli_set_charset()` |
| Procedural MVC | `model/`, `controller/`, `view/`, `index.php` | Functions only; no PHP classes |
| Login/session | `controller/authController.php`, `model/helpers.php`, `index.php` | Admin session guard, `password_verify()`, `session_regenerate_id(true)`, logout |
| Remember email cookie | `controller/authController.php`, `view/login.php` | Optional 7-day email-only cookie; no password or role |
| First Admin setup | `setup.php`, `model/userModel.php` | `password_hash()`, first account only, form validation and CSRF |
| Staff CRUD | `controller/staffController.php`, `model/userModel.php`, `view/staff.php` | Doctor / Receptionist, prepared INSERT and UPDATE |
| Department CRUD | `controller/departmentController.php`, `model/departmentModel.php`, `view/departments.php` | Prepared INSERT / UPDATE / DELETE, transaction for fee sync and assignment |
| Manage Users | `controller/userController.php`, `model/userModel.php`, `view/users.php` | Patient / Doctor / Receptionist list and status updates |
| AJAX + JSON | `js/ajax-users.js`, `ajax/searchUsers.php` | `XMLHttpRequest`, JSON, `JSON.parse()`, DOM `textContent` |
| XSS / CSRF safety | `model/helpers.php`, all forms and views | `htmlspecialchars()`, CSRF tokens, allow-listed actions/roles |
| Appointment metric | `model/dashboardModel.php`, `config/config.php` | Reads a configured real table only; never displays the Midterm's hard-coded 86 |

### Consistency choices

- `DBBasic` is a teaching example but uses object-oriented MySQLi (`new mysqli`). It is not mixed into this project. The chosen style is procedural MySQLi, matching the QuickClinic and GreenLeaf written solutions.
- MVC in the Week 08 lecture explains the conceptual roles. The delivered project uses procedural functions and folders, matching the instructor's written code-writing examples.
- JavaScript is isolated to the AJAX user search. Other forms, validations, CRUD operations, page routing, and status changes are PHP/HTML.
- No old `style.css` or old `script.js` is copied into the delivered project. No new CSS has been added because the available project instructions did not establish that new styling is permitted.

### Important test boundary

The project was checked with PHP syntax lint and JavaScript syntax checking. The working container did not have a MySQL server or the PHP `mysqli` extension, so the SQL import and real browser/database workflow have not been executed here. Follow `README.md` on Windows XAMPP and complete `TESTING_REPORT.md` checklist there.
