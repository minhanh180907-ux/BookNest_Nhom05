<?php
require_once __DIR__ . '/_common.php';
require_once __DIR__ . '/_accounts.php';

$firstAccount = !bn_admin_has_account();
if (!$firstAccount && !admin_ok()) admin_redirect('login.php');

$error = '';
$name = trim((string)($_POST['name'] ?? ''));
$email = trim((string)($_POST['email'] ?? ''));
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_is_valid($_POST['csrf_token'] ?? null)) {
        $error = 'Phiên biểu mẫu không hợp lệ. Vui lòng tải lại trang.';
    } elseif (($_POST['password'] ?? '') !== ($_POST['confirm_password'] ?? '')) {
        $error = 'Mật khẩu xác nhận không khớp.';
    } else {
        $created = bn_admin_create_account($name, $email, (string)($_POST['password'] ?? ''), $error);
        if ($created) {
            if ($firstAccount) {
                session_regenerate_id(true);
                $_SESSION['booknest_admin'] = true;
                $_SESSION['booknest_admin_email'] = bn_admin_normalize_email($email);
                $_SESSION['booknest_admin_name'] = $name;
                admin_notice('Tạo tài khoản Admin đầu tiên thành công.');
                admin_redirect('index.php');
            }
            admin_notice('Đã đăng ký Admin mới: ' . bn_admin_normalize_email($email) . '. Tài khoản mới có thể đăng nhập tại trang Đăng nhập Admin.');
            admin_redirect('register.php');
        }
    }
}
$accounts = bn_admin_accounts();
admin_header($firstAccount ? 'Đăng ký Admin đầu tiên' : 'Đăng ký tài khoản Admin mới');
?>
<div class="panel" style="max-width:600px">
    <p><?= $firstAccount
        ? 'Hệ thống chưa có tài khoản quản trị. Hãy tạo tài khoản Admin đầu tiên.'
        : 'Tạo tài khoản quản trị cho thành viên khác. Tài khoản mới có thể đăng nhập riêng và dùng các chức năng Admin.' ?></p>
    <?php if ($error): ?><p class="error"><?= e($error) ?></p><?php endif; ?>
    <form method="post">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <label><span>Họ tên Admin</span><input name="name" value="<?= e($name) ?>" maxlength="100" required autocomplete="name"></label>
        <label><span>Email đăng nhập</span><input type="email" name="email" value="<?= e($email) ?>" maxlength="190" required autocomplete="email"></label>
        <label><span>Mật khẩu (ít nhất 10 ký tự)</span><input type="password" name="password" minlength="10" maxlength="72" required autocomplete="new-password"></label>
        <label><span>Nhập lại mật khẩu</span><input type="password" name="confirm_password" minlength="10" maxlength="72" required autocomplete="new-password"></label>
        <button type="submit"><?= $firstAccount ? 'Tạo Admin đầu tiên' : '+ Đăng ký Admin mới' ?></button>
    </form>
</div>
<?php if (!$firstAccount && admin_ok()): ?>
<div class="panel" style="max-width:800px">
    <h2>Danh sách tài khoản quản trị</h2>
    <?php if ($accounts === null): ?>
        <p class="error">Không đọc được danh sách tài khoản. Kiểm tra admin/storage.</p>
    <?php else: ?>
    <div class="tablewrap"><table><thead><tr><th>Họ tên</th><th>Email</th><th>Ghi chú</th></tr></thead><tbody>
    <?php foreach ($accounts as $account): ?>
    <tr><td><?= e($account['name']) ?></td><td><?= e($account['email']) ?></td><td><?= $account['legacy'] ? 'Tài khoản cũ (vẫn hoạt động)' : 'Tài khoản mới' ?></td></tr>
    <?php endforeach; ?>
    </tbody></table></div>
    <?php endif; ?>
</div>
<?php endif; ?>
<?php admin_footer(); ?>
