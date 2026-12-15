<?php
$name = "Nguyễn Hữu Lâm";
$mssv = "225002007";
$class = "CNTT D2025 B";
$projects = [
    [
        "title" => "Hệ thống chống tấn công brute-force cho trang đăng nhập",
        "tech"  => "JavaScript, Node.js, HTML",
        "link"  => "https://github.com/LNG-07/brute-force-protection",
    ],
    [
        "title" => "Hệ thống quản lý thư viện mini (Nhóm 6)",
        "tech"  => "PHP 8.x, MySQL, MVC",
        "link"  => "https://github.com/LNG-07/studenthub",
    ],
];
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Giới thiệu - <?= $name ?></title>
  <style>
    *, *::before, *::after { box-sizing: border-box; }
    body {
      margin: 0;
      font-family: "Segoe UI", Arial, sans-serif;
      background: #f3f4f6;
      color: #1f2937;
      line-height: 1.6;
    }
    header {
      background: linear-gradient(135deg, #2563eb, #7c3aed);
      color: #fff;
      text-align: center;
      padding: 48px 16px;
    }
    header h1 { margin: 0 0 8px; font-size: 2rem; }
    header p { margin: 0; opacity: .9; }
    main { max-width: 800px; margin: -24px auto 40px; padding: 0 16px; }
    .card {
      background: #fff;
      border-radius: 12px;
      padding: 24px;
      margin-bottom: 20px;
      box-shadow: 0 2px 8px rgba(0,0,0,.08);
    }
    .card h2 {
      margin-top: 0;
      font-size: 1.2rem;
      color: #2563eb;
      border-bottom: 2px solid #e5e7eb;
      padding-bottom: 8px;
    }
    .info p { margin: 6px 0; }
    .project { padding: 10px 0; border-bottom: 1px solid #f3f4f6; }
    .project:last-child { border-bottom: none; }
    .project small { color: #6b7280; }
    a { color: #2563eb; text-decoration: none; }
    a:hover { text-decoration: underline; }
    .grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(120px, 1fr));
      gap: 12px;
    }
    .grid a {
      display: block;
      text-align: center;
      padding: 14px 8px;
      background: #eff6ff;
      border-radius: 8px;
      font-weight: 600;
    }
    .grid a:hover { background: #2563eb; color: #fff; text-decoration: none; }
    footer { text-align: center; color: #6b7280; padding-bottom: 24px; font-size: .9rem; }
  </style>
</head>
<body>
  <header>
    <h1><?= $name ?></h1>
    <p>Bài tập thực hành PHP</p>
  </header>

  <main>
    <section class="card info">
      <h2>Thông tin sinh viên</h2>
      <p><strong>Họ tên:</strong> <?= $name ?></p>
      <p><strong>MSSV:</strong> <?= $mssv ?></p>
      <p><strong>Lớp:</strong> <?= $class ?></p>
    </section>

    <section class="card">
      <h2>Các dự án đã làm</h2>
      <?php foreach ($projects as $p): ?>
        <div class="project">
          <strong><?= $p["title"] ?></strong><br>
          <small>Công nghệ: <?= $p["tech"] ?></small><br>
          <a href="<?= $p["link"] ?>" target="_blank">Xem trên GitHub</a>
        </div>
      <?php endforeach; ?>
    </section>

    <section class="card">
      <h2>Bài tập về nhà các buổi</h2>
      <div class="grid">
        <?php for ($i = 1; $i <= 9; $i++): ?>
          <a href="buoi-0<?= $i ?>/">Buổi <?= $i ?></a>
        <?php endfor; ?>
      </div>
    </section>
  </main>

  <footer>&copy; <?= date("Y") ?> <?= $name ?></footer>
</body>
</html>
