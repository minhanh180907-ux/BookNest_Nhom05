<?php
require_once 'config.php';
$q = trim($_GET['q'] ?? '');
$results = [];
if ($q !== '') {
    foreach ($BOOKS as $book) {
        if (mb_stripos($book['name'], $q) !== false || mb_stripos($book['author'], $q) !== false || mb_stripos($book['category'], $q) !== false) $results[] = $book;
    }
}
$pageTitle = 'Tìm kiếm - BookNest';
require 'header.php';
?>
<h1 class="page-title">Tìm kiếm sách</h1>
<form class="filter-panel" method="get"><input type="search" name="q" value="<?= e($q) ?>" placeholder="Nhập tên sách, tác giả hoặc thể loại"><button class="btn">Tìm kiếm</button></form>
<?php if ($q !== ''): ?><p>Kết quả cho từ khóa <strong><?= e($q) ?></strong>: <?= count($results) ?> sản phẩm.</p><?php endif; ?>
<div class="book-grid">
<?php foreach ($results as $book): ?>
<article class="book-card"><a href="detail.php?id=<?= e($book['id']) ?>"><img src="<?= e($book['image']) ?>" alt="<?= e($book['name']) ?>"></a><h3><a href="detail.php?id=<?= e($book['id']) ?>"><?= e($book['name']) ?></a></h3><p class="author"><?= e($book['author']) ?></p><p class="price"><?= money($book['price']) ?></p><form method="post" action="cart.php"><input type="hidden" name="action" value="add"><input type="hidden" name="book_id" value="<?= e($book['id']) ?>"><button>Thêm vào giỏ</button></form></article>
<?php endforeach; ?>
</div>
<?php if ($q !== '' && !$results): ?><p>Không tìm thấy sách phù hợp.</p><?php endif; ?>
<?php require 'footer.php'; ?>
