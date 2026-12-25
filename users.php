<?php
require_once 'common.php';
require_super_admin();

$p = db();
$message = '';
$error = '';
$roles = ['super_admin', 'campus_admin', 'management'];
$profiles = ['all', 'dashboard_reports'];
$campuses = $p->query('SELECT id,campus_name FROM campuses WHERE is_active=1 ORDER BY campus_name')->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    $role = $_POST['role'] ?? '';
    $profile = $_POST['access_profile'] ?? '';
    $campusId = (int)($_POST['campus_id'] ?? 0);

    if (!in_array($role, $roles, true) || !in_array($profile, $profiles, true)) {
        $error = 'Choose a valid role and menu access profile.';
    } elseif ($role === 'super_admin' && $profile !== 'all') {
        $error = 'Super admins must use role-based access. Choose another role for a restricted account.';
    } elseif ($role === 'campus_admin' && $campusId < 1) {
        $error = 'Select a campus for campus administrators.';
    } elseif ($role === 'campus_admin' && !in_array($campusId, array_map('intval', array_column($campuses, 'id')), true)) {
        $error = 'Select an active campus.';
    } elseif ($action === 'create') {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        if (!preg_match('/^[A-Za-z0-9_.-]{3,60}$/', $username)) {
            $error = 'Username must be 3-60 characters and use only letters, numbers, dots, underscores or hyphens.';
        } elseif (strlen($password) < 14) {
            $error = 'Use an initial password with at least 14 characters.';
        } else {
            try {
                $query = $p->prepare('INSERT INTO app_users(username,password_hash,role,campus_id,access_profile) VALUES(?,?,?,?,?)');
                $query->execute([$username, password_hash($password, PASSWORD_DEFAULT), $role, $role === 'campus_admin' ? $campusId : null, $profile]);
                $message = 'User created.';
            } catch (PDOException $e) {
                if ($e->getCode() === '23000') {
                    $error = 'That username is already in use.';
                } else {
                    throw $e;
                }
            }
        }
    } elseif ($action === 'update') {
        $userId = (int)($_POST['user_id'] ?? 0);
        $password = $_POST['password'] ?? '';
        if ($userId === (int)$_SESSION['user']['id']) {
            $error = 'You cannot change your own account from User Management.';
        } elseif ($userId < 1) {
            $error = 'Select a valid user.';
        } elseif ($password !== '' && strlen($password) < 14) {
            $error = 'A new password must have at least 14 characters.';
        } else {
            $active = isset($_POST['is_active']) ? 1 : 0;
            $sql = 'UPDATE app_users SET role=?,campus_id=?,access_profile=?,is_active=?';
            $args = [$role, $role === 'campus_admin' ? $campusId : null, $profile, $active];
            if ($password !== '') {
                $sql .= ',password_hash=?';
                $args[] = password_hash($password, PASSWORD_DEFAULT);
            }
            $sql .= ' WHERE id=?';
            $args[] = $userId;
            $p->prepare($sql)->execute($args);
            $message = 'User updated.';
        }
    } else {
        $error = 'Invalid user management action.';
    }
}

$users = $p->query('SELECT id,username,role,campus_id,access_profile,is_active FROM app_users ORDER BY username')->fetchAll();
page_header('User Management');
if ($message) echo '<p class="success">'.h($message).'</p>';
if ($error) echo '<p class="error">'.h($error).'</p>';
?>
<section class="panel">
    <h2>Create user</h2>
    <p>Choose Dashboard &amp; Reports only to hide all other menu items and block direct access to those pages.</p>
    <form method="post" class="formgrid">
        <?=csrf_field()?>
        <input type="hidden" name="action" value="create">
        <label>Username<input name="username" minlength="3" maxlength="60" required></label>
        <label>Initial password<input type="password" name="password" minlength="14" autocomplete="new-password" required></label>
        <label>Role<select name="role" required><?php foreach ($roles as $role):?><option value="<?=h($role)?>" <?=$role === 'management' ? 'selected' : ''?>><?=h(ucwords(str_replace('_', ' ', $role)))?></option><?php endforeach;?></select></label>
        <label>Menu access<select name="access_profile" required><option value="dashboard_reports">Dashboard &amp; Reports only</option><option value="all">Role-based access</option></select></label>
        <label>Campus (required for campus administrators)<select name="campus_id"><option value="0">Not assigned</option><?php foreach ($campuses as $campus):?><option value="<?=$campus['id']?>"><?=h($campus['campus_name'])?></option><?php endforeach;?></select></label>
        <button>Create user</button>
    </form>
</section>
<section class="panel">
    <h2>Existing users</h2>
    <div class="scroll"><table>
        <tr><th>Username</th><th>Role</th><th>Campus</th><th>Menu access</th><th>Status</th><th>Update</th></tr>
        <?php foreach ($users as $user):?>
            <tr>
                <td><?=h($user['username'])?></td>
                <?php if ((int)$user['id'] === (int)$_SESSION['user']['id']):?>
                    <td><?=h(ucwords(str_replace('_', ' ', $user['role'])))?></td>
                    <td><?=h($user['campus_id'] ? 'Assigned' : 'None')?></td>
                    <td><?=h($user['access_profile'] === 'dashboard_reports' ? 'Dashboard & Reports only' : 'Role-based access')?></td>
                    <td><?=$user['is_active'] ? 'Active' : 'Inactive'?></td>
                    <td>Current account</td>
                <?php else:?>
                    <td colspan="5">
                        <form method="post" class="filters">
                            <?=csrf_field()?>
                            <input type="hidden" name="action" value="update">
                            <input type="hidden" name="user_id" value="<?=$user['id']?>">
                            <label>Role<select name="role"><?php foreach ($roles as $role):?><option value="<?=h($role)?>" <?=$user['role'] === $role ? 'selected' : ''?>><?=h(ucwords(str_replace('_', ' ', $role)))?></option><?php endforeach;?></select></label>
                            <label>Campus<select name="campus_id"><option value="0">Not assigned</option><?php foreach ($campuses as $campus):?><option value="<?=$campus['id']?>" <?=((int)$user['campus_id'] === (int)$campus['id'] ? 'selected' : '')?>><?=h($campus['campus_name'])?></option><?php endforeach;?></select></label>
                            <label>Menu access<select name="access_profile"><option value="all" <?=$user['access_profile'] === 'all' ? 'selected' : ''?>>Role-based access</option><option value="dashboard_reports" <?=$user['access_profile'] === 'dashboard_reports' ? 'selected' : ''?>>Dashboard &amp; Reports only</option></select></label>
                            <label>Set new password (optional)<input type="password" name="password" minlength="14" autocomplete="new-password"></label>
                            <label><input type="checkbox" name="is_active" value="1" <?=$user['is_active'] ? 'checked' : ''?>> Active</label>
                            <button>Save</button>
                        </form>
                    </td>
                <?php endif;?>
            </tr>
        <?php endforeach;?>
    </table></div>
</section>
<?php page_footer(); ?>
