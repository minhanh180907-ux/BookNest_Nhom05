<?php
// Danh mục dữ liệu sách dùng chung cho trang chủ, danh mục, chi tiết và giỏ hàng.
$BOOKS = [
    'nha-gia-kim' => ['id'=>'nha-gia-kim','name'=>'Nhà giả kim','author'=>'Paulo Coelho','price'=>105000,'category'=>'Văn học','image'=>'images/nha-gia-kim.jpg','description'=>'Hành trình theo đuổi ước mơ và khám phá vận mệnh của cậu bé chăn cừu Santiago.'],
    'dac-nhan-tam' => ['id'=>'dac-nhan-tam','name'=>'Đắc nhân tâm','author'=>'Dale Carnegie','price'=>95000,'category'=>'Kỹ năng sống','image'=>'images/dac-nhan-tam.jpg','description'=>'Cuốn sách nổi tiếng về nghệ thuật giao tiếp, ứng xử và xây dựng các mối quan hệ.'],
    'cay-cam' => ['id'=>'cay-cam','name'=>'Cây cam ngọt của tôi','author'=>'José Mauro de Vasconcelos','price'=>118000,'category'=>'Văn học','image'=>'images/cay-cam-ngot-cua-toi.jpg','description'=>'Câu chuyện cảm động về tuổi thơ, tình yêu thương và sự trưởng thành.'],
    'nguoi-thay' => ['id'=>'nguoi-thay','name'=>'Người thầy','author'=>'Nguyễn Chí Vịnh','price'=>267000,'category'=>'Giáo dục','image'=>'images/nguoi-thay.jpg','description'=>'Tác phẩm về người thầy, tri thức và những bài học trong cuộc sống.'],
    'tuoi-tre' => ['id'=>'tuoi-tre','name'=>'Tuổi trẻ đáng giá bao nhiêu','author'=>'Rosie Nguyễn','price'=>89000,'category'=>'Kỹ năng sống','image'=>'images/Tuoi-tre-dang-gia-bao-nhieu.jpg','description'=>'Gợi ý cách học hỏi, trải nghiệm và sử dụng tuổi trẻ có ý nghĩa.'],
    'di-tim-le-song' => ['id'=>'di-tim-le-song','name'=>'Đi tìm lẽ sống','author'=>'Viktor E. Frankl','price'=>80000,'category'=>'Văn học','image'=>'images/Di-tim-le-song.jpg','description'=>'Tác phẩm suy ngẫm về ý nghĩa cuộc sống và nghị lực con người.'],
    'dam-bi-ghet' => ['id'=>'dam-bi-ghet','name'=>'Dám bị ghét','author'=>'Kishimi Ichiro & Koga Fumitake','price'=>85000,'category'=>'Tâm lý','image'=>'images/dam-bi-ghet.jpg','description'=>'Cuộc đối thoại về tâm lý học, tự do cá nhân và cách sống tự chủ.'],
    'tam-ly-hoc-tien' => ['id'=>'tam-ly-hoc-tien','name'=>'Tâm lý học về tiền','author'=>'Morgan Housel','price'=>142000,'category'=>'Kinh tế','image'=>'images/tam-ly-hoc-ve-tien.jpg','description'=>'Những góc nhìn về hành vi, quyết định và tâm lý liên quan đến tiền bạc.'],
];
$CATEGORIES = ['Văn học','Kinh tế','Kỹ năng sống','Tâm lý','Giáo dục'];


// Đọc cập nhật từ Admin (nếu có); dữ liệu gốc bên trên vẫn được giữ làm dự phòng.
// Không thay đổi giao diện Public và không ghi đè dữ liệu gốc khi khởi tạo.
$adminBooksPath = __DIR__ . '/admin/storage/books.json';
if (is_file($adminBooksPath) && is_readable($adminBooksPath)) {
    $handle = @fopen($adminBooksPath, 'rb');
    if ($handle) {
        $content = false;
        if (flock($handle, LOCK_SH)) {
            $content = stream_get_contents($handle);
            flock($handle, LOCK_UN);
        }
        fclose($handle);
        $adminBooks = is_string($content) ? json_decode($content, true) : null;
        if (is_array($adminBooks) && $adminBooks !== []) {
            $valid = true;
            foreach ($adminBooks as $slug => $item) {
                if (!is_string($slug) || !is_array($item) || !isset($item['id'], $item['name'], $item['price'])) {
                    $valid = false;
                    break;
                }
            }
            if ($valid) {
                $BOOKS = $adminBooks;
                $CATEGORIES = array_values(array_unique(array_merge(
                    $CATEGORIES,
                    array_filter(array_column(array_values($BOOKS), 'category'))
                )));
            }
        }
    }
}
// Thông tin bổ sung cho các sách BookNest.
$BOOK_DETAILS = [
    'nha-gia-kim' => [
        'publisher' => 'NXB Hội Nhà Văn',
        'publish_year' => ''
    ],
    'dac-nhan-tam' => [
        'publisher' => 'NXB Tổng hợp TP. Hồ Chí Minh',
        'publish_year' => ''
    ],
    'cay-cam' => [
        'publisher' => 'NXB Hội Nhà Văn',
        'publish_year' => ''
    ],
    'nguoi-thay' => [
        'publisher' => 'NXB Quân đội Nhân dân',
        'publish_year' => ''
    ],
    'tuoi-tre' => [
        'publisher' => 'NXB Hội Nhà Văn',
        'publish_year' => ''
    ],
    'di-tim-le-song' => [
        'publisher' => 'NXB Tổng hợp TP. Hồ Chí Minh',
        'publish_year' => ''
    ],
    'dam-bi-ghet' => [
        'publisher' => 'NXB Lao Động',
        'publish_year' => ''
    ],
    'tam-ly-hoc-tien' => [
        'publisher' => 'NXB Thế Giới',
        'publish_year' => ''
    ]
];

// Bổ sung trường còn thiếu sau khi đọc dữ liệu Admin.
// Ưu tiên thông tin đã được lưu trong books.json.
foreach ($BOOKS as $slug => &$item) {
    $extra = $BOOK_DETAILS[$item['id'] ?? $slug] ?? [];

    if (trim((string)($item['publisher'] ?? '')) === '') {
        $item['publisher'] = $extra['publisher'] ?? '';
    }

    if (trim((string)($item['publish_year'] ?? '')) === '') {
        $item['publish_year'] = $item['year']
            ?? $extra['publish_year']
            ?? '';
    }
}
unset($item);