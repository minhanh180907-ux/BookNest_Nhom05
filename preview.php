<?php
require_once '_common.php'; admin_require();
$id = trim((string)($_GET['id'] ?? ''));
admin_header('Xem trước sách trong Admin');
if ($id !== '' && isset($BOOKS[$id])) {
    $b = $BOOKS[$id];
    $img = (string)($b['image'] ?? '');
    echo '<div class="panel" style="display:flex;gap:24px;flex-wrap:wrap;align-items:flex-start">';
    if ($img && !str_contains($img,'..') && !str_starts_with($img,'/')) 
        echo '<img style="width:180px;max-height:260px;object-fit:contain" src="../'.e($img).'" alt="">';
    echo '<div style="flex:1;min-width:220px"><h2>'.e($b['name']).'</h2><p>Tác giả: '.e($b['author']).'</p><p>Thể loại: '.e($b['category']).'
    </p>
    <h2 style="color:#12634d">'.money($b['price']).'</h2><p>Tồn kho: '.(int)($b['stock'] ?? 0).'</p><p>'.nl2br(e($b['description'])).'</p>
    <a class="btn" href="book_form.php?id='.urlencode($b['id']).'">Chỉnh sửa trong Admin</a></div></div>';
} else {
    echo '<div class="panel"><h2>Danh sách xem trước</h2><div class="tablewrap">
    <table><thead><tr><th>Ảnh</th><th>Sách</th><th>Giá trong Admin</th><th></th></tr></thead><tbody>';
    foreach($BOOKS as $b) echo '<tr><td><img src="../'.e($b['image']).'" alt=""></td><td>'.e($b['name']).'</td><td>'.money($b['price']).
    '</td><td><a class="btn" href="preview.php?id='.urlencode($b['id']).'">Xem</a></td></tr>';
    echo '</tbody></table></div></div>';
}
admin_footer();
