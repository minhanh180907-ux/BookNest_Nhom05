
<?php
// Admin độc lập: chỉ nạp dữ liệu gốc để đọc.
// KHÔNG thay đổi file PHP/CSS của site Public.
require_once dirname(__DIR__) . '/config.php';

$ORIGINAL_BOOKS = $BOOKS;

$ADMIN_DATA = __DIR__ . '/storage/books.json';

if (is_file($ADMIN_DATA)) {
    $db = json_decode((string)file_get_contents($ADMIN_DATA), true);
    if (is_array($db)) {
        $BOOKS = $db;
    }
}

$CATEGORIES = array_values(array_unique(array_merge(
    $CATEGORIES,
    array_filter(array_column(array_values($BOOKS), 'category'))
)));

function admin_ok(): bool {
    return !empty($_SESSION['booknest_admin']);
}

function admin_require(): void {
    if (!admin_ok()) {
        header('Location: login.php');
        exit;
    }
}

function admin_notice(string $message): void {
    $_SESSION['admin_notice'] = $message;
}

function admin_redirect(string $where = 'books.php'): void {
    header('Location: ' . $where);
    exit;
}

function admin_save_books(array $books): bool {
    $file = __DIR__ . '/storage/books.json';

    $json = json_encode(
        $books,
        JSON_UNESCAPED_UNICODE |
        JSON_PRETTY_PRINT |
        JSON_UNESCAPED_SLASHES |
        JSON_INVALID_UTF8_SUBSTITUTE
    );

    return $json !== false &&
           file_put_contents($file, $json, LOCK_EX) !== false;
}


// HEADER + MENU SIDEBAR
function admin_header(string $title): void {

    $currentPage = basename($_SERVER['PHP_SELF'] ?? '');

    echo '<!doctype html>
    <html lang="vi">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>' . e($title) . ' | BookNest Admin</title>
        <link rel="stylesheet" href="admin.css">
    </head>
    <body>';

    // HEADER LOGO
    echo '
    <header class="admin-header">
        <div class="admin-header-inner">
            <div class="admin-brand">
                <strong>📚 BookNest <span>Admin</span></strong>
            </div>
        </div>
    </header>';

    // KHUNG SIDEBAR + CONTENT
    echo '
    <div class="admin-layout">

        <aside class="admin-sidebar">

            <div class="sidebar-title">
                MENU QUẢN TRỊ
            </div>

            <nav class="admin-nav" aria-label="Điều hướng quản trị">';

    // Các mục menu giữ nguyên đường dẫn
    $menuItems = [
        'index.php' => 'Tổng quan',
        'books.php' => 'Sách & tồn kho',
        'categories.php' => 'Danh mục',
        'customers.php' => 'Khách hàng',
        'orders.php' => 'Đơn hàng',
        '../home.php' => '↗ Website gốc'
    ];

    foreach ($menuItems as $href => $label) {

        $isActive = $currentPage === basename($href);

        $activeClass = $isActive
            ? ' class="active" aria-current="page"'
            : '';

        echo '<a href="' . e($href) . '"' . $activeClass . '>'
            . e($label) .
            '</a>';
    }

    if (admin_ok()) {
        echo '<a href="logout.php">Đăng xuất</a>';
    }

    echo '
            </nav>

        </aside>

        <main class="admin-content">

            <h1>' . e($title) . '</h1>';

    // THÔNG BÁO THAO TÁC
    if (!empty($_SESSION['admin_notice'])) {
        echo '<p class="notice">'
            . e($_SESSION['admin_notice']) .
            '</p>';

        unset($_SESSION['admin_notice']);
    }
}


// FOOTER
function admin_footer(): void {

    echo '
        </main>
    </div>

    <footer class="admin-footer">
        BookNest Admin • Chỉ có các file trong thư mục admin được bổ sung
    </footer>

    </body>
    </html>';
}
