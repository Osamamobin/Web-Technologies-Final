# শুরু করার নিয়ম — Hospital Admin Final Project

**প্রথমে:** `Hospital_Admin_Module/README.md` পড়ো। এরপর `Hospital_Admin_Module/database/schema.sql` import করে XAMPP চালু করো।

## কী কী দেওয়া হয়েছে?

- সম্পূর্ণ standalone PHP/MySQL Hospital Admin module
- Original Midterm ও instructor samples বিশ্লেষণ
- Instructor coding reference
- Midterm project analysis
- Final project development and integration plan
- Testing checklist and source manifest

## ডাউনলোডের পর করণীয়

1. ZIP extract করো।
2. `Hospital_Admin_Module` folder কপি করো `C:\xampp\htdocs\`-এ।
3. Apache ও MySQL Start করো।
4. phpMyAdmin-এ `database/schema.sql` import করো।
5. `http://localhost/Hospital_Admin_Module/setup.php` থেকে নিজের Admin account তৈরি করো।
6. `http://localhost/Hospital_Admin_Module/` থেকে Login করো।

## খুব গুরুত্বপূর্ণ সীমাবদ্ধতা

এটি local standalone version। Team-এর shared login/database SQL পাওয়া যায়নি; তাই ওই অংশ integration করা হয়নি। Shared schema দেখে table/column mapping করতে হবে। Live MySQL test-ও তোমার XAMPP-এ করতে হবে। Fake patient/doctor/appointment data নেই; Midterm-এর sample `86` count ব্যবহার করা হয়নি।

আরও বিস্তারিত: `FINAL_PROJECT_DEVELOPMENT_PLAN.md`, `PROJECT_STATUS.md`, `TESTING_REPORT.md`।
