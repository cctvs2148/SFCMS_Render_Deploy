<?php
require_once 'common.php';
require_super_admin();
$p = db();
$msg = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $code = trim($_POST['device_code'] ?? '');
    $name = trim($_POST['device_name'] ?? '');
    $campus = (int)($_POST['campus_id'] ?? 0);
    $loc = trim($_POST['location_name'] ?? '');

    if ($code === '' || $name === '' || $campus <= 0) {
        $error = 'Enter DeviceId, DeviceFName and select a campus.';
    } else {
        try {
            $q = $p->prepare(
                "INSERT INTO devices (device_code, device_name, campus_id, location_name)
                 VALUES (?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE
                   device_name = VALUES(device_name),
                   campus_id = VALUES(campus_id),
                   location_name = VALUES(location_name),
                   is_active = 1"
            );
            $q->execute([$code, $name, $campus, $loc]);
            $msg = 'Device mapping saved for DeviceId ' . $code . ' (' . $name . ').';
        } catch (Throwable $e) {
            $error = 'Could not save mapping: ' . $e->getMessage();
        }
    }
}

page_header('Biometric Device Mapping');
if ($msg) echo '<p class="success">' . h($msg) . '</p>';
if ($error) echo '<p class="error">' . h($error) . '</p>';

$campuses = $p->query("SELECT id, campus_name FROM campuses WHERE is_active=1 ORDER BY campus_name")->fetchAll();

echo '<section class="card">';
echo '<h2>Add / update eSSL device mapping</h2>';
echo '<p>Use <b>DeviceId</b> as the device code used by punch logs, and <b>DeviceFName</b> as the display name from the eSSL device master.</p>';
echo '<form method="post">' . csrf_field();
echo '<label>eSSL DeviceId (from attendance logs) <input name="device_code" value="' . h($_POST['device_code'] ?? '') . '" placeholder="Example: 19" required></label>';
echo '<label>DeviceFName (from eSSL device master) <input name="device_name" value="' . h($_POST['device_name'] ?? '') . '" placeholder="Example: CHN" required></label>';
echo '<label>Device location / campus code <input name="location_name" value="' . h($_POST['location_name'] ?? '') . '" placeholder="Example: CGL"></label>';
echo '<label>Assign to SFCMS campus <select name="campus_id" required><option value="">Select campus</option>';
foreach ($campuses as $c) {
    $selected = (string)($c['id']) === (string)($_POST['campus_id'] ?? '') ? ' selected' : '';
    echo '<option value="' . (int)$c['id'] . '"' . $selected . '>' . h($c['campus_name']) . '</option>';
}
echo '</select></label><button type="submit">Save mapping</button></form>';
echo '</section>';

$rows = $p->query("SELECT d.*, c.campus_name FROM devices d LEFT JOIN campuses c ON c.id=d.campus_id ORDER BY c.campus_name, d.device_code")->fetchAll();
echo '<section class="card"><h2>Configured devices</h2>';
echo '<table><tr><th>DeviceId</th><th>DeviceFName</th><th>Location</th><th>Campus</th><th>Status</th></tr>';
foreach ($rows as $r) {
    echo '<tr><td>' . h($r['device_code']) . '</td><td>' . h($r['device_name']) . '</td><td>' . h($r['location_name']) . '</td><td>' . h($r['campus_name'] ?? '') . '</td><td>' . (!empty($r['is_active']) ? 'Active' : 'Inactive') . '</td></tr>';
}
echo '</table></section>';
page_footer();
