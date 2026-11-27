
<?php
require_once 'config.php';

$message = '';
$shippingFee = 20000;

// XỬ LÝ CÁC THAO TÁC GIỎ HÀNG
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $action = $_POST['action'] ?? '';
    $id = $_POST['book_id'] ?? '';

    // 1. THÊM SẢN PHẨM
    if ($action === 'add') {
        $qty = filter_var($_POST['quantity'] ?? 1, FILTER_VALIDATE_INT);
        $qty = ($qty && $qty > 0) ? min(99, $qty) : 1;

        $added = add_to_cart($id, $qty);
        $message = $added
            ? 'Đã thêm sản phẩm vào giỏ hàng.'
            : (isset($BOOKS[$id]) && book_stock($BOOKS[$id]) === 0
                ? 'Sản phẩm đã hết hàng, không thể thêm vào giỏ.'
                : 'Số lượng đặt vượt tồn kho hoặc sản phẩm không hợp lệ.');

        // Nút "Mua ngay" tại Detail: giữ sách trong giỏ và yêu cầu đăng nhập.
        if ($added && isset($_POST['buy_now'])) {
            if (empty($_SESSION['user']['id'])) {
                $_SESSION['after_login'] = 'cart.php';
                $_SESSION['cart_notice'] = 'Vui lòng đăng nhập để tiếp tục mua hàng.';
                header('Location: login.php');
            } else {
                header('Location: cart.php');
            }
            exit;
        }
    }

    // 2. TĂNG SỐ LƯỢNG
    elseif ($action === 'increase' && isset($_SESSION['cart'][$id])) {
        $available = isset($BOOKS[$id]) ? book_stock($BOOKS[$id]) : 0;
        if ((int)$_SESSION['cart'][$id]['quantity'] >= $available) {
            $message = 'Không thể tăng số lượng: chỉ còn ' . $available . ' cuốn.';
        } else {
            $_SESSION['cart'][$id]['quantity'] =
                min(99, $available, (int)$_SESSION['cart'][$id]['quantity'] + 1);
        }
    }

    // 3. GIẢM SỐ LƯỢNG
    elseif ($action === 'decrease' && isset($_SESSION['cart'][$id])) {
        $_SESSION['cart'][$id]['quantity']--;

        if ($_SESSION['cart'][$id]['quantity'] < 1) {
            unset($_SESSION['cart'][$id]);
        }
    }

    // 4. XÓA MỘT SẢN PHẨM
    elseif ($action === 'remove' && isset($_SESSION['cart'][$id])) {
        unset($_SESSION['cart'][$id]);
        $message = 'Đã xóa sản phẩm khỏi giỏ hàng.';
    }

    // 5. XÓA TOÀN BỘ GIỎ HÀNG
    elseif ($action === 'clear') {
        $_SESSION['cart'] = [];
        $message = 'Đã xóa toàn bộ giỏ hàng.';
    }

    // 6. THANH TOÁN - YÊU CẦU TÀI KHOẢN, LƯU ĐƠN THEO USER
    elseif ($action === 'checkout') {
        if (!csrf_is_valid($_POST['csrf_token'] ?? null)) {
            $message = 'Phiên thanh toán không hợp lệ. Vui lòng tải lại trang.';
        } elseif (empty($_SESSION['cart'])) {
            $message = 'Giỏ hàng đang trống!';
        } elseif (empty($_SESSION['user']['id'])) {
            // Chưa đăng nhập: không tạo đơn, không xóa giỏ hàng.
            $_SESSION['after_login'] = 'cart.php';
            $_SESSION['cart_notice'] = 'Vui lòng đăng nhập để xác nhận mua hàng. Giỏ sách của bạn được giữ nguyên.';
            header('Location: login.php');
            exit;
        } elseif (cart_stock_issue() !== '') {
            // Không thể bỏ qua bằng POST: kiểm tra lại tồn kho ngay khi thanh toán.
            $message = cart_stock_issue();
        } else {
            // Dùng các mã thanh toán khớp với bảng orders trong setup_database.sql.
            $payment = (string)($_POST['payment_method'] ?? 'cod');
            if (!in_array($payment, ['cod', 'bank', 'ewallet'], true)) {
                $payment = 'cod';
            }

            $subtotal = cart_total();
            $total = $subtotal + $shippingFee;
            $orderCode = 'BN' . date('YmdHis') . strtoupper(bin2hex(random_bytes(3)));

            // Lưu đơn hàng vào MySQL để từng user xem được lịch sử của mình.
            // Nếu MySQL lỗi, không xóa giỏ và không báo đặt hàng thành công.
            try {
                require_once __DIR__ . '/db.php';
                $pdo->beginTransaction();

                $saveOrder = $pdo->prepare(
                    'INSERT INTO orders
                     (user_id, order_code, subtotal, shipping_fee, total_amount, payment_method, status)
                     VALUES (:user_id, :order_code, :subtotal, :shipping_fee, :total_amount, :payment_method, :status)'
                );
                $saveOrder->execute([
                    'user_id' => (int)$_SESSION['user']['id'],
                    'order_code' => $orderCode,
                    'subtotal' => $subtotal,
                    'shipping_fee' => $shippingFee,
                    'total_amount' => $total,
                    'payment_method' => $payment,
                    'status' => 'Đang xử lý'
                ]);
                $orderId = (int)$pdo->lastInsertId();

                $saveItem = $pdo->prepare(
                    'INSERT INTO order_items
                     (order_id, book_id, book_name, book_author, unit_price, quantity, line_total)
                     VALUES (:order_id, :book_id, :book_name, :book_author, :unit_price, :quantity, :line_total)'
                );
                foreach ($_SESSION['cart'] as $bookId => $item) {
                    // config.php đã đồng bộ giỏ theo danh mục sách hiện tại.
                    $quantity = (int)$item['quantity'];
                    $unitPrice = (int)$item['price'];
                    $saveItem->execute([
                        'order_id' => $orderId,
                        'book_id' => (string)$bookId,
                        'book_name' => (string)$item['name'],
                        'book_author' => (string)($item['author'] ?? ''),
                        'unit_price' => $unitPrice,
                        'quantity' => $quantity,
                        'line_total' => $unitPrice * $quantity
                    ]);
                }

                $pdo->commit();
                $_SESSION['cart'] = [];
                $_SESSION['cart_notice'] = 'Đặt hàng thành công! Mã đơn hàng: ' . $orderCode;
                header('Location: order_history.php');
                exit;
            } catch (Throwable $exception) {
                if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                error_log('BookNest checkout: ' . $exception->getMessage());
                $message = 'Chưa lưu được đơn hàng vào MySQL. Hãy kiểm tra kết nối và các bảng orders, order_items rồi thử lại.';
            }
        }
    }

    $_SESSION['cart_notice'] = $message;

    header('Location: cart.php');
    exit;
}

// LẤY THÔNG BÁO
$notice = $_SESSION['cart_notice'] ?? '';
unset($_SESSION['cart_notice']);

$pageTitle = 'Giỏ hàng - BookNest';

require 'header.php';
?>

<style>
.cart-panel {
    background: #fff;
    padding: 25px;
    border-radius: 12px;
    margin: 20px auto;
}

.cart-row {
    display: grid;
    grid-template-columns: 2fr 1fr 1fr auto;
    gap: 15px;
    align-items: center;
    padding: 16px 0;
    border-bottom: 1px solid #e8eee9;
}

.cart-book {
    display: flex;
    align-items: center;
    gap: 14px;
}

.cart-book img {
    width: 65px;
    height: 85px;
    object-fit: contain;
}

.qty-actions {
    display: flex;
    align-items: center;
    gap: 8px;
}

.qty-actions button {
    background: #e6f1e9;
    color: #12634d;
    border: none;
    border-radius: 6px;
    padding: 8px 12px;
    cursor: pointer;
}

.remove-btn {
    background: #fff0ee;
    color: #a33;
    border: none;
    border-radius: 6px;
    padding: 9px 12px;
    cursor: pointer;
}

.cart-total {
    text-align: right;
    padding: 20px 0;
}

.payment-panel {
    background: #fff;
    border: 1px solid #e0e8e3;
    border-radius: 12px;
    padding: 22px;
    margin-top: 25px;
}

.payment-panel h2 {
    color: #12634d;
    margin-bottom: 18px;
}

.payment-options {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 12px;
}

.payment-option {
    display: flex;
    flex-direction: column;
    gap: 10px;
    border: 1px solid #dce4e0;
    border-radius: 9px;
    padding: 15px;
    cursor: pointer;
    transition: 0.2s;
}

.payment-option:hover {
    border-color: #12634d;
}

.payment-option:has(input:checked) {
    border: 2px solid #12634d;
    background: #edf7f0;
    box-shadow: 0 2px 8px #12634d20;
}

.payment-option input {
    accent-color: #12634d;
    width: 17px;
    height: 17px;
}

.payment-option strong {
    color: #26332d;
}

.payment-option small {
    color: #6b7770;
    line-height: 1.5;
}

.checkout-actions {
    display: flex;
    justify-content: flex-end;
    align-items: center;
    gap: 12px;
    margin-top: 25px;
    flex-wrap: wrap;
}

.buy-now-btn {
    background: #12634d;
    color: white;
    border: none;
    border-radius: 8px;
    padding: 13px 28px;
    font-size: 16px;
    font-weight: bold;
    cursor: pointer;
}

.buy-now-btn:hover {
    background: #0d4e3c;
}

.empty-state {
    text-align: center;
    padding: 55px 15px;
}

.notice {
    background: #eaf6ef;
    color: #17613f;
    padding: 13px;
    border-radius: 8px;
    margin: 15px 0;
}

@media (max-width: 700px) {
    .payment-options {
        grid-template-columns: 1fr;
    }

    .cart-row {
        grid-template-columns: 1fr 1fr;
    }
}
</style>

<h1 class="page-title">🛒 Giỏ hàng của bạn</h1>

<?php if ($notice): ?>
    <div class="notice">
        <?= e($notice) ?>
    </div>
<?php endif; ?>

<section class="cart-panel">

<?php if (empty($_SESSION['cart'])): ?>

    <div class="empty-state">
        <div style="font-size:50px;">🛒</div>

        <h2>Giỏ hàng đang trống</h2>

        <p>Hãy chọn những cuốn sách bạn yêu thích.</p>

        <a class="btn" href="listing.php">
            Tiếp tục mua hàng
        </a>
    </div>

<?php else: ?>

    <!-- DANH SÁCH SẢN PHẨM -->

    <div class="cart-row"
         style="font-weight:bold;color:#173d32;">

        <span>Sản phẩm</span>
        <span>Số lượng</span>
        <span>Thành tiền</span>
        <span>Thao tác</span>

    </div>

    <?php foreach ($_SESSION['cart'] as $id => $item): ?>
        <?php $item = $BOOKS[$id] + ['quantity' => (int)$item['quantity']]; ?>

        <div class="cart-row">

            <div class="cart-book">

                <img
                    src="<?= e($item['image']) ?>"
                    alt="<?= e($item['name']) ?>"
                >

                <div>
                    <strong><?= e($item['name']) ?></strong>

                    <p><?= e($item['author']) ?></p>

                    <span><?= money($item['price']) ?></span>
                    <?php $availableForItem = book_stock($BOOKS[$id]); ?>
                    <?php if ($availableForItem === 0): ?>
                        <p style="color:#c0392b;font-weight:700">Đã hết hàng</p>
                    <?php elseif ((int)$item['quantity'] > $availableForItem): ?>
                        <p style="color:#c0392b">Chỉ còn <?= $availableForItem ?> cuốn</p>
                    <?php endif; ?>
                </div>

            </div>

            <!-- TĂNG GIẢM SỐ LƯỢNG -->

            <div class="qty-actions">
                <?php if ($availableForItem === 0): ?>
                    <strong style="color:#c0392b">Đã hết hàng</strong>
                <?php else: ?>
                <form method="post">
                    <input type="hidden"
                           name="action"
                           value="decrease">

                    <input type="hidden"
                           name="book_id"
                           value="<?= e($id) ?>">

                    <button type="submit">−</button>
                </form>

                <strong>
                    <?= (int)$item['quantity'] ?>
                </strong>

                <form method="post">
                    <input type="hidden"
                           name="action"
                           value="increase">

                    <input type="hidden"
                           name="book_id"
                           value="<?= e($id) ?>">

                    <button type="submit" <?= (int)$item['quantity'] >= book_stock($BOOKS[$id]) ? 'disabled title="Đã đạt tồn kho"' : '' ?>>+</button>
                </form>
                <?php endif; ?>
            </div>

            <!-- THÀNH TIỀN -->

            <strong>
                <?= money(
                    $item['price'] * $item['quantity']
                ) ?>
            </strong>

            <!-- XÓA SẢN PHẨM -->

            <form method="post"
                  onsubmit="return confirm('Bạn có chắc muốn xóa sách này?')">

                <input type="hidden"
                       name="action"
                       value="remove">

                <input type="hidden"
                       name="book_id"
                       value="<?= e($id) ?>">

                <button class="remove-btn" type="submit">
                    Xóa
                </button>

            </form>

        </div>

    <?php endforeach; ?>


    <!-- TỔNG TIỀN -->

    <div class="cart-total">

        <p>
            Tạm tính:
            <strong><?= money(cart_total()) ?></strong>
        </p>

        <p>
            Phí vận chuyển:
            <strong><?= money($shippingFee) ?></strong>
        </p>

        <h2>
            Tổng cộng:

            <span style="color:#c34d32;">
                <?= money(cart_total() + $shippingFee) ?>
            </span>
        </h2>

    </div>


    <!-- XÓA TOÀN BỘ GIỎ HÀNG -->

    <form method="post"
          style="text-align:right;">

        <input type="hidden"
               name="action"
               value="clear">

        <button class="remove-btn"
                type="submit"
                onclick="return confirm('Xóa toàn bộ giỏ hàng?')">

            Xóa giỏ hàng

        </button>

    </form>


    <!-- PHƯƠNG THỨC THANH TOÁN -->

    <?php $stockIssueForDisplay = cart_stock_issue(); ?>
    <?php if ($stockIssueForDisplay !== ''): ?>
        <div class="notice" style="background:#fff0ee;color:#a33"><?= e($stockIssueForDisplay) ?></div>
    <?php endif; ?>
    <?php if (empty($_SESSION['user']['id'])): ?>
        <p class="notice">Bạn có thể chọn sách khi chưa đăng nhập, nhưng cần <a href="login.php">đăng nhập</a> hoặc <a href="register.php">đăng ký</a> trước khi xác nhận mua hàng.</p>
    <?php endif; ?>

    <form method="post">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

        <section class="payment-panel">

            <h2>💳 Chọn phương thức thanh toán</h2>

            <div class="payment-options">

                <label class="payment-option">

                    <input
                        type="radio"
                        name="payment_method"
                        value="cod"
                        checked
                    >

                    <strong>💵 Thanh toán khi nhận hàng (COD)</strong>

                    <small>
                        Thanh toán trực tiếp khi nhận sách.
                    </small>

                </label>


                <label class="payment-option">

                    <input
                        type="radio"
                        name="payment_method"
                        value="bank"
                    >

                    <strong>🏦 Chuyển khoản ngân hàng</strong>

                    <small>
                        Chuyển khoản theo hướng dẫn của người bán.
                    </small>

                </label>


                <label class="payment-option">

                    <input
                        type="radio"
                        name="payment_method"
                        value="ewallet"
                    >

                    <strong>💳 Ví điện tử</strong>

                    <small>
                        Phương thức minh họa cho bài tập giao diện.
                    </small>

                </label>

            </div>

        </section>


        <!-- NÚT MUA NGAY -->

        <div class="checkout-actions">

            <a href="listing.php" class="btn">
                Tiếp tục mua hàng
            </a>

            <button
                type="submit"
                name="action"
                value="checkout"
                class="buy-now-btn"
                <?= $stockIssueForDisplay !== '' ? 'disabled style="opacity:.55;cursor:not-allowed" title="Giỏ có sách hết hàng hoặc vượt tồn kho"' : '' ?>
                onclick="return confirm('Bạn xác nhận đặt mua các sản phẩm trong giỏ hàng?')"
            >
                🛍 Mua ngay
            </button>

        </div>

    </form>

<?php endif; ?>

</section>

<?php require 'footer.php'; ?>
