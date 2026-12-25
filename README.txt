SFCMS VERSION 2 - INSTALL / UPGRADE
1. BACK UP your current folder C:\xampp\htdocs\SFCMS and export MySQL database student_food_management using phpMyAdmin.
2. Extract this ZIP. Copy contents of SFCMS_XAMPP_V2 into C:\xampp\htdocs\SFCMS, replacing files. Do NOT delete the existing MySQL database.
3. Check config.php MySQL username/password.
4. Open http://localhost:8080/SFCMS/setup.php (adjust port if yours differs). Existing data is preserved; missing tables are created.
5. Sign in using your existing V1 account. Fresh install default: admin / ChangeMe123!
6. Generate optional demo data at http://localhost:8080/SFCMS/demo_data.php
7. Test Dashboard, Students, Reports, Campuses, Meal Timings.

V2 includes graphical dashboard, meal/campus charts, student add/edit/search/campus assignment, student CSV export, advanced date/campus/meal/student reports, browser print-to-PDF, configurable meal times, and demo data.
Chart.js is loaded from CDN and requires internet to display charts.

NOT YET INCLUDED: live SQL Server/eSSL sync, device-to-campus UI, Excel consumption export, campus-scoped permissions, audit trail, production security hardening.
The app does not modify SQL Server. Meal counts are unique per student, meal and date.
Change the default admin password; remove/restrict setup.php and demo_data.php after setup. Do not expose XAMPP/phpMyAdmin to the public internet.
Demo cleanup: DELETE FROM food_transactions WHERE source_name='demo'; Review demo student IDs in Students page before deleting any students.
