<?php
require_once 'config.php';
require_once 'data.php';
$pageTitle = 'Sản phẩm theo loại - BookNest';
$category = trim($_GET['category'] ?? '');
$price = $_GET['price'] ?? '';
$filtered = array_filter($BOOKS, function($book) use ($category, $price) {
    if ($category !== '' && $book['category'] !== $category) return false;
    if ($price === 'under100' && $book['price'] >= 100000) return false;
    if ($price === '100to200' && ($book['price'] < 100000 || $book['price'] > 200000)) return false;
    if ($price === 'over200' && $book['price'] <= 200000) return false;
    return true;
});
require 'header.php';
?>
<h1 class="page-title">📚 Sản phẩm theo loại</h1>
<form class="filter-panel" method="get" action="listing.php">
<label>Thể loại:
<select name="category"><option value="">Tất cả thể loại</option>
<?php foreach ($CATEGORIES as $cat): ?><option value="<?= e($cat) ?>" <?= $category===$cat?'selected':'' ?>><?= e($cat) ?></option><?php endforeach; ?>
</select></label>
<label>Khoảng giá:
<select name="price">
<option value="">Tất cả mức giá</option>
<option value="under100" <?= $price==='under100'?'selected':'' ?>>Dưới 100.000đ</option>
<option value="100to200" <?= $price==='100to200'?'selected':'' ?>>100.000đ - 200.000đ</option>
<option value="over200" <?= $price==='over200'?'selected':'' ?>>Trên 200.000đ</option>
</select></label>
<button class="btn" type="submit">Lọc sản phẩm</button><a href="listing.php">Xóa bộ lọc</a>
</form>
<p>Tìm thấy <strong><?= count($filtered) ?></strong> sản phẩm.</p>
<div class="book-grid">
<?php foreach ($filtered as $book): ?>
<article class="book-card">
<a href="detail.php?id=<?= e($book['id']) ?>"><img src="<?= e($book['image']) ?>" alt="<?= e($book['name']) ?>"></a>
<h3><a href="detail.php?id=<?= e($book['id']) ?>"><?= e($book['name']) ?></a></h3>
<p class="author"><?= e($book['author']) ?> · <?= e($book['category']) ?></p>
<p class="price"><?= money($book['price']) ?></p>
<form method="post" action="cart.php"><input type="hidden" name="action" value="add"><input type="hidden" name="book_id" value="<?= e($book['id']) ?>"><button type="submit">Thêm vào giỏ</button></form>
</article>
<?php endforeach; ?>
</div>
<?php if (!$filtered): ?><p>Không tìm thấy sản phẩm phù hợp.</p><?php endif; ?>
<?php require 'footer.php'; ?>