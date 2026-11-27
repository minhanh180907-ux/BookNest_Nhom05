<?php $pageTitle = $pageTitle ?? 'BookNest - Nhà sách online'; ?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($pageTitle) ?></title>
<link rel="stylesheet" href="style.css">
<style>
body{margin:0;background:#f5f7f5;color:#26332d;font-family:Arial,sans-serif}
.site-wrap{max-width:1200px;width:92%;margin:auto}
.site-header{background:#fff;display:flex;align-items:center;justify-content:space-between;gap:20px;padding:16px max(4%,calc((100% - 1200px)/2));box-shadow:0 2px 10px #0000000d;flex-wrap:wrap}
.site-logo{font-size:25px;font-weight:800;color:#12634d;text-decoration:none}
.site-search{display:flex;flex:1;max-width:480px}
.site-search input{flex:1;padding:11px;border:1px solid #d8e1dc;border-radius:8px 0 0 8px}
.site-search button,.btn{background:#12634d;color:white;border:0;padding:11px 17px;border-radius:7px;cursor:pointer;text-decoration:none;display:inline-block}
.site-search button{border-radius:0 8px 8px 0}
.site-icons a{font-size:20px;text-decoration:none;margin-left:15px;color:#12634d}
.site-nav{background:#12634d;padding:12px 4%;display:flex;justify-content:center;gap:28px;flex-wrap:wrap}
.site-nav a{color:#fff;text-decoration:none;font-weight:600}
.site-nav a:hover{text-decoration:underline}
.site-footer{background:#173d32;color:#fff;margin-top:50px;padding:30px 5%;display:flex;justify-content:space-around;gap:25px;flex-wrap:wrap}
.site-footer p{margin:7px 0;color:#e1e9e4}
.hero{background:linear-gradient(110deg,#e3f0e8,#f8f5e9);border-radius:18px;padding:55px 7%;margin:30px auto;display:flex;justify-content:space-between;align-items:center;gap:25px}
.hero h1{font-size:42px;line-height:1.15;color:#173d32;margin:10px 0}
.hero p{color:#59665f;line-height:1.7}.hero-art{font-size:90px}
.section{margin:35px auto}.section-title{display:flex;justify-content:space-between;align-items:center;gap:15px}.section-title a{color:#12634d}
.category-grid,.book-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:18px}
.category-tile{display:block;background:white;border-radius:12px;padding:20px;text-align:center;text-decoration:none;color:#245340;box-shadow:0 2px 10px #00000008}
.book-card{position:relative;background:#fff;border:1px solid #e7ece8;border-radius:12px;padding:15px;display:flex;flex-direction:column;gap:8px}
.book-card img{width:100%;height:205px;object-fit:contain}
.book-card h3{font-size:16px;margin:5px 0}.book-card h3 a{color:#26332d;text-decoration:none}
.book-card .author{color:#77817b;font-size:13px;margin:0}.book-card .price{font-weight:700;color:#c34d32;margin:3px 0}
.book-card form{margin-top:auto}.book-card button{width:100%;background:#12634d;color:#fff;border:0;border-radius:7px;padding:10px;cursor:pointer}
.promo-band{background:#e6f1e9;border-radius:14px;padding:28px;margin:35px auto}
.page-title{color:#173d32;margin:28px 0 18px}
.filter-panel,.detail-panel,.cart-panel{background:#fff;border:1px solid #e3eae5;border-radius:12px;padding:20px;margin:20px auto}
.filter-panel{display:flex;gap:12px;flex-wrap:wrap;align-items:center}
.filter-panel select,.filter-panel input,.qty-input{padding:10px;border:1px solid #d5ded8;border-radius:7px}
.detail-layout{display:grid;grid-template-columns: minmax(220px, .8fr) 1.2fr;gap:35px}
.detail-layout img{width:100%;max-height:380px;object-fit:contain}
.cart-row{display:grid;grid-template-columns:2fr 1fr 1fr auto;gap:15px;align-items:center;padding:16px 0;border-bottom:1px solid #e8eee9}
.cart-book{display:flex;align-items:center;gap:14px}.cart-book img{width:65px;height:85px;object-fit:contain}
.qty-actions{display:flex;align-items:center;gap:8px}.qty-actions button,.remove-btn{border:0;border-radius:6px;padding:8px 11px;cursor:pointer}
.qty-actions button{background:#e6f1e9;color:#12634d}.remove-btn{background:#fff0ee;color:#a33}
.cart-total{text-align:right;padding-top:20px;font-size:18px}.empty-state{text-align:center;padding:55px 15px}
.notice{background:#eaf6ef;color:#17613f;padding:12px;border-radius:8px;margin:15px 0}
@media(max-width:760px){.category-grid,.book-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.hero h1{font-size:32px}.cart-row{grid-template-columns:1fr 1fr}.detail-layout{grid-template-columns:1fr}}
@media(max-width:480px){.category-grid,.book-grid{grid-template-columns:1fr}.site-search{order:3;flex-basis:100%}.hero-art{display:none}}
</style>
</head>
<body>
<header class="site-header">
<a class="site-logo" href="home.php">📚 BookNest</a>
<form class="site-search" action="search.php" method="get">
<input type="search" name="q" placeholder="Tìm kiếm sách, tác giả..." value="<?= e($_GET['q'] ?? '') ?>">
<button type="submit">Tìm</button>
</form>
<div class="site-icons"><a href="cart.php" title="Giỏ hàng">🛒 <small><?= cart_count() ?></small></a></div>
</header>


<nav class="site-nav">

    <a href="home.php">Trang chủ</a>

    <a href="listing.php">Sản phẩm theo loại</a>

    <a href="search.php">Tìm kiếm</a>

    <a href="cart.php">
        Giỏ hàng (<?= cart_count() ?>)
    </a>

    <?php if (!empty($_SESSION['user'])): ?>

        <span style="color:white">
            Xin chào, <?= e($_SESSION['user']['name']) ?>
        </span>

        <form action="logout.php" method="post"
              style="display:inline">

            <input type="hidden"
                   name="csrf_token"
                   value="<?= e(csrf_token()) ?>">

            <button type="submit"
                    style="background:none;border:0;
                    color:white;cursor:pointer;font-size:16px">

                Đăng xuất

            </button>
        </form>

    <?php else: ?>

        <a href="login.php">Đăng nhập</a>

        <a href="register.php">Đăng ký</a>

    <?php endif; ?>

</nav>


<main class="site-wrap">
