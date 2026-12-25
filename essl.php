<?php
require_once 'essl_lib.php'; require_super_admin();
page_header('eSSL Database Integration');
echo '<section class="card"><h2>Read-only source connection</h2><p>SFCMS reads punch records from the existing eSSL SQL Server or Oracle database. It does not write to, alter, or delete eSSL records.</p>';
if (!defined('ESSL_ENABLED') || !ESSL_ENABLED) {
 echo '<p class="notice">Connection is not configured yet.</p><ol><li>Copy <code>essl.local.sample.php</code> to <code>essl.local.php</code>.</li><li>Enter the database engine, host, port, database/service, read-only username and password.</li><li>Set <code>ESSL_ENABLED</code> to <code>true</code>.</li><li>Enable the required PHP extension and restart Apache.</li></ol>';
} else {
 echo '<p>Configured engine: <b>'.h(ESSL_DRIVER).'</b></p>';
 if(isset($_POST['test'])) {
    verify_csrf();
  try { $pdo=essl_pdo(); $pdo->query('SELECT 1'); echo '<p class="success">Connection successful.</p>'; }
  catch(Throwable $e){echo '<p class="error">Connection failed: '.h($e->getMessage()).'</p>';}
 }
 echo '<form method="post">'.csrf_field().'<button name="test" value="1">Test eSSL connection</button></form>';
 echo '<p>After the connection test succeeds, use the Sync page to import punch records.</p><p><a class="button" href="sync.php">Open eSSL Sync</a></p>';
}
echo '</section><section class="card"><h2>Required PHP driver</h2><ul><li>SQL Server: <code>pdo_sqlsrv</code> extension (Microsoft ODBC Driver + PHP PDO_SQLSRV).</li><li>Oracle: <code>pdo_oci</code> extension and Oracle client/Instant Client.</li></ul><p>Only the driver for the selected database engine is required.</p></section>';
page_footer();
