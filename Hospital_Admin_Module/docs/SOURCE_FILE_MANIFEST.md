# Source File Manifest

## Source archives found in the user's Library

| Archive | Contents used |
|---|---|
| `Gemini_Bundle_01_PHP_Validation_MVC.zip` | PHP validation notes, MVC lecture, PHP combined examples, code-writing solutions, CRUD example |
| `Gemini_Bundle_02_DB_Session_AJAX_Security.zip` | Week 10 Session/Cookie, Week 11 MySQL, Week 12 AJAX/JSON, Week 13 Security, file-handling supplement |
| `Gemini_Bundle_03_Sample_Code.zip` | `BasicValidation` and `DBBasic` sample source |
| `Gemini_Bundle_04_Hospital_Midterm.zip` | Original Hospital Admin Module HTML/CSS/JS/README |
| `Webtecfinbal.zip` | Additional final lecture copies and PDF/PPTX material |

## Delivered application files

| Path | Responsibility |
|---|---|
| `Hospital_Admin_Module/index.php` | Front controller, route allow-list, DB/schema check and page dispatch |
| `Hospital_Admin_Module/setup.php` | Create first local Admin account |
| `Hospital_Admin_Module/config/config.php` | DB config and appointment table name |
| `Hospital_Admin_Module/database/schema.sql` | Standalone local `carepoint_hospital` database schema |
| `Hospital_Admin_Module/model/db.php` | Procedural MySQLi connection/schema helpers |
| `Hospital_Admin_Module/model/helpers.php` | Session, authorization helper, CSRF, flash, output escape and redirects |
| `Hospital_Admin_Module/model/userModel.php` | Admin, staff and user queries / mutations |
| `Hospital_Admin_Module/model/departmentModel.php` | Department queries, CRUD, assignment and fee synchronization |
| `Hospital_Admin_Module/model/dashboardModel.php` | Dashboard counts, recent staff and optional appointment count |
| `Hospital_Admin_Module/controller/authController.php` | Login, logout and email cookie |
| `Hospital_Admin_Module/controller/staffController.php` | Staff validation and create/update actions |
| `Hospital_Admin_Module/controller/departmentController.php` | Department validation and save/delete actions |
| `Hospital_Admin_Module/controller/userController.php` | User status changes |
| `Hospital_Admin_Module/controller/requestController.php` | POST action dispatch and CSRF verification |
| `Hospital_Admin_Module/view/` | Login, dashboard, staff, departments, users, setup/error and layout views |
| `Hospital_Admin_Module/ajax/searchUsers.php` | Authenticated JSON user-search endpoint |
| `Hospital_Admin_Module/js/ajax-users.js` | XMLHttpRequest search + JSON DOM rendering only |
| `Hospital_Admin_Module/**/*.htaccess` | Deny direct HTTP access to internal source directories |
| `Hospital_Admin_Module/README.md` | Bangla install/run instructions and limits |

## Requested companion documents

- `INSTRUCTOR_CODE_REFERENCE.md`
- `MIDTERM_PROJECT_ANALYSIS.md`
- `FINAL_PROJECT_DEVELOPMENT_PLAN.md`
- `PROJECT_STATUS.md`
- `SOURCE_FILE_MANIFEST.md`
- `TESTING_REPORT.md`
