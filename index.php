<?php
require_once '_common.php'; admin_require();
$total = count($BOOKS);
$categories = count(array_unique(array_column(array_values($BOOKS), 'category')));
$inventory = array_sum(array_map(static fn($b) => (int)($b['stock'] ?? 0), $BOOKS));
admin_header('Tổng quan quản trị');
?>
<div class="stats">
<div class="stat">Số đầu sách<b><?= $total ?></b></div>
<div class="stat">Số danh mục<b><?= $categories ?></b></div>
<div class="stat">Số sách tồn kho (trong Admin)<b><?= $inventory ?></b></div>
</div>
<div class="panel"><h2>Các chức năng quản trị</h2><p><a class="btn" href="books.php">Quản lý sách, giá, tồn kho</a> <a class="btn secondary" href="book_form.php">+ Thêm sách</a> <a class="btn secondary" href="preview.php">Xem trước giá trong Admin</a></p></div>
<?php admin_footer(); ?>
