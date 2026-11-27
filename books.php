<?php
require_once '_common.php'; admin_require();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_is_valid($_POST['csrf_token'] ?? null)) { admin_notice('Yêu cầu không hợp lệ.'); admin_redirect(); }
    $id = (string)($_POST['id'] ?? '');
    if (isset($BOOKS[$id])) {
        if (($_POST['action'] ?? '') === 'delete') { unset($BOOKS[$id]); admin_notice('Đã xóa sách.'); }
        if (($_POST['action'] ?? '') === 'restore') { admin_notice('Không có thao tác này.'); }
        if (!admin_save_books($BOOKS)) admin_notice('Không lưu được dữ liệu. Kiểm tra quyền ghi thư mục admin/storage.');
    }
    admin_redirect();
}
admin_header('Quản lý sách & tồn kho');
?>
<p><a class="btn" href="book_form.php">+ Thêm sách mới</a></p>
<div class="panel tablewrap"><table><thead><tr><th>Ảnh</th><th>Tên sách</th><th>Thể loại</th><th>Giá</th><th>Giá cũ</th><th>Tồn kho</th><th>Thao tác</th></tr></thead><tbody>
<?php foreach ($BOOKS as $book): ?>
<tr><td><img src="../<?= e($book['image']) ?>" alt=""></td><td><strong><?= e($book['name']) ?></strong><br><small><?= e($book['author']) ?></small></td><td><?= e($book['category']) ?></td><td><?= money($book['price']) ?></td><td><?= isset($book['old_price']) && $book['old_price'] ? money($book['old_price']) : '—' ?></td><td><?= (int)($book['stock'] ?? 0) ?></td><td><div class="actions"><a class="btn" href="book_form.php?id=<?= urlencode($book['id']) ?>">Sửa</a><a class="btn secondary" href="preview.php?id=<?= urlencode($book['id']) ?>">Xem trước</a><form class="inline" method="post" onsubmit="return confirm('Xóa cuốn sách này?')"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= e($book['id']) ?>"><button class="btn danger">Xóa</button></form></div></td></tr>
<?php endforeach; ?></tbody></table></div>
<?php admin_footer(); ?>
