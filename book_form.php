<?php
require_once '_common.php'; admin_require();
$id = trim((string)($_GET['id'] ?? $_POST['original_id'] ?? ''));
$editing = $id !== '' && isset($BOOKS[$id]);
$book = $editing ? $BOOKS[$id] : ['id'=>'','name'=>'','author'=>'','price'=>0,'old_price'=>null,'stock'=>0,
'category'=>'Văn học','image'=>'','description'=>''];
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $slug = strtolower(trim((string)($_POST['slug'] ?? '')));
    $name = trim((string)($_POST['name'] ?? ''));
    $author = trim((string)($_POST['author'] ?? ''));
    $category = trim((string)($_POST['category'] ?? ''));
    $price = filter_var($_POST['price'] ?? null, FILTER_VALIDATE_INT);
    $stock = filter_var($_POST['stock'] ?? null, FILTER_VALIDATE_INT);
    $oldPriceText = trim((string)($_POST['old_price'] ?? ''));
    $oldPrice = $oldPriceText === '' ? null : filter_var($oldPriceText, FILTER_VALIDATE_INT);
    $image = trim((string)($_POST['image'] ?? ''));
    $description = trim((string)($_POST['description'] ?? ''));
    if (!csrf_is_valid($_POST['csrf_token'] ?? null)) $error = 'Yêu cầu không hợp lệ.';
    elseif (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug)) $error = 'Mã sách chỉ dùng chữ thường không dấu, số và dấu gạch ngang.';
    elseif ($name === '' || $author === '' || $category === '') $error = 'Điền đầy đủ tên sách, tác giả và thể loại.';
    elseif ($price === false || $price < 0 || $stock === false || $stock < 0) $error = 'Giá và tồn kho phải là số nguyên không âm.';
    elseif ($oldPrice !== null && ($oldPrice === false || $oldPrice < 0)) $error = 'Giá cũ không hợp lệ.';
    elseif ($image !== '' && (str_contains($image, '..') || str_starts_with($image, '/') || preg_match('/^[a-z]+:/i', $image))) 
        $error = 'Đường dẫn ảnh phải là đường dẫn tương đối trong dự án.';
    elseif ((!$editing && isset($BOOKS[$slug])) || ($editing && $slug !== $id && isset($BOOKS[$slug]))) $error = 'Mã sách đã tồn tại.';
    else {
        $new = ['id'=>$slug,'name'=>$name,'author'=>$author,'price'=>$price,'category'=>$category,'image'=>$image,'description'=>$description,'stock'=>$stock];
        if ($oldPrice !== null && $oldPrice > $price) $new['old_price'] = $oldPrice;
        if ($editing && $slug !== $id) unset($BOOKS[$id]);
        $BOOKS[$slug] = $new;
        if (admin_save_books($BOOKS)) { admin_notice('Đã lưu sách trong Admin. Giá và tồn kho được áp dụng ở site khách hàng khi tải lại trang.'); admin_redirect(); }
        $error = 'Không ghi được file admin/storage/books.json. Kiểm tra quyền ghi thư mục admin/storage.';
    }
    $book = ['id'=>$slug,'name'=>$name,'author'=>$author,'price'=>$_POST['price'] ?? 0,'old_price'=>$oldPriceText,'stock'=>$_POST['stock'] ?? 0,'category'=>$category,'image'=>$image,'description'=>$description];
}
admin_header($editing ? 'Sửa thông tin sách' : 'Thêm sách mới');
if ($error) echo '<p class="error">'.e($error).'</p>';
?>
<div class="panel"><form method="post"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="original_id" value="<?= e($id) ?>"><div class="formgrid">
<label><span>Mã sách (slug)</span><input name="slug" value="<?= e($book['id']) ?>" required placeholder="vi-du-sach"></label>
<label><span>Tên sách</span><input name="name" value="<?= e($book['name']) ?>" required></label>
<label><span>Tác giả</span><input name="author" value="<?= e($book['author']) ?>" required></label>
<label><span>Thể loại</span><input name="category" list="categories" value="<?= e($book['category']) ?>" required><datalist id="categories"><?php foreach ($CATEGORIES as $c): ?><option value="<?= e($c) ?>"><?php endforeach; ?></datalist></label>
<label><span>Giá bán (VNĐ)</span><input name="price" type="number" min="0" step="1" value="<?= e($book['price']) ?>" required></label>
<label><span>Giá cũ (để trống = không khuyến mãi)</span><input name="old_price" type="number" min="0" step="1" value="<?= e($book['old_price'] ?? '') ?>"></label>
<label><span>Tồn kho</span><input name="stock" type="number" min="0" step="1" value="<?= e($book['stock']) ?>" required></label>
<label><span>Đường dẫn ảnh</span><input name="image" value="<?= e($book['image']) ?>" placeholder="images/ten-sach.jpg"></label>
<label class="full"><span>Mô tả</span><textarea name="description" rows="5"><?= e($book['description']) ?></textarea></label>
</div><p><button type="submit">💾 Lưu sách</button> <a class="btn secondary" href="books.php">Hủy</a></p></form></div>
<?php admin_footer(); ?>
