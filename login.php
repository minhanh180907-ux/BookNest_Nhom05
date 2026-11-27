<?php
require_once '_common.php';
$credentialFile = __DIR__ . '/storage/admin.json';
if (!is_file($credentialFile)) { header('Location: setup.php'); exit; }
if (admin_ok()) admin_redirect('index.php');
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $creds = json_decode((string)file_get_contents($credentialFile), true);
    if (!csrf_is_valid($_POST['csrf_token'] ?? null)) $error = 'Phiên biểu mẫu không hợp lệ.';
    elseif (is_array($creds) && hash_equals($creds['email'], strtolower(trim($_POST['email'] ?? ''))) && password_verify($_POST['password'] ?? '', $creds['password_hash'])) {
        session_regenerate_id(true); $_SESSION['booknest_admin'] = true; admin_redirect('index.php');
    } else $error = 'Sai email hoặc mật khẩu Admin.';
}
admin_header('Đăng nhập quản trị');
echo '<div class="panel" style="max-width:520px">';
if ($error) echo '<p class="error">'.e($error).'</p>';
?>
<form method="post"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><label><span>Email quản trị</span><input type="email" name="email" required></label><label><span>Mật khẩu</span><input type="password" name="password" required></label><button>Đăng nhập Admin</button></form></div>
<?php admin_footer(); ?>
