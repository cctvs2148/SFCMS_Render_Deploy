<?php
require_once 'config.php';
if (SFCMS_ENV === 'production') { http_response_code(404); exit; }
try{
$s=new PDO('mysql:host='.DB_HOST.';charset=utf8mb4',DB_USER,DB_PASS,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$s->exec("CREATE DATABASE IF NOT EXISTS `".DB_NAME."` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");$p=db();
$qs=[
"CREATE TABLE IF NOT EXISTS campuses(id INT AUTO_INCREMENT PRIMARY KEY,campus_code VARCHAR(30) UNIQUE NOT NULL,campus_name VARCHAR(120) NOT NULL,is_active TINYINT DEFAULT 1)",
"CREATE TABLE IF NOT EXISTS students(id INT AUTO_INCREMENT PRIMARY KEY,student_id VARCHAR(60) UNIQUE NOT NULL,student_name VARCHAR(150),department VARCHAR(120),course VARCHAR(120),campus_id INT NULL,is_active TINYINT DEFAULT 1,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,INDEX(campus_id),FOREIGN KEY(campus_id) REFERENCES campuses(id) ON DELETE SET NULL)",
"CREATE TABLE IF NOT EXISTS devices(id INT AUTO_INCREMENT PRIMARY KEY,device_code VARCHAR(60) UNIQUE NOT NULL,device_name VARCHAR(120) NOT NULL,campus_id INT NOT NULL,location_name VARCHAR(120),is_active TINYINT DEFAULT 1,FOREIGN KEY(campus_id) REFERENCES campuses(id))",
"CREATE TABLE IF NOT EXISTS meal_windows(id INT AUTO_INCREMENT PRIMARY KEY,meal_code VARCHAR(30) UNIQUE NOT NULL,meal_name VARCHAR(50) NOT NULL,start_time TIME NOT NULL,end_time TIME NOT NULL,is_active TINYINT DEFAULT 1)",
"CREATE TABLE IF NOT EXISTS punch_imports(id BIGINT AUTO_INCREMENT PRIMARY KEY,source_name VARCHAR(50) DEFAULT 'demo',source_record_id VARCHAR(100),student_id VARCHAR(60) NOT NULL,device_code VARCHAR(60),punch_at DATETIME NOT NULL,imported_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,UNIQUE KEY uq_source_record(source_name,source_record_id),INDEX(student_id,punch_at))",
"CREATE TABLE IF NOT EXISTS food_transactions(id BIGINT AUTO_INCREMENT PRIMARY KEY,student_id VARCHAR(60) NOT NULL,campus_id INT NOT NULL,meal_id INT NOT NULL,food_date DATE NOT NULL,first_punch_at DATETIME NOT NULL,device_code VARCHAR(60),source_name VARCHAR(50) DEFAULT 'demo',created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,UNIQUE KEY uq_student_meal_day(student_id,meal_id,food_date),INDEX(food_date,campus_id),FOREIGN KEY(campus_id) REFERENCES campuses(id),FOREIGN KEY(meal_id) REFERENCES meal_windows(id))",
"CREATE TABLE IF NOT EXISTS app_users(id INT AUTO_INCREMENT PRIMARY KEY,username VARCHAR(60) UNIQUE NOT NULL,password_hash VARCHAR(255) NOT NULL,role ENUM('super_admin','campus_admin','management') DEFAULT 'super_admin',campus_id INT NULL,access_profile VARCHAR(32) NOT NULL DEFAULT 'all',is_active TINYINT DEFAULT 1,FOREIGN KEY(campus_id) REFERENCES campuses(id) ON DELETE SET NULL)"
];foreach($qs as $q)$p->exec($q);
$columns=$p->query("SHOW COLUMNS FROM app_users LIKE 'access_profile'")->fetch();
if(!$columns)$p->exec("ALTER TABLE app_users ADD COLUMN access_profile VARCHAR(32) NOT NULL DEFAULT 'all' AFTER campus_id");
foreach([['CHN','Chennai'],['BLR','Bangalore'],['HYD','Hyderabad'],['GNT','Guntur'],['DVG','Davangere'],['TPT','Tirupati']] as $c){$x=$p->prepare("INSERT IGNORE INTO campuses(campus_code,campus_name) VALUES(?,?)");$x->execute($c);}
foreach([['BREAKFAST','Breakfast','07:00','09:30'],['LUNCH','Lunch','12:00','14:30'],['SNACKS','Snacks','16:00','17:30'],['DINNER','Dinner','19:00','21:30']] as $m){$x=$p->prepare("INSERT IGNORE INTO meal_windows(meal_code,meal_name,start_time,end_time) VALUES(?,?,?,?)");$x->execute($m);}
if(!(int)$p->query("SELECT COUNT(*) FROM app_users")->fetchColumn()){$initialPassword=getenv('SFCMS_INITIAL_ADMIN_PASSWORD');if($initialPassword!==false&&strlen($initialPassword)>=14){$x=$p->prepare("INSERT INTO app_users(username,password_hash) VALUES('admin',?)");$x->execute([password_hash($initialPassword,PASSWORD_DEFAULT)]);}else{echo "Setup complete, but no admin user was created. Set SFCMS_INITIAL_ADMIN_PASSWORD to a strong password and run setup again.";exit;}}
echo "SFCMS setup/check complete. Existing data preserved. <a href='login.php'>Login</a>";
}catch(Throwable $e){http_response_code(500);echo "Setup error: ".htmlspecialchars($e->getMessage());}
