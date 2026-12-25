<?php
require_once 'essl_lib.php';
require_super_admin();

$p = db();
$message = '';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['sync'])) {
    verify_csrf();
    try {
        $from = $_POST['from'] ?? date('Y-m-d');
        $to = $_POST['to'] ?? date('Y-m-d');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from) ||
            !preg_match('/^\d{4}-\d{2}-\d{2}$/', $to) || $from > $to) {
            throw new RuntimeException('Choose a valid date range.');
        }

        $rows = essl_fetch_logs($from, $to, 10000);
        $imported = 0;
        $unmapped = 0;
        $unknown = 0;
        $outsideMealWindow = 0;
        $alreadyPresent = 0;

        // Keep a raw copy of every source punch, but DO NOT skip processing when
        // the punch was imported earlier. This allows old punches to be retried
        // after student/device/meal mappings have been corrected.
        $savePunch = $p->prepare(
            "INSERT IGNORE INTO punch_imports
             (source_name, source_record_id, student_id, device_code, punch_at)
             VALUES (?, ?, ?, ?, ?)"
        );
        $findStudent = $p->prepare(
            "SELECT id, campus_id FROM students WHERE student_id = ? AND is_active = 1 LIMIT 1"
        );
        $findDevice = $p->prepare(
            "SELECT id, campus_id, device_code FROM devices WHERE device_code = ? AND is_active = 1 LIMIT 1"
        );
        $findMeal = $p->prepare(
            "SELECT id FROM meal_windows
             WHERE is_active = 1 AND TIME(?) BETWEEN start_time AND end_time
             ORDER BY id LIMIT 1"
        );
        $saveFood = $p->prepare(
            "INSERT IGNORE INTO food_transactions
             (student_id, campus_id, meal_id, food_date, first_punch_at, device_code, source_name)
             VALUES (?, ?, ?, ?, ?, ?, ?)"
        );

        foreach ($rows as $r) {
            $sid = trim((string)($r['student_id'] ?? ''));
            $device = trim((string)($r['device_id'] ?? ''));
            if ($sid === '' || $device === '') {
                $unknown++;
                continue;
            }

            $rawPunch = $r['punch_at'] ?? null;
            if ($rawPunch instanceof DateTimeInterface) {
                $dt = $rawPunch->format('Y-m-d H:i:s');
            } else {
                $timestamp = strtotime((string)$rawPunch);
                if ($timestamp === false) {
                    $unknown++;
                    continue;
                }
                $dt = date('Y-m-d H:i:s', $timestamp);
            }

            $sourceId = (string)($r['source_id'] ?? '');
            if ($sourceId === '') {
                $unknown++;
                continue;
            }

            $savePunch->execute(['essl', $sourceId, $sid, $device, $dt]);
            if ($savePunch->rowCount() === 0) {
                $alreadyPresent++;
            }

            // Resolve mappings on every run, including for previously imported punches.
            $findStudent->execute([$sid]);
            $student = $findStudent->fetch(PDO::FETCH_ASSOC);
            if (!$student) {
                $unknown++;
                continue;
            }

            $findDevice->execute([$device]);
            $dev = $findDevice->fetch(PDO::FETCH_ASSOC);
            if (!$dev || empty($dev['campus_id'])) {
                $unmapped++;
                continue;
            }

            $findMeal->execute([$dt]);
            $mealId = $findMeal->fetchColumn();
            if (!$mealId) {
                $outsideMealWindow++;
                continue;
            }

            // food_transactions.student_id is the SFCMS students.id FK,
            // not the external eSSL UserId string.
            $saveFood->execute([
                $student['id'],
                $dev['campus_id'],
                $mealId,
                substr($dt, 0, 10),
                $dt,
                $device,
                'essl'
            ]);
            $imported += $saveFood->rowCount();
        }

        $message = 'Sync completed. Source rows: ' . count($rows) .
            '; new meal records added: ' . $imported .
            '; devices needing campus mapping: ' . $unmapped .
            '; student IDs not found: ' . $unknown .
            '; punches outside meal windows: ' . $outsideMealWindow .
            '; punches already staged: ' . $alreadyPresent . '.';
    } catch (Throwable $e) {
        $errors[] = $e->getMessage();
    }
}

page_header('eSSL Punch Synchronization');
echo '<section class="card"><p><b>Safety:</b> This process reads eSSL logs only. It does not modify eSSL attendance data. Previously imported punches are rechecked so corrected mappings can be applied.</p>';
foreach ($errors as $e) {
    echo '<p class="error">' . h($e) . '</p>';
}
if ($message) {
    echo '<p class="success">' . h($message) . '</p>';
}
if (!essl_configured()) {
    echo '<p class="notice">Configure and test the eSSL connection first.</p>';
} else {
    echo '<form method="post">' . csrf_field() . '<label>From <input type="date" name="from" value="' . h($_POST['from'] ?? date('Y-m-d')) . '"></label> <label>To <input type="date" name="to" value="' . h($_POST['to'] ?? date('Y-m-d')) . '"></label> <button name="sync" value="1">Import punch logs</button></form>';
}
echo '</section><section class="card"><h2>Before sync</h2><ol><li>Ensure the SFCMS Student ID matches the eSSL UserId.</li><li>Add each eSSL device and assign its campus.</li><li>Configure the four meal time windows.</li><li>Sync one day and compare with the eSSL source records.</li></ol><p>Meal transactions are counted once per student, meal and date. Re-running sync can retry earlier punches after mappings are fixed.</p></section>';
page_footer();
