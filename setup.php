<?php
require_once '_common.php';
$credentialFile = __DIR__ . '/storage/admin.json';
if (is_file($credentialFile)) { header('Location: login.php'); exit; }
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_is_valid($_POST['csrf_token'] ?? null)) $error = 'Phiên biểu mẫu không hợp lệ.';
    elseif (strlen((string)($_POST['password'] ?? '')) < 10) $error = 'Mật khẩu Admin phải có ít nhất 10 ký tự.';
    elseif (!filter_var($_POST['email'] ?? '', FILTER_VALIDATE_EMAIL)) $error = 'Email không hợp lệ.';
    else {
        $record = ['email' => strtolower(trim($_POST['email'])), 'password_hash' => password_hash($_POST['password'], PASSWORD_DEFAULT)];
        $handle = @fopen($credentialFile, 'x');
        if ($handle && fwrite($handle, json_encode($record)) !== false) { fclose($handle); admin_notice('Đã tạo tài khoản quản trị. Vui lòng đăng nhập.'); admin_redirect('login.php'); }
        if ($handle) fclose($handle);
        $error = 'Không tạo được tài khoản. Kiểm tra quyền ghi thư mục admin/storage hoặc tài khoản đã tồn tại.';
    }
}
admin_header('Thiết lập tài khoản quản trị');
echo '<div class="panel" style="max-width:520px"><p>Tạo tài khoản Admin một lần. Không sử dụng mật khẩu mặc định.</p>';
if ($error) echo '<p class="error">'.e($error).'</p>';
?>
<form method="post"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><label><span>Email quản trị</span><input type="email" name="email" required></label><label><span>Mật khẩu (ít nhất 10 ký tự)</span><input type="password" name="password" minlength="10" required></label><button>Tạo tài khoản Admin</button></form></div>
<?php admin_footer(); ?>
