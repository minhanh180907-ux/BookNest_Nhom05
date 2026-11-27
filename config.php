
<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/data.php';

if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Dữ liệu gốc chưa có cột stock: 99 là giới hạn mặc định của giỏ hiện tại.
// Khi Admin đã lưu stock, số 0 nghĩa là hết hàng hoàn toàn.
function book_stock(array $book): int {
    return array_key_exists('stock', $book) ? max(0, (int)$book['stock']) : 99;
}

// Kiểm tra lại tại máy chủ trước khi tạo đơn hàng.
function cart_stock_issue(): string {
    global $BOOKS;
    foreach ($_SESSION['cart'] as $id => $item) {
        if (!isset($BOOKS[$id])) return 'Có sách không còn tồn tại. Vui lòng xóa khỏi giỏ hàng.';
        $stock = book_stock($BOOKS[$id]);
        $qty = (int)($item['quantity'] ?? 0);
        if ($stock === 0) return 'Sách "' . $BOOKS[$id]['name'] . '" đã hết hàng. Vui lòng xóa khỏi giỏ.';
        if ($qty > $stock) return 'Sách "' . $BOOKS[$id]['name'] . '" chỉ còn ' . $stock . ' cuốn. Vui lòng giảm số lượng.';
    }
    return '';
}

// Luôn đồng bộ thông tin và giá mới nhất từ data.php vào giỏ hàng.
function sync_cart_prices(): void {
    global $BOOKS;
    foreach ($_SESSION['cart'] as $id => &$item) {
        if (!isset($BOOKS[$id])) {
            unset($item);
            unset($_SESSION['cart'][$id]);
            continue;
        }
        $quantity = max(1, min(99, (int)($item['quantity'] ?? 1)));
        $item = $BOOKS[$id] + ['quantity' => $quantity];
        $item['quantity'] = $quantity;
    }
    unset($item);
}
sync_cart_prices();

// Tạo mã bảo mật cho biểu mẫu
function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

// Kiểm tra mã bảo mật
function csrf_is_valid($token): bool {
    return is_string($token)
        && !empty($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

// Chống lỗi hiển thị ký tự HTML
function e($value): string {
    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        'UTF-8'
    );
}

// Định dạng tiền
function money($value): string {
    return number_format((float)$value, 0, ',', '.') . 'đ';
}

// Đếm số lượng sản phẩm
function cart_count(): int {
    $n = 0;

    foreach ($_SESSION['cart'] as $item) {
        $n += (int)$item['quantity'];
    }

    return $n;
}

// Tính tổng tiền giỏ hàng
function cart_total(): int {
    $sum = 0;

    global $BOOKS;
    foreach ($_SESSION['cart'] as $id => $item) {
        $currentPrice = isset($BOOKS[$id]) ? (int)$BOOKS[$id]['price'] : (int)$item['price'];
        $sum += $currentPrice * (int)$item['quantity'];
    }

    return $sum;
}

// Thêm sản phẩm vào giỏ hàng
function add_to_cart(string $id, int $quantity = 1): bool {
    global $BOOKS;

    if (!isset($BOOKS[$id]) || $quantity < 1) {
        return false;
    }
    $available = book_stock($BOOKS[$id]);
    $inCart = (int)($_SESSION['cart'][$id]['quantity'] ?? 0);
    // Không thêm sách hết hàng hoặc vượt số lượng tồn; kiểm tra tại server.
    if ($available === 0 || $quantity > $available - $inCart || $quantity > 99 - $inCart) {
        return false;
    }

    if (!isset($_SESSION['cart'][$id])) {
        $_SESSION['cart'][$id] = $BOOKS[$id] + ['quantity' => 0];
    } else {
        // Lấy giá, tên và ảnh mới nhất trước khi cộng số lượng.
        $oldQuantity = (int)($_SESSION['cart'][$id]['quantity'] ?? 0);
        $_SESSION['cart'][$id] = $BOOKS[$id] + ['quantity' => $oldQuantity];
    }

    $_SESSION['cart'][$id]['quantity'] = min(99, (int)$_SESSION['cart'][$id]['quantity'] + $quantity);

    return true;
}
