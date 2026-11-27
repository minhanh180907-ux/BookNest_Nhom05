<?php
require_once '_common.php'; admin_require();
$counts = [];
foreach ($BOOKS as $book) { $cat = $book['category']; $counts[$cat] = ($counts[$cat] ?? 0) + 1; }
admin_header('Danh mục sách');
?>
<div class="panel"><p>Danh mục được tổng hợp từ dữ liệu sách gốc và các sách đã cập nhật. Muốn đổi danh mục của một cuốn sách, chọn <strong>Sửa</strong> tại trang quản lý sách.</p><table><thead><tr><th>Danh mục</th><th>Số sách</th></tr></thead><tbody><?php foreach ($CATEGORIES as $cat): ?><tr><td><?= e($cat) ?></td><td><?= (int)($counts[$cat] ?? 0) ?></td></tr><?php endforeach; ?></tbody></table></div>
<?php admin_footer(); ?>
