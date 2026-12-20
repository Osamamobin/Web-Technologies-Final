# XAMPP Testing Report — হাতে-কলমে পরীক্ষা

এই রিপোর্টে environment-এ করা static checks এবং তোমার Windows XAMPP-এ বাকি থাকা runtime checks আলাদা করা হয়েছে।

## A. এই workspace-এ করা হয়েছে

1. সব PHP source ফাইলে `php -l` চালানো হয়েছে: ২৪/২৪ ফাইলে syntax error পাওয়া যায়নি।
2. `js/ajax-users.js`-এ `node --check` চালানো হয়েছে: syntax error পাওয়া যায়নি।
3. Source scan-এ `localStorage`, `sessionStorage`, পুরোনো `style.css`, পুরোনো `script.js`, `new mysqli`, এবং `new PDO` পাওয়া যায়নি।
4. `database/schema.sql`-এ `departments` ও `users` table, unique constraints, primary keys এবং department foreign key পর্যালোচনা করা হয়েছে।

## B. তোমার Windows XAMPP-এ এই ধাপগুলো করো

### 1. Database setup

- XAMPP-এ Apache ও MySQL Start করো।
- phpMyAdmin-এ `Hospital_Admin_Module/database/schema.sql` import করো।
- `carepoint_hospital` database-এর মধ্যে `users` ও `departments` table হয়েছে কি না দেখো।
- `users` table শুরুতে empty থাকবে; এটি ইচ্ছাকৃত, কোনো fake user ঢোকানো হয়নি।

### 2. Admin login

- `http://localhost/Hospital_Admin_Module/setup.php` খোলো।
- নিজের নাম, email, ৮+ অক্ষরের password দিয়ে প্রথম Admin তৈরি করো।
- `http://localhost/Hospital_Admin_Module/` থেকে login করো।
- ভুল password দিয়ে login ব্যর্থ হয় কি না পরীক্ষা করো।
- Logout করে Back button দিয়ে Dashboard ফিরতে গেলে session guard login page-এ পাঠায় কি না দেখো।

### 3. Department ও Staff

- একটি Department তৈরি করো, যেমন Cardiology; fee BDT 1200।
- duplicate Department name দিয়ে save করলে reject হয় কি না দেখো।
- ওই Department-এ Doctor তৈরি করো। invalid email, duplicate email, invalid fee এবং ছোট password reject হয় কি না পরীক্ষা করো।
- Receptionist তৈরি করো; Doctor-only Department/Fee লাগার কথা নয়।
- Staff edit-এ password ফাঁকা রেখে save করলে আগের password কার্যকর থাকে কি না দেখো।
- Department fee পরিবর্তন করে assigned Doctor-এর fee sync হয় কি না যাচাই করো।
- Department delete করলে সংশ্লিষ্ট Doctor unassigned হয় কি না পরীক্ষা করো।

### 4. Manage Users / AJAX

- Manage Users পেজে যাও।
- নাম বা email-এর অংশ লিখে filter করো।
- Browser DevTools → Network-এ `ajax/searchUsers.php?q=...` request এবং JSON response দেখো।
- এমন লেখা search করো যাতে result না আসে; empty result message দেখতে হবে।
- Logout করে endpoint খুললে `401` response আসা উচিত।
- Status Activate/Deactivate করে page reload-এর পর status বদলায় কি না দেখো। Admin account status change করা যাবে না।

### 5. Dashboard / security

- Dashboard count database data অনুযায়ী বদলাচ্ছে কি না দেখো।
- `appointments` table না থাকলে `Not connected` দেখাবে; `86` দেখাবে না।
- Name/Department field-এ `<script>alert(1)</script>` input দিলে তা executable না হয়ে text বা validation error হিসেবে থাকতে হবে।
- Form POST-এ CSRF token বাদ দিয়ে request করলে action reject হওয়া উচিত।

## C. এখনো runtime-এ verify করা হয়নি কেন?

এই workspace-এর PHP CLI-তে `mysqli` extension নেই এবং MySQL server/CLI নেই। তাই SQL import, connection, login, CRUD, transaction ও browser AJAX/database flow এখানে চালানো যায়নি। XAMPP-এ পরীক্ষা শেষে এই checklist tick করে রাখবে।
