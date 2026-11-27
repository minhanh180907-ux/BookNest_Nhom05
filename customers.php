<?php
require_once __DIR__ . '/_common.php';
admin_require();
require_once dirname(__DIR__) . '/db.php';

$error = '';
$action = (string)($_GET['action'] ?? 'list');
if (!in_array($action, ['list', 'add', 'edit'], true)) {
    $action = 'list';
}

// ------------------------------------------------------------
// 1. XỬ LÝ THÊM / CẬP NHẬT / XÓA TÀI KHOẢN
// ------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_is_valid($_POST['csrf_token'] ?? null)) {
        admin_notice('Yêu cầu không hợp lệ. Vui lòng tải lại trang và thử lại.');
        admin_redirect('customers.php');
    }

    $postAction = (string)($_POST['action'] ?? '');

    // Xóa tài khoản: không xóa nếu người dùng đã phát sinh đơn hàng.
    if ($postAction === 'delete') {
        $deleteId = filter_var($_POST['user_id'] ?? null, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1]
        ]);

        if ($deleteId === false || $deleteId === null) {
            admin_notice('Mã tài khoản không hợp lệ.');
        } else {
            try {
                $orderCheck = $pdo->prepare('SELECT COUNT(*) FROM orders WHERE user_id = :user_id');
                $orderCheck->execute(['user_id' => $deleteId]);
                $orderCount = (int)$orderCheck->fetchColumn();

                if ($orderCount > 0) {
                    admin_notice('Không thể xóa tài khoản này vì khách hàng đã có đơn hàng.');
                } else {
                    $delete = $pdo->prepare('DELETE FROM users WHERE user_id = :user_id');
                    $delete->execute(['user_id' => $deleteId]);
                    admin_notice($delete->rowCount() > 0
                        ? 'Đã xóa tài khoản người dùng.'
                        : 'Không tìm thấy tài khoản cần xóa.');
                }
            } catch (Throwable $exception) {
                error_log('BookNest admin delete customer: ' . $exception->getMessage());
                admin_notice('Không thể xóa tài khoản. Có thể tài khoản đang được liên kết với dữ liệu khác.');
            }
        }

        admin_redirect('customers.php');
    }

    // Lưu tài khoản mới hoặc thông tin cập nhật.
    if ($postAction === 'save') {
        $idValue = trim((string)($_POST['user_id'] ?? ''));
        $id = null;
        if ($idValue !== '') {
            $id = filter_var($idValue, FILTER_VALIDATE_INT, [
                'options' => ['min_range' => 1]
            ]);
            if ($id === false) {
                $error = 'Mã tài khoản không hợp lệ.';
            }
        }

        $editing = $id !== null;
        $fullName = trim((string)($_POST['full_name'] ?? ''));
        $phone = trim((string)($_POST['phone'] ?? ''));
        $email = strtolower(trim((string)($_POST['email'] ?? '')));
        $password = (string)($_POST['password'] ?? '');
        $passwordConfirm = (string)($_POST['password_confirm'] ?? '');

        $customer = [
            'user_id' => $id,
            'full_name' => $fullName,
            'email' => $email,
            'phone' => $phone,
        ];

        // BookNest hiện dùng số điện thoại làm username, giống trang đăng ký khách hàng.
        $username = $phone;

        if ($error === '' && ($fullName === '' || mb_strlen($fullName, 'UTF-8') < 2 || mb_strlen($fullName, 'UTF-8') > 100)) {
            $error = 'Họ và tên phải có từ 2 đến 100 ký tự.';
        } elseif ($error === '' && !preg_match('/^[0-9]{10,11}$/', $phone)) {
            $error = 'Số điện thoại phải gồm 10–11 chữ số.';
        } elseif ($error === '' && (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190)) {
            $error = 'Email không hợp lệ hoặc vượt quá 190 ký tự.';
        } elseif ($error === '' && !$editing && strlen($password) < 8) {
            $error = 'Mật khẩu phải có ít nhất 8 ký tự.';
        } elseif ($error === '' && $password !== '' && strlen($password) < 8) {
            $error = 'Mật khẩu mới phải có ít nhất 8 ký tự.';
        } elseif ($error === '' && $password !== $passwordConfirm) {
            $error = 'Mật khẩu xác nhận không trùng khớp.';
        }

        if ($error === '') {
            try {
                // Kiểm tra email, số điện thoại và username không bị trùng.
                $duplicate = $pdo->prepare(
                    'SELECT COUNT(*) FROM users
                     WHERE (email = :email OR phone = :phone OR username = :username)
                       AND user_id <> :user_id'
                );
                $duplicate->execute([
                    'email' => $email,
                    'phone' => $phone,
                    'username' => $username,
                    'user_id' => $editing ? $id : 0,
                ]);

                if ((int)$duplicate->fetchColumn() > 0) {
                    $error = 'Email hoặc số điện thoại đã được đăng ký sử dụng.';
                } elseif ($editing) {
                    // Kiểm tra tài khoản có tồn tại trước khi cập nhật.
                    $exists = $pdo->prepare('SELECT COUNT(*) FROM users WHERE user_id = :user_id');
                    $exists->execute(['user_id' => $id]);
                    if ((int)$exists->fetchColumn() === 0) {
                        $error = 'Không tìm thấy tài khoản cần cập nhật.';
                    } elseif ($password !== '') {
                        $update = $pdo->prepare(
                            'UPDATE users
                             SET full_name = :full_name,
                                 username = :username,
                                 email = :email,
                                 phone = :phone,
                                 password_hash = :password_hash
                             WHERE user_id = :user_id'
                        );
                        $update->execute([
                            'full_name' => $fullName,
                            'username' => $username,
                            'email' => $email,
                            'phone' => $phone,
                            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                            'user_id' => $id,
                        ]);
                        admin_notice('Đã cập nhật thông tin và mật khẩu tài khoản.');
                        admin_redirect('customers.php');
                    } else {
                        $update = $pdo->prepare(
                            'UPDATE users
                             SET full_name = :full_name,
                                 username = :username,
                                 email = :email,
                                 phone = :phone
                             WHERE user_id = :user_id'
                        );
                        $update->execute([
                            'full_name' => $fullName,
                            'username' => $username,
                            'email' => $email,
                            'phone' => $phone,
                            'user_id' => $id,
                        ]);
                        admin_notice('Đã cập nhật thông tin tài khoản người dùng.');
                        admin_redirect('customers.php');
                    }
                } else {
                    $insert = $pdo->prepare(
                        'INSERT INTO users (full_name, username, email, phone, password_hash)
                         VALUES (:full_name, :username, :email, :phone, :password_hash)'
                    );
                    $insert->execute([
                        'full_name' => $fullName,
                        'username' => $username,
                        'email' => $email,
                        'phone' => $phone,
                        'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                    ]);
                    admin_notice('Đã thêm tài khoản người dùng mới.');
                    admin_redirect('customers.php');
                }
            } catch (Throwable $exception) {
                error_log('BookNest admin save customer: ' . $exception->getMessage());
                $error = 'Không thể lưu tài khoản. Hãy kiểm tra dữ liệu và cấu trúc bảng users trong MySQL.';
            }
        }

        // Khi POST lưu có lỗi, tiếp tục hiển thị chính biểu mẫu để người dùng sửa lại.
        $action = $editing ? 'edit' : 'add';
    }
}

// ------------------------------------------------------------
// 2. CHUẨN BỊ DỮ LIỆU CHO FORM THÊM / CẬP NHẬT
// ------------------------------------------------------------
$customer = $customer ?? [
    'user_id' => null,
    'full_name' => '',
    'email' => '',
    'phone' => '',
];

if ($action === 'edit' && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1]
    ]);

    if ($id === false || $id === null) {
        admin_notice('Mã tài khoản không hợp lệ.');
        admin_redirect('customers.php');
    }

    try {
        $find = $pdo->prepare('SELECT user_id, full_name, email, phone FROM users WHERE user_id = :id');
        $find->execute(['id' => $id]);
        $record = $find->fetch(PDO::FETCH_ASSOC);

        if (!$record) {
            admin_notice('Không tìm thấy tài khoản người dùng.');
            admin_redirect('customers.php');
        }
        $customer = $record;
    } catch (Throwable $exception) {
        error_log('BookNest admin customer load: ' . $exception->getMessage());
        $error = 'Không thể tải thông tin tài khoản từ MySQL.';
    }
}

// ------------------------------------------------------------
// 3. HIỂN THỊ FORM THÊM / CẬP NHẬT TRÊN CHÍNH customers.php
// ------------------------------------------------------------
if ($action === 'add' || $action === 'edit') {
    $editing = $action === 'edit';
    admin_header($editing ? 'Cập nhật tài khoản người dùng' : 'Thêm tài khoản người dùng');
    ?>

    <?php if ($error !== ''): ?>
        <p class="error"><?= e($error) ?></p>
    <?php endif; ?>

    <div class="panel">
        <form method="post" action="customers.php?action=<?= $editing ? 'edit' : 'add' ?><?= $editing && !empty($customer['user_id']) ? '&id=' . (int)$customer['user_id'] : '' ?>">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="save">
            <?php if ($editing): ?>
                <input type="hidden" name="user_id" value="<?= (int)($customer['user_id'] ?? $_POST['user_id'] ?? 0) ?>">
            <?php endif; ?>

            <div class="formgrid">
                <label>
                    <span>Họ và tên</span>
                    <input type="text" name="full_name" minlength="2" maxlength="100" required value="<?= e($customer['full_name'] ?? '') ?>" placeholder="Nhập họ và tên">
                </label>
                <label>
                    <span>Số điện thoại</span>
                    <input type="tel" name="phone" minlength="10" maxlength="11" pattern="[0-9]{10,11}" required value="<?= e($customer['phone'] ?? '') ?>" placeholder="Nhập số điện thoại">
                </label>
                <label class="full">
                    <span>Email</span>
                    <input type="email" name="email" maxlength="190" required value="<?= e($customer['email'] ?? '') ?>" placeholder="example@email.com">
                </label>
                <label>
                    <span><?= $editing ? 'Mật khẩu mới (không bắt buộc)' : 'Mật khẩu' ?></span>
                    <input type="password" name="password" minlength="8" <?= $editing ? '' : 'required' ?> autocomplete="new-password" placeholder="Ít nhất 8 ký tự">
                </label>
                <label>
                    <span>Xác nhận mật khẩu<?= $editing ? ' mới' : '' ?></span>
                    <input type="password" name="password_confirm" minlength="8" <?= $editing ? '' : 'required' ?> autocomplete="new-password" placeholder="Nhập lại mật khẩu">
                </label>
            </div>

            <p class="muted">Tên đăng nhập được tự động gán bằng số điện thoại, giống cách đăng ký tài khoản hiện tại của BookNest.</p>
            <?php if ($editing): ?>
                <p class="muted">Để trống hai ô mật khẩu nếu không muốn thay đổi mật khẩu hiện tại.</p>
            <?php else: ?>
                <p class="muted">Mật khẩu được mã hóa bằng password_hash() trước khi lưu vào database.</p>
            <?php endif; ?>

            <p>
                <button type="submit"><?= $editing ? 'Lưu thay đổi' : 'Thêm tài khoản' ?></button>
                <a class="btn secondary" href="customers.php">Quay lại danh sách</a>
            </p>
        </form>
    </div>

    <?php
    admin_footer();
    exit;
}

// ------------------------------------------------------------
// 4. TÌM KIẾM, PHÂN TRANG VÀ HIỂN THỊ DANH SÁCH NGƯỜI DÙNG
// ------------------------------------------------------------
$keyword = trim((string)($_GET['q'] ?? ''));
if (strlen($keyword) > 100) {
    $keyword = substr($keyword, 0, 100);
}

$whereSql = '';
$params = [];
if ($keyword !== '') {
    $whereSql = ' WHERE full_name LIKE :kw_name
                  OR email LIKE :kw_email
                  OR phone LIKE :kw_phone';
    $searchValue = '%' . $keyword . '%';
    $params = [
        ':kw_name' => $searchValue,
        ':kw_email' => $searchValue,
        ':kw_phone' => $searchValue,
    ];
}

$perPage = 5;
$page = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT, [
    'options' => ['default' => 1, 'min_range' => 1]
]);

$customers = [];
$totalCustomers = 0;
$totalPages = 1;
$firstRecord = 0;
$lastRecord = 0;

try {
    $countStmt = $pdo->prepare('SELECT COUNT(*) FROM users' . $whereSql);
    foreach ($params as $placeholder => $value) {
        $countStmt->bindValue($placeholder, $value, PDO::PARAM_STR);
    }
    $countStmt->execute();
    $totalCustomers = (int)$countStmt->fetchColumn();

    $totalPages = max(1, (int)ceil($totalCustomers / $perPage));
    $page = min($page, $totalPages);
    $offset = ($page - 1) * $perPage;

    $listStmt = $pdo->prepare(
        'SELECT user_id, full_name, email, phone
         FROM users' . $whereSql . '
         ORDER BY user_id DESC
         LIMIT :limit OFFSET :offset'
    );
    foreach ($params as $placeholder => $value) {
        $listStmt->bindValue($placeholder, $value, PDO::PARAM_STR);
    }
    $listStmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $listStmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $listStmt->execute();
    $customers = $listStmt->fetchAll(PDO::FETCH_ASSOC);

    if ($totalCustomers > 0) {
        $firstRecord = $offset + 1;
        $lastRecord = min($offset + count($customers), $totalCustomers);
    }
} catch (Throwable $exception) {
    error_log('BookNest admin customers list: ' . $exception->getMessage());
    $error = 'Không thể tải danh sách tài khoản từ MySQL. Hãy kiểm tra kết nối database và cấu trúc bảng users.';
}

admin_header('Quản lý tài khoản người dùng');
?>

<div class="panel">
    <div style="display:flex;justify-content:space-between;gap:12px;align-items:center;flex-wrap:wrap">
        <div>
            <h2 style="margin-top:0">Danh sách người dùng</h2>
            <p class="muted" style="margin-bottom:0">Tổng số tài khoản: <strong><?= (int)$totalCustomers ?></strong></p>
        </div>
        <a class="btn" href="customers.php?action=add">+ Thêm tài khoản</a>
    </div>
</div>

<?php if ($error !== ''): ?>
    <p class="error"><?= e($error) ?></p>
<?php else: ?>
    <div class="panel">
        <form method="get" action="customers.php" style="display:flex;gap:10px;align-items:end;flex-wrap:wrap;margin:0">
            <label style="flex:1;min-width:220px;margin:0">
                <span>Tìm kiếm người dùng</span>
                <input type="search" name="q" value="<?= e($keyword) ?>" placeholder="Nhập họ tên, email hoặc số điện thoại">
            </label>
            <button type="submit">Tìm kiếm</button>
            <a class="btn secondary" href="customers.php">Làm mới</a>
        </form>
    </div>

    <div class="panel tablewrap">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Họ và tên</th>
                    <th>Email</th>
                    <th>Số điện thoại</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$customers): ?>
                    <tr>
                        <td colspan="5" style="text-align:center;padding:24px">
                            <?= $keyword !== '' ? 'Không tìm thấy tài khoản phù hợp.' : 'Chưa có tài khoản người dùng.' ?>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($customers as $customer): ?>
                        <tr>
                            <td><?= (int)$customer['user_id'] ?></td>
                            <td><?= e($customer['full_name']) ?></td>
                            <td><?= e($customer['email']) ?></td>
                            <td><?= e($customer['phone'] ?? '') ?></td>
                            <td>
                                <div class="actions">
                                    <a class="btn" href="customers.php?action=edit&id=<?= (int)$customer['user_id'] ?>">Cập nhật</a>
                                    <form class="inline" method="post" action="customers.php" onsubmit="return confirm('Bạn có chắc muốn xóa tài khoản này? Tài khoản đã có đơn hàng sẽ không được xóa.');">
                                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="user_id" value="<?= (int)$customer['user_id'] ?>">
                                        <button class="btn danger" type="submit">Xóa</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin:16px 0">
        <p class="muted" style="margin:0">
            Hiển thị <?= (int)$firstRecord ?>–<?= (int)$lastRecord ?> trong <?= (int)$totalCustomers ?> tài khoản. Mỗi trang <?= $perPage ?> tài khoản.
        </p>
        <?php if ($totalPages > 1): ?>
            <div class="actions" aria-label="Điều hướng trang">
                <?php if ($page > 1): ?>
                    <a class="btn secondary" href="?<?= e(http_build_query(['q' => $keyword, 'page' => $page - 1])) ?>">&lt; Trước</a>
                <?php endif; ?>
                <?php for ($pageNumber = 1; $pageNumber <= $totalPages; $pageNumber++): ?>
                    <?php if ($pageNumber === $page): ?>
                        <span class="btn" aria-current="page"><?= $pageNumber ?></span>
                    <?php else: ?>
                        <a class="btn secondary" href="?<?= e(http_build_query(['q' => $keyword, 'page' => $pageNumber])) ?>"><?= $pageNumber ?></a>
                    <?php endif; ?>
                <?php endfor; ?>
                <?php if ($page < $totalPages): ?>
                    <a class="btn secondary" href="?<?= e(http_build_query(['q' => $keyword, 'page' => $page + 1])) ?>">Sau &gt;</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
<?php endif; ?>

<?php admin_footer(); ?>
