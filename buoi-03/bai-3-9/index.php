<?php
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/books_data.php';

$pageTitle = 'Trang chủ - Hệ thống quản lý thư viện mini';
$currentPage = 'home';

require __DIR__ . '/includes/header.php';
?>

<section class="card">
    <h1 style="margin-top: 0;">Hệ thống quản lý thư viện mini (Nhóm 6)</h1>
    <p>Hệ thống minh họa các biểu mẫu thêm đầu sách và đăng ký mượn sách có kiểm tra dữ liệu phía server, giữ lại dữ liệu khi có lỗi và mã hóa đầu ra phòng chống XSS.</p>
    <div class="quick-links">
        <a class="btn btn-primary" href="them-sach.php">Thêm sách mới</a>
        <a class="btn btn-outline" href="muon-sach.php">Đăng ký mượn sách</a>
    </div>
</section>

<section class="card">
    <h2 style="margin-top: 0;">Danh mục sách mẫu hiện có</h2>
    <table class="data-table">
        <thead>
            <tr>
                <th>Mã ISBN</th>
                <th>Tên sách</th>
                <th>Tác giả</th>
                <th>Thể loại</th>
                <th>Năm XB</th>
                <th>Còn / Tổng</th>
                <th>Vị trí kệ</th>
                <th>Trạng thái</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($sampleBooks as $book): ?>
                <tr>
                    <td><?= e($book['isbn']) ?></td>
                    <td><?= e($book['title']) ?></td>
                    <td><?= e($book['author']) ?></td>
                    <td><?= e($book['category']) ?></td>
                    <td><?= e($book['publish_year']) ?></td>
                    <td><?= e($book['available_copies']) ?> / <?= e($book['total_copies']) ?></td>
                    <td><?= e($book['shelf_location']) ?></td>
                    <td>
                        <?php if ($book['available_copies'] > 0): ?>
                            <span class="status-available">Còn sách</span>
                        <?php else: ?>
                            <span class="status-out">Hết sách</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
