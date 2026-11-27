<?php
// BookNest Admin – Danh sách đơn hàng dùng chung cơ sở dữ liệu với trang đặt hàng.
require_once __DIR__ . '/_common.php';
admin_require();

$statuses = ['Đang xử lý', 'Đã xác nhận', 'Đang giao', 'Hoàn thành', 'Đã hủy'];
$paymentLabels = [
    'cod' => 'Thanh toán khi nhận hàng (COD)',
    'bank' => 'Chuyển khoản ngân hàng',
    'ewallet' => 'Ví điện tử',
];
$orders = [];
$itemsByOrder = [];
$stats = ['total_orders' => 0, 'processing' => 0, 'finished' => 0, 'total_value' => 0];
$error = '';
$selectedStatus = (string)($_GET['status'] ?? '');
if ($selectedStatus !== '' && !in_array($selectedStatus, $statuses, true)) {
    $selectedStatus = '';
}

try {
    // Dùng cùng kết nối booknest với cart.php và order_history.php.
    require_once dirname(__DIR__) . '/db.php';

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!csrf_is_valid($_POST['csrf_token'] ?? null)) {
            admin_notice('Phiên biểu mẫu không hợp lệ. Vui lòng tải lại trang.');
        } else {
            $orderId = filter_var($_POST['order_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $newStatus = trim((string)($_POST['status'] ?? ''));
            if ($orderId === false || $orderId === null || !in_array($newStatus, $statuses, true)) {
                admin_notice('Mã đơn hoặc trạng thái không hợp lệ.');
            } else {
                $stmt = $pdo->prepare('UPDATE orders SET status = :status WHERE order_id = :id');
                $stmt->execute(['status' => $newStatus, 'id' => $orderId]);
                admin_notice($stmt->rowCount() ? 'Đã cập nhật trạng thái đơn hàng.' : 'Không có thay đổi hoặc không tìm thấy đơn hàng.');
            }
        }
        // Chặn gửi lại form sau khi refresh (PRG).
        header('Location: orders.php');
        exit;
    }

    $stats = $pdo->query(
        "SELECT COUNT(*) AS total_orders,
                COALESCE(SUM(CASE WHEN status = 'Đang xử lý' THEN 1 ELSE 0 END), 0) AS processing,
                COALESCE(SUM(CASE WHEN status = 'Hoàn thành' THEN 1 ELSE 0 END), 0) AS finished,
                COALESCE(SUM(CASE WHEN status <> 'Đã hủy' THEN total_amount ELSE 0 END), 0) AS total_value
         FROM orders"
    )->fetch(PDO::FETCH_ASSOC) ?: $stats;

    $query = 'SELECT o.order_id, o.order_code, o.created_at, o.subtotal,
                     o.shipping_fee, o.total_amount, o.payment_method, o.status,
                     u.full_name, u.email, u.phone
              FROM orders o
              JOIN users u ON u.user_id = o.user_id';
    $values = [];
    if ($selectedStatus !== '') {
        $query .= ' WHERE o.status = ?';
        $values[] = $selectedStatus;
    }
    $query .= ' ORDER BY o.created_at DESC, o.order_id DESC LIMIT 100';
    $stmt = $pdo->prepare($query);
    $stmt->execute($values);
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if ($orders) {
        $orderIds = array_map(static fn($o) => (int)$o['order_id'], $orders);
        $markers = implode(',', array_fill(0, count($orderIds), '?'));
        $stmt = $pdo->prepare(
            'SELECT order_id, book_name, book_author, quantity, unit_price, line_total
             FROM order_items WHERE order_id IN (' . $markers . ')
             ORDER BY order_id DESC, order_item_id ASC'
        );
        $stmt->execute($orderIds);
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $item) {
            $itemsByOrder[(int)$item['order_id']][] = $item;
        }
    }
} catch (Throwable $exception) {
    error_log('BookNest admin orders: ' . $exception->getMessage());
    $error = 'Không đọc được dữ liệu đơn hàng từ MySQL. Hãy kiểm tra db.php và chắc chắn database booknest đã có bảng orders, order_items. Nếu chưa có, import file tao_bang_don_hang.sql kèm theo.';
}

admin_header('Quản lý đơn hàng');
?>
<div class="panel">
    <h2>Đơn hàng BookNest</h2>
    <p class="muted">Hiển thị đơn hàng khách đã đặt và lưu trong MySQL. Trạng thái cập nhật tại đây cũng hiển thị trong trang Lịch sử đặt hàng của khách.</p>
</div>

<?php if ($error !== ''): ?>
    <p class="error"><?= e($error) ?></p>
<?php else: ?>
    <div class="stats">
        <div class="stat">Tổng đơn hàng<b><?= (int)$stats['total_orders'] ?></b></div>
        <div class="stat">Đang xử lý<b><?= (int)$stats['processing'] ?></b></div>
        <div class="stat">Tổng giá trị đơn chưa hủy<b style="font-size:25px"><?= money($stats['total_value']) ?></b></div>
    </div>

    <div class="panel" style="display:flex;align-items:center;gap:12px;flex-wrap:wrap">
        <form method="get" style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;margin:0">
            <label for="filterStatus" style="margin:0">Lọc trạng thái:</label>
            <select id="filterStatus" name="status" style="width:auto;min-width:180px">
                <option value="">Tất cả đơn hàng</option>
                <?php foreach ($statuses as $status): ?>
                    <option value="<?= e($status) ?>" <?= $selectedStatus === $status ? 'selected' : '' ?>><?= e($status) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit">Lọc</button>
            <a class="btn secondary" href="orders.php">Làm mới</a>
        </form>
    </div>

    <?php if (!$orders): ?>
        <div class="panel" style="text-align:center;padding:30px">
            <h2>Chưa có đơn hàng<?= $selectedStatus !== '' ? ' ở trạng thái này' : '' ?></h2>
            <p>Đăng nhập tài khoản khách tại Site Public, thêm sách vào giỏ và đặt hàng để kiểm tra.</p>
        </div>
    <?php else: ?>
        <p class="muted">Hiển thị tối đa 100 đơn gần nhất<?= $selectedStatus !== '' ? ' theo trạng thái đã lọc' : '' ?>.</p>
        <?php foreach ($orders as $order): ?>
            <section class="panel" style="margin-bottom:20px">
                <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;align-items:start">
                    <div>
                        <h2 style="margin:0 0 8px">Mã đơn: <?= e($order['order_code']) ?></h2>
                        <p class="muted" style="margin:5px 0">Ngày đặt: <?= e(date('d/m/Y H:i', strtotime($order['created_at']))) ?></p>
                        <p style="margin:6px 0"><strong>Khách hàng:</strong> <?= e($order['full_name']) ?></p>
                        <p style="margin:6px 0"><strong>Email:</strong> <?= e($order['email']) ?>
                            <?php if ($order['phone'] !== ''): ?> · <?= e($order['phone']) ?><?php endif; ?>
                        </p>
                    </div>
                    <form method="post" style="display:flex;align-items:end;gap:8px;flex-wrap:wrap;margin:0">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="order_id" value="<?= (int)$order['order_id'] ?>">
                        <label style="margin:0">Trạng thái đơn hàng
                            <select name="status" style="width:auto;min-width:180px;margin-top:6px">
                                <?php foreach ($statuses as $status): ?>
                                    <option value="<?= e($status) ?>" <?= $order['status'] === $status ? 'selected' : '' ?>><?= e($status) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                        <button type="submit">Cập nhật</button>
                    </form>
                </div>

                <div class="tablewrap" style="margin-top:18px">
                    <table>
                        <thead><tr><th>Sản phẩm</th><th>Số lượng</th><th>Đơn giá</th><th>Thành tiền</th></tr></thead>
                        <tbody>
                        <?php foreach ($itemsByOrder[(int)$order['order_id']] ?? [] as $item): ?>
                            <tr>
                                <td><strong><?= e($item['book_name']) ?></strong><br><small class="muted"><?= e($item['book_author']) ?></small></td>
                                <td><?= (int)$item['quantity'] ?></td>
                                <td><?= money($item['unit_price']) ?></td>
                                <td><strong><?= money($item['line_total']) ?></strong></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <p style="margin-top:16px"><strong>Thanh toán:</strong> <?= e($paymentLabels[$order['payment_method']] ?? $order['payment_method']) ?></p>
                <div style="text-align:right">
                    <p>Tạm tính: <?= money($order['subtotal']) ?></p>
                    <p>Phí vận chuyển: <?= money($order['shipping_fee']) ?></p>
                    <h2 style="color:#c34d32">Tổng tiền: <?= money($order['total_amount']) ?></h2>
                </div>
            </section>
        <?php endforeach; ?>
    <?php endif; ?>
<?php endif; ?>
<?php admin_footer(); ?>
