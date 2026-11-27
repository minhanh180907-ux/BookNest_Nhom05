<?php
require_once __DIR__ . '/config.php';
if (empty($_SESSION['user']['id'])) { $_SESSION['after_login'] = 'order_history.php'; header('Location: login.php'); exit; }
require_once __DIR__ . '/db.php';
$stmt = $pdo->prepare('SELECT order_id, order_code, created_at, subtotal, shipping_fee, total_amount, payment_method, status FROM orders WHERE user_id = ? ORDER BY created_at DESC, order_id DESC');
$stmt->execute([(int)$_SESSION['user']['id']]); $orders = $stmt->fetchAll();
$pageTitle = 'Lịch sử đặt hàng - BookNest'; require __DIR__ . '/header.php';
$paymentLabels = ['cod'=>'Thanh toán khi nhận hàng (COD)','bank'=>'Chuyển khoản ngân hàng','ewallet'=>'Ví điện tử'];
?>
<h1 class="page-title">Lịch sử đặt hàng</h1>
<?php if (!$orders): ?>
<div class="cart-panel empty-state"><div style="font-size:48px">📦</div><h2>Bạn chưa có đơn hàng nào</h2><p>Các đơn hàng đã đặt sẽ được lưu tại đây.</p><a class="btn" href="listing.php">Khám phá sách</a></div>
<?php else: foreach ($orders as $order): ?>
<section class="cart-panel" style="margin-bottom:22px">
<div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap"><div><strong>Mã đơn: <?= e($order['order_code']) ?></strong><p>Ngày đặt: <?= e(date('d/m/Y H:i', strtotime($order['created_at']))) ?></p></div><strong style="color:#12634d"><?= e($order['status']) ?></strong></div>
<?php
$itemsStmt = $pdo->prepare('SELECT book_name, book_author, unit_price, quantity, line_total FROM order_items WHERE order_id = ?');
$itemsStmt->execute([(int)$order['order_id']]); $items = $itemsStmt->fetchAll();
?>
<?php foreach ($items as $item): ?><div style="display:flex;justify-content:space-between;gap:12px;padding:10px 0;border-bottom:1px solid #e8eee9"><div><strong><?= e($item['book_name']) ?></strong><div style="color:#77817b;font-size:13px"><?= e($item['book_author']) ?> · <?= (int)$item['quantity'] ?> cuốn</div></div><strong><?= money($item['line_total']) ?></strong></div><?php endforeach; ?>
<p>Thanh toán: <?= e($paymentLabels[$order['payment_method']] ?? $order['payment_method']) ?></p>
<div style="text-align:right"><p>Tạm tính: <?= money($order['subtotal']) ?></p><p>Phí vận chuyển: <?= money($order['shipping_fee']) ?></p><h3 style="color:#c34d32">Tổng tiền: <?= money($order['total_amount']) ?></h3></div>
</section>
<?php endforeach; endif; ?>
<?php require __DIR__ . '/footer.php'; ?>
