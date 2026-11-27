<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/data.php';

$param = trim((string)(
    $_GET['id'] ?? $_GET['book'] ?? $_GET['slug'] ?? ''
));

$aliases = [
    'cay-cam-ngot-cua-toi' => 'cay-cam',
    'tuoi-tre-dang-gia-bao-nhieu' => 'tuoi-tre',
    'di-tim-le-song' => 'di-tim-le-song',
    'tam-ly-hoc-ve-tien' => 'tam-ly-hoc-tien'
];

$param = $aliases[$param] ?? $param;
$book = $BOOKS[$param] ?? null;

// Hỗ trợ đường dẫn cũ dùng ID số.
if (!$book && ctype_digit($param)) {
    $keys = array_keys($BOOKS);
    $key = $keys[(int)$param - 1] ?? '';
    $book = $BOOKS[$key] ?? null;
}

// Hỗ trợ đường dẫn dùng một phần slug.
if (!$book && $param !== '') {
    foreach ($BOOKS as $candidate) {
        if (stripos($candidate['id'], $param) !== false) {
            $book = $candidate;
            break;
        }
    }
}

// Dùng sách đầu tiên nếu không tìm thấy.
if (!$book) {
    $book = reset($BOOKS);
}

// Xử lý trường hợp danh sách sách rỗng.
if (!$book) {
    http_response_code(404);
    $pageTitle = 'Không tìm thấy sách - BookNest';

    require 'header.php';
    ?>
    <div class="detail-container">
        <h1>Không tìm thấy sách</h1>
        <p>Hiện chưa có thông tin sách để hiển thị.</p>
        <a href="listing.php">Quay lại danh sách sách</a>
    </div>
    <?php
    require 'footer.php';
    exit;
}

// Lấy tối đa 4 sách khác.
$related = [];

foreach ($BOOKS as $candidate) {
    if ($candidate['id'] !== $book['id'] && count($related) < 4) {
        $related[] = $candidate;
    }
}

// Thông tin được chuyển nguyên từ Detail(2).html.
$detailBookInfo = [
    'nha-gia-kim' => [
        'publisher' => 'NXB Hội Nhà Văn',
        'publish_year' => '1988',
        'pages' => '228 trang',
        'category_detail' => 'Văn học',
        'description' => 'Nhà giả kim kể về hành trình của Santiago, một chàng trai trẻ luôn mong muốn tìm kiếm kho báu và thực hiện ước mơ của mình.' . "\n\n" . 'Cuốn sách truyền tải thông điệp về việc theo đuổi ước mơ, lắng nghe bản thân và không ngừng khám phá những điều có ý nghĩa trong cuộc sống.',
    ],
    'dac-nhan-tam' => [
        'publisher' => 'NXB Tổng hợp TP Hồ Chí Minh',
        'publish_year' => '1936',
        'pages' => '320 trang',
        'category_detail' => 'Kỹ năng sống',
        'description' => 'Đắc nhân tâm tập trung vào nghệ thuật giao tiếp và cách xây dựng mối quan hệ tích cực với những người xung quanh.' . "\n\n" . 'Cuốn sách đưa ra nhiều nguyên tắc ứng xử trong cuộc sống, giúp người đọc hiểu hơn về cách giao tiếp, lắng nghe và tạo thiện cảm với người khác.',
    ],
    'cay-cam' => [
        'publisher' => 'NXB Hội Nhà Văn',
        'publish_year' => '1968',
        'pages' => '280 trang',
        'category_detail' => 'Văn học',
        'description' => 'Cây cam ngọt của tôi kể về tuổi thơ của cậu bé Zezé, một cậu bé giàu trí tưởng tượng và có đời sống nội tâm sâu sắc.' . "\n\n" . 'Qua câu chuyện của Zezé, tác phẩm thể hiện những cảm xúc về tình yêu thương, gia đình, sự mất mát và quá trình trưởng thành.',
    ],
    'nguoi-thay' => [
        'publisher' => 'NXB Quân đội Nhân dân',
        'publish_year' => '2020',
        'pages' => '500 trang',
        'category_detail' => 'Giáo dục',
        'description' => 'Người thầy là một tác phẩm xoay quanh những câu chuyện, trải nghiệm và những giá trị được truyền tải qua hình ảnh người thầy.' . "\n\n" . 'Cuốn sách mang đến nhiều góc nhìn về giáo dục, sự trưởng thành và những ảnh hưởng tích cực của người thầy đối với học trò.',
    ],
    'tuoi-tre' => [
        'publisher' => 'NXB Hội Nhà Văn',
        'publish_year' => '2016',
        'pages' => '285 trang',
        'category_detail' => 'Kỹ năng sống',
        'description' => 'Tuổi trẻ đáng giá bao nhiêu là cuốn sách hướng đến những người trẻ, chia sẻ nhiều suy nghĩ và kinh nghiệm về học tập, trải nghiệm, đọc sách và phát triển bản thân.' . "\n\n" . 'Cuốn sách khuyến khích người trẻ chủ động khám phá bản thân, trau dồi kiến thức và tận dụng những năm tháng tuổi trẻ để tạo ra những trải nghiệm có ý nghĩa.',
    ],
    'di-tim-le-song' => [
        'publisher' => 'NXB Tổng hợp TP Hồ Chí Minh',
        'publish_year' => '1946',
        'pages' => '288 trang',
        'category_detail' => 'Kỹ năng sống',
        'description' => 'Đi tìm lẽ sống là tác phẩm của Viktor E. Frankl, tập trung vào những suy ngẫm về ý nghĩa của cuộc sống và cách con người tìm thấy mục đích để tiếp tục tiến về phía trước.' . "\n\n" . 'Cuốn sách mang đến nhiều góc nhìn về nghị lực, hy vọng và cách con người đối diện với những hoàn cảnh khó khăn trong cuộc sống.',
    ],
    'dam-bi-ghet' => [
        'publisher' => 'NXB Lao Động',
        'publish_year' => '2013',
        'pages' => '336 trang',
        'category_detail' => 'Tâm lý - Kỹ năng sống',
        'description' => 'Dám bị ghét được xây dựng dưới hình thức cuộc đối thoại giữa một triết gia và một chàng trai trẻ. Nội dung xoay quanh những vấn đề về cách nhìn nhận bản thân và cuộc sống.' . "\n\n" . 'Cuốn sách đề cập đến việc sống theo lựa chọn của bản thân, giảm sự phụ thuộc vào đánh giá của người khác và hướng đến một cuộc sống chủ động hơn.',
    ],
    'tam-ly-hoc-tien' => [
        'publisher' => 'NXB Thế Giới',
        'publish_year' => '2020',
        'pages' => '282 trang',
        'category_detail' => 'Kinh tế - Tài chính',
        'description' => 'Tâm lý học về tiền tập trung vào cách con người suy nghĩ, hành xử và đưa ra quyết định liên quan đến tiền bạc.' . "\n\n" . 'Cuốn sách đưa ra nhiều câu chuyện và góc nhìn về tài chính, giúp người đọc hiểu rằng việc quản lý tiền không chỉ phụ thuộc vào kiến thức mà còn liên quan đến hành vi và tâm lý cá nhân.',
    ],
];

// Bổ sung thông tin ấn phẩm và mô tả từ file HTML.
if (isset($detailBookInfo[$book['id']])) {
    $book = array_replace($book, $detailBookInfo[$book['id']]);
}

$available = book_stock($book);

$publisher = trim((string)($book['publisher'] ?? ''));

$publishYear = trim((string)($book['publish_year'] ?? ''));

if ($publishYear === '') {
    $publishYear = trim((string)($book['year'] ?? ''));
}

$pages = trim((string)($book['pages'] ?? ''));

$pageTitle = $book['name'] . ' - BookNest';

require 'header.php';
?>

<style>
/* Khung mô tả và thông tin sách */
.detail-container .bn-book-sections {
    width: 100%;
    min-width: 0;
    margin: 32px 0;
}

.detail-container .bn-book-sections,
.detail-container .bn-book-sections * {
    box-sizing: border-box;
}

.detail-container .bn-book-sections .bn-content-card {
    margin-bottom: 28px;
    padding: 36px 40px;
    background: #fff;
    border: 1px solid #e3e9e5;
    border-radius: 18px;
    text-align: left;
}

.detail-container .bn-book-sections .bn-content-title {
    margin: 0 0 26px;
    color: #203f33;
    font-size: 26px;
    font-weight: 700;
    line-height: 1.4;
}

.detail-container .bn-book-sections .bn-description {
    margin: 0;
    color: #626b65;
    font-size: 16px;
    line-height: 1.9;
    overflow-wrap: anywhere;
}

.detail-container .bn-book-sections .bn-info-table {
    width: 100%;
    margin: 0;
    border-collapse: collapse;
    table-layout: fixed;
    font-size: 16px;
}

.detail-container .bn-book-sections .bn-info-table th,
.detail-container .bn-book-sections .bn-info-table td {
    padding: 18px 20px;
    border: 0;
    border-bottom: 1px solid #e3e8e4;
    text-align: left;
    vertical-align: top;
    line-height: 1.65;
    overflow-wrap: anywhere;
}

.detail-container .bn-book-sections .bn-info-table th {
    width: 30%;
    background: #f3f7f4;
    color: #30483b;
    font-weight: 700;
}

.detail-container .bn-book-sections .bn-info-table td {
    background: #fff;
    color: #535f57;
    font-weight: 400;
}

.detail-container .bn-stock-status {
    margin-top: 15px;
    color: #12654f;
    font-weight: 700;
}

.detail-container .bn-stock-status.is-out {
    color: #c0392b;
}

.detail-container #quantity {
    display: inline-block;
    min-width: 24px;
    text-align: center;
    font-weight: 700;
}

@media (max-width: 600px) {
    .detail-container .bn-book-sections .bn-content-card {
        padding: 24px 18px;
        margin-bottom: 20px;
        border-radius: 14px;
    }

    .detail-container .bn-book-sections .bn-content-title {
        margin-bottom: 20px;
        font-size: 22px;
    }

    .detail-container .bn-book-sections .bn-info-table th {
        width: 40%;
    }

    .detail-container .bn-book-sections .bn-info-table th,
    .detail-container .bn-book-sections .bn-info-table td {
        padding: 13px 12px;
        font-size: 14px;
    }

    .detail-container .bn-book-sections .bn-description {
        font-size: 15px;
    }
}
</style>

<div class="detail-container">

    <p class="breadcrumb">
        <a href="home.php">Trang chủ</a>
        /
        <a href="listing.php">Sách</a>
        /
        <?= e($book['name']) ?>
    </p>

    <!-- Ảnh và thông tin mua sách -->
    <div class="product-detail">

        <div class="product-image">
            <img
                src="<?= e($book['image']) ?>"
                alt="Sách <?= e($book['name']) ?>"
            >
        </div>

        <div class="product-info">

            <span class="category-name">
                <?= e($book['category']) ?>
            </span>

            <h1><?= e($book['name']) ?></h1>

            <p class="author-detail">
                Tác giả:
                <strong><?= e($book['author']) ?></strong>
            </p>

            <div class="price-detail">
                <?= money($book['price']) ?>
            </div>

            <?php if ($available <= 0): ?>

                <p class="bn-stock-status is-out">
                    Đã hết hàng
                </p>

            <?php else: ?>

                <p class="bn-stock-status">
                    Còn hàng
                </p>

                <form
                    action="cart.php"
                    method="post"
                    id="detailCartForm"
                >
                    <input
                        type="hidden"
                        name="action"
                        value="add"
                    >

                    <input
                        type="hidden"
                        name="book_id"
                        value="<?= e($book['id']) ?>"
                    >

                    <input
                        type="hidden"
                        id="formQuantity"
                        name="quantity"
                        value="1"
                    >

                    <div class="quantity">
                        <span>Số lượng:</span>

                        <button
                            type="button"
                            id="qtyMinus"
                            aria-label="Giảm số lượng"
                        >−</button>

                        <span
                            id="quantity"
                            aria-live="polite"
                        >1</span>

                        <button
                            type="button"
                            id="qtyPlus"
                            aria-label="Tăng số lượng"
                        >+</button>
                    </div>

                    <div class="product-buttons">
                        <button
                            type="submit"
                            class="cart-button"
                        >
                            Thêm vào giỏ hàng
                        </button>

                        <button
                            type="submit"
                            name="buy_now"
                            value="1"
                            class="buy-button"
                        >
                            Mua ngay
                        </button>
                    </div>
                </form>

            <?php endif; ?>

        </div>
    </div>

    <!-- Mô tả và bảng thông tin -->
    <div class="bn-book-sections">

        <section class="bn-content-card">
            <h2 class="bn-content-title">
                Mô tả sản phẩm
            </h2>

            <p class="bn-description">
                <?= nl2br(e($book['description'])) ?>
            </p>
        </section>

        <section class="bn-content-card">
            <h2 class="bn-content-title">
                Thông tin chi tiết
            </h2>

            <table
                class="bn-info-table"
                aria-label="Thông tin chi tiết sách"
            >
                <tbody>
                    <tr>
                        <th scope="row">Tên sách</th>
                        <td><?= e($book['name']) ?></td>
                    </tr>

                    <tr>
                        <th scope="row">Tác giả</th>
                        <td><?= e($book['author']) ?></td>
                    </tr>

                    <tr>
                        <th scope="row">Thể loại</th>
                        <td><?= e($book['category_detail'] ?? $book['category']) ?></td>
                    </tr>

                    <tr>
                        <th scope="row">Nhà xuất bản</th>
                        <td>
                            <?= e(
                                $publisher !== ''
                                    ? $publisher
                                    : 'Đang cập nhật'
                            ) ?>
                        </td>
                    </tr>

                    <tr>
                        <th scope="row">Năm xuất bản</th>
                        <td>
                            <?= e(
                                $publishYear !== ''
                                    ? $publishYear
                                    : 'Đang cập nhật'
                            ) ?>
                        </td>
                    </tr>

                    <tr>
                        <th scope="row">Số trang</th>
                        <td>
                            <?php if ($pages !== ''): ?>
                                <?= e($pages) ?><?= ctype_digit($pages) ? ' trang' : '' ?>
                            <?php else: ?>
                                Đang cập nhật
                            <?php endif; ?>
                        </td>
                    </tr>
                </tbody>
            </table>
        </section>

    </div>

    <!-- Sách liên quan -->
    <?php if ($related): ?>
        <div class="product-section">
            <h2>Sách liên quan</h2>

            <div class="book-grid">
                <?php foreach ($related as $b): ?>
                    <article class="book-card">

                        <a href="detail.php?id=<?= e($b['id']) ?>">
                            <img
                                src="<?= e($b['image']) ?>"
                                alt="<?= e($b['name']) ?>"
                                loading="lazy"
                            >
                        </a>

                        <h3>
                            <a href="detail.php?id=<?= e($b['id']) ?>">
                                <?= e($b['name']) ?>
                            </a>
                        </h3>

                        <p class="author">
                            <?= e($b['author']) ?>
                        </p>

                        <p class="price">
                            <?= money($b['price']) ?>
                        </p>

                        <a
                            class="btn"
                            href="detail.php?id=<?= e($b['id']) ?>"
                        >
                            Xem chi tiết
                        </a>

                    </article>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

</div>

<?php if ($available > 0): ?>
<script>
(() => {
    const display = document.getElementById('quantity');
    const input = document.getElementById('formQuantity');
    const plus = document.getElementById('qtyPlus');
    const minus = document.getElementById('qtyMinus');

    const maxQuantity = <?= (int)min(99, $available) ?>;
    let quantity = 1;

    const update = () => {
        display.textContent = quantity;
        input.value = quantity;

        minus.disabled = quantity <= 1;
        plus.disabled = quantity >= maxQuantity;
    };

    plus.addEventListener('click', () => {
        quantity = Math.min(maxQuantity, quantity + 1);
        update();
    });

    minus.addEventListener('click', () => {
        quantity = Math.max(1, quantity - 1);
        update();
    });

    update();
})();
</script>
<?php endif; ?>

<script>
document.addEventListener('DOMContentLoaded', () => {
    if (!('IntersectionObserver' in window)) {
        return;
    }

    const targets = document.querySelectorAll(
        '.detail-container .book-card'
    );

    targets.forEach((item, index) => {
        item.classList.add('reveal-on-scroll');
        item.style.transitionDelay = `${(index % 4) * 65}ms`;
    });

    const observer = new IntersectionObserver((entries, obs) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('is-visible');
                obs.unobserve(entry.target);
            }
        });
    }, {
        threshold: 0.12,
        rootMargin: '0px 0px -35px 0px'
    });

    targets.forEach(item => observer.observe(item));
});
</script>

<?php require 'footer.php'; ?>