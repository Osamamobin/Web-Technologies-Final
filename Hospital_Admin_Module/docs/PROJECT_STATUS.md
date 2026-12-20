# Project Status and Test Report

## Delivered

- [x] Original Midterm project inspected (`index.html`, `style.css`, `script.js`, `README.txt`).
- [x] PHP validation samples and lecture materials inspected.
- [x] Procedural MySQLi + procedural MVC implementation prepared.
- [x] Dashboard, Staff Management, Department Management, Manage Users views.
- [x] Admin setup, login/logout, Session guards, flash messages.
- [x] Optional email-only Cookie.
- [x] PHP server-side validation, prepared statements, output escaping and CSRF tokens.
- [x] AJAX user search using XMLHttpRequest and JSON.
- [x] Local SQL schema and XAMPP instructions.
- [x] Three requested analysis/planning documents refreshed.

## Automated checks performed

| Check | Result |
|---|---|
| `php -l` on all 24 PHP files | PASS |
| `node --check js/ajax-users.js` | PASS |
| Scan for old `localStorage` / `sessionStorage` | No matches |
| Scan for old `style.css` / `script.js` references | No matches |
| Scan for OOP MySQLi / PDO mixing | No matches |
| SQL schema static review | PASS (2 tables; constraints and FK present) |
| ZIP integrity test | See final packaging result |

## Not run / external dependency

The current work environment has PHP CLI but does not have the PHP `mysqli` extension or a MySQL server. Therefore live database import, real login, CRUD, transaction and AJAX/database browser tests were not run. Run the checklist in `TESTING_REPORT.md` under Windows XAMPP.

The uploaded materials do not include the group's shared hospital SQL schema or common login module. The package is a separate local prototype (`carepoint_hospital`); it is not yet the team's integrated production database module.

## Important scope decisions

- No fake records have been inserted.
- The old hard-coded appointment total `86` has been removed; it is never represented as a real count.
- No appointment CRUD has been invented because the Midterm does not contain it.
- No CSS has been introduced pending confirmation that new CSS is allowed.
