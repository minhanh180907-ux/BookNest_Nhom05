<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/data.php';
$pageTitle = 'BookNest - Nhà sách online';
$featured = array_slice($BOOKS, 0, 4, true);
$bestsellers = array_slice($BOOKS, 4, 4, true);
require __DIR__ . '/header.php';
?>
<section class="hero">
<div><small>BOOKNEST ONLINE BOOKSTORE</small><h1>Sách hay<br>Thắp sáng tri thức</h1>
<p>Khám phá những cuốn sách phù hợp với hành trình của bạn.</p><a class="btn" href="listing.php">Mua sách ngay</a></div>
<div class="hero-art">📚 📖 📕</div>
</section>
<section class="section">
<h2>Danh mục sách</h2>
<div class="category-grid">
<?php foreach ($CATEGORIES as $cat): ?>
<a class="category-tile" href="listing.php?category=<?= urlencode($cat) ?>"><div style="font-size:30px">📚</div><strong><?= e($cat) ?></strong></a>
<?php endforeach; ?>
</div></section>
<section class="section" id="featured-books">
<div class="section-title"><h2>Sách nổi bật</h2><a href="listing.php">Xem tất cả →</a></div>
<div class="book-grid">
<?php foreach ($featured as $book): ?>
<article class="book-card">
<a href="detail.php?id=<?= e($book['id']) ?>"><img src="<?= e($book['image']) ?>" alt="<?= e($book['name']) ?>"></a>
<h3><a href="detail.php?id=<?= e($book['id']) ?>"><?= e($book['name']) ?></a></h3>
<p class="author"><?= e($book['author']) ?></p><p class="price"><?= money($book['price']) ?></p>
<?php if (book_stock($book) <= 0): ?>
<form><button type="button" class="bn-stock-disabled" disabled aria-disabled="true" style="background:#d1d5db!important;color:#666!important;cursor:not-allowed!important;opacity:1!important;">Đã hết hàng</button></form>
<?php else: ?>
<form method="post" action="cart.php"><input type="hidden" name="action" value="add"><input type="hidden" name="book_id" value="<?= e($book['id']) ?>"><button type="submit">Thêm vào giỏ</button></form>
<?php endif; ?>
</article>
<?php endforeach; ?>
</div></section>
<section class="promo-band"><h2>Khám phá thế giới tri thức cùng BookNest</h2><p>Nhiều thể loại sách phù hợp với học tập, công việc và giải trí.</p><a class="btn" href="listing.php">Khám phá sách</a></section>
<section class="section">
<div class="section-title"><h2>Sách bán chạy</h2><a href="listing.php">Xem tất cả →</a></div>
<div class="book-grid">
<?php foreach ($bestsellers as $book): ?>
<article class="book-card">
<a href="detail.php?id=<?= e($book['id']) ?>"><img src="<?= e($book['image']) ?>" alt="<?= e($book['name']) ?>"></a>
<h3><a href="detail.php?id=<?= e($book['id']) ?>"><?= e($book['name']) ?></a></h3>
<p class="author"><?= e($book['author']) ?></p><p class="price"><?= money($book['price']) ?></p>
<?php if (book_stock($book) <= 0): ?>
<form><button type="button" class="bn-stock-disabled" disabled aria-disabled="true" style="background:#d1d5db!important;color:#666!important;cursor:not-allowed!important;opacity:1!important;">Đã hết hàng</button></form>
<?php else: ?>
<form method="post" action="cart.php"><input type="hidden" name="action" value="add"><input type="hidden" name="book_id" value="<?= e($book['id']) ?>"><button type="submit">Thêm vào giỏ</button></form>
<?php endif; ?>
</article>
<?php endforeach; ?>
</div></section>
<section class="promo-band"><h2>Về BookNest</h2><p>BookNest là website nhà sách online, cung cấp đa dạng sách văn học, kinh tế, kỹ năng, tâm lý và giáo dục. Chúng tôi hướng đến trải nghiệm tìm kiếm và mua sách thuận tiện.</p></section>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const targets = document.querySelectorAll(
        '.section, .promo-band, .category-tile, .book-card, .product-section'
    );
    if (!('IntersectionObserver' in window)) return;

    targets.forEach((item, index) => {
        item.classList.add('reveal-on-scroll');
        if (item.classList.contains('book-card') || item.classList.contains('category-tile')) {
            item.style.transitionDelay = `${(index % 4) * 65}ms`;
        }
    });

    const observer = new IntersectionObserver((entries, obs) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('is-visible');
                obs.unobserve(entry.target);
            }
        });
    }, { threshold: 0.12, rootMargin: '0px 0px -35px 0px' });

    targets.forEach(item => observer.observe(item));
});
</script>

<?php require __DIR__ . '/footer.php'; ?>
