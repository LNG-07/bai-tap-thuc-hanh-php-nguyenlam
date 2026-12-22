<?php
session_start();
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/books_data.php';

$maxYear = (int)date('Y') + 1;
$existingIsbns = [];
foreach ($sampleBooks as $book) {
    $existingIsbns[] = strtoupper(str_replace(['-', ' '], '', $book['isbn']));
}

$errors = [];
$data = [
    'isbn' => '',
    'title' => '',
    'author' => '',
    'category' => $bookCategories[0],
    'publisher' => '',
    'publish_year' => '',
    'total_copies' => '',
    'shelf_location' => '',
    'description' => '',
];

$flash = $_SESSION['book_flash'] ?? null;
unset($_SESSION['book_flash']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (empty($_POST) && empty($_FILES) && !empty($_SERVER['CONTENT_LENGTH'])) {
        $errors['form'] = 'Dữ liệu gửi lên vượt quá dung lượng cho phép của máy chủ.';
    } else {
        $data['isbn'] = strtoupper(clean_input($_POST['isbn'] ?? ''));
        $data['title'] = clean_input($_POST['title'] ?? '');
        $data['author'] = clean_input($_POST['author'] ?? '');
        $data['category'] = clean_input($_POST['category'] ?? '');
        $data['publisher'] = clean_input($_POST['publisher'] ?? '');
        $data['publish_year'] = clean_input($_POST['publish_year'] ?? '');
        $data['total_copies'] = clean_input($_POST['total_copies'] ?? '');
        $data['shelf_location'] = clean_input($_POST['shelf_location'] ?? '');
        $data['description'] = clean_input($_POST['description'] ?? '');

        $cleanIsbn = str_replace(['-', ' '], '', $data['isbn']);
        if ($data['isbn'] === '') {
            $errors['isbn'] = 'Vui lòng nhập mã ISBN.';
        } elseif (!preg_match('/^[0-9X]{10,13}$/', $cleanIsbn) || text_length($data['isbn']) > 20) {
            $errors['isbn'] = 'Mã ISBN phải gồm 10 đến 13 chữ số (có thể kèm dấu gạch ngang, tối đa 20 ký tự).';
        } elseif (in_array($cleanIsbn, $existingIsbns, true)) {
            $errors['isbn'] = 'Mã ISBN đã tồn tại trong danh mục sách.';
        }

        if ($data['title'] === '') {
            $errors['title'] = 'Vui lòng nhập tên sách.';
        } elseif (text_length($data['title']) < 2 || text_length($data['title']) > 200) {
            $errors['title'] = 'Tên sách phải từ 2 đến 200 ký tự.';
        }

        if ($data['author'] === '') {
            $errors['author'] = 'Vui lòng nhập tên tác giả.';
        } elseif (text_length($data['author']) < 2 || text_length($data['author']) > 150) {
            $errors['author'] = 'Tên tác giả phải từ 2 đến 150 ký tự.';
        }

        if (!in_array($data['category'], $bookCategories, true)) {
            $errors['category'] = 'Thể loại không hợp lệ.';
        }

        if ($data['publisher'] !== '' && text_length($data['publisher']) > 150) {
            $errors['publisher'] = 'Nhà xuất bản tối đa 150 ký tự.';
        }

        if ($data['publish_year'] !== '') {
            if (!preg_match('/^\d+$/', $data['publish_year'])) {
                $errors['publish_year'] = 'Năm xuất bản phải là số nguyên.';
            } else {
                $year = (int)$data['publish_year'];
                if ($year < 1900 || $year > $maxYear) {
                    $errors['publish_year'] = 'Năm xuất bản phải nằm trong khoảng 1900 đến ' . $maxYear . '.';
                }
            }
        }

        if ($data['total_copies'] === '') {
            $errors['total_copies'] = 'Vui lòng nhập tổng số bản.';
        } elseif (!preg_match('/^\d+$/', $data['total_copies'])) {
            $errors['total_copies'] = 'Tổng số bản phải là số nguyên dương.';
        } else {
            $qty = (int)$data['total_copies'];
            if ($qty < 1 || $qty > 1000) {
                $errors['total_copies'] = 'Tổng số bản phải từ 1 đến 1000.';
            }
        }

        if ($data['shelf_location'] !== '' && text_length($data['shelf_location']) > 50) {
            $errors['shelf_location'] = 'Vị trí kệ tối đa 50 ký tự.';
        }

        if ($data['description'] !== '' && text_length($data['description']) > 10000) {
            $errors['description'] = 'Mô tả tối đa 10.000 ký tự.';
        }

        $uploadCheck = validate_image_upload($_FILES['cover'] ?? null, false, 2 * 1024 * 1024);
        if (!$uploadCheck['ok']) {
            $errors['cover'] = $uploadCheck['error'];
        }

        if (empty($errors)) {
            $coverFile = '';
            if (empty($uploadCheck['empty'])) {
                $saved = save_uploaded_image($uploadCheck, __DIR__ . '/uploads/covers', 'cover');
                if (!$saved['ok']) {
                    $errors['cover'] = $saved['error'];
                } else {
                    $coverFile = $saved['filename'];
                }
            }

            if (empty($errors)) {
                $_SESSION['book_flash'] = [
                    'isbn' => $data['isbn'],
                    'title' => $data['title'],
                    'author' => $data['author'],
                    'category' => $data['category'],
                    'publisher' => $data['publisher'],
                    'publish_year' => $data['publish_year'],
                    'total_copies' => $data['total_copies'],
                    'shelf_location' => $data['shelf_location'],
                    'description' => $data['description'],
                    'cover' => $coverFile,
                ];
                header('Location: them-sach.php');
                exit;
            }
        }
    }
}

$pageTitle = 'Thêm sách mới - Thư viện mini';
$currentPage = 'add_book';
require __DIR__ . '/includes/header.php';
?>

<section class="card form-card">
    <h1 class="form-title">Thêm sách mới</h1>
    <p class="form-subtitle">Nhập thông tin đầu sách cho hệ thống quản lý thư viện mini.</p>

    <?php if ($flash): ?>
        <div class="alert alert-success">
            <strong>Lưu thông tin sách thành công!</strong> (Dữ liệu chưa lưu vào CSDL)
            <ul class="result-list">
                <li><strong>Mã ISBN:</strong> <?= e($flash['isbn']) ?></li>
                <li><strong>Tên sách:</strong> <?= e($flash['title']) ?></li>
                <li><strong>Tác giả:</strong> <?= e($flash['author']) ?></li>
                <li><strong>Thể loại:</strong> <?= e($flash['category']) ?></li>
                <?php if ($flash['publisher'] !== ''): ?>
                    <li><strong>Nhà xuất bản:</strong> <?= e($flash['publisher']) ?></li>
                <?php endif; ?>
                <?php if ($flash['publish_year'] !== ''): ?>
                    <li><strong>Năm xuất bản:</strong> <?= e($flash['publish_year']) ?></li>
                <?php endif; ?>
                <li><strong>Tổng số bản:</strong> <?= e($flash['total_copies']) ?></li>
                <?php if ($flash['shelf_location'] !== ''): ?>
                    <li><strong>Vị trí kệ:</strong> <?= e($flash['shelf_location']) ?></li>
                <?php endif; ?>
                <?php if ($flash['description'] !== ''): ?>
                    <li><strong>Mô tả:</strong> <?= nl2br(e($flash['description'])) ?></li>
                <?php endif; ?>
                <?php if ($flash['cover'] !== ''): ?>
                    <li>
                        <strong>Ảnh bìa:</strong> <?= e($flash['cover']) ?>
                        <img class="preview-img" src="uploads/covers/<?= rawurlencode(basename($flash['cover'])) ?>" alt="Ảnh bìa sách">
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    <?php endif; ?>

    <?php if (!empty($errors['form'])): ?>
        <div class="alert alert-error"><?= e($errors['form']) ?></div>
    <?php endif; ?>

    <form method="post" action="them-sach.php" enctype="multipart/form-data" novalidate>
        <div class="form-group">
            <label for="isbn">Mã ISBN <span class="required">*</span></label>
            <input
                type="text"
                id="isbn"
                name="isbn"
                value="<?= e($data['isbn']) ?>"
                placeholder="Ví dụ: 978-604-009-999-1"
                class="<?= isset($errors['isbn']) ? 'input-error' : '' ?>"
            >
            <?php if (isset($errors['isbn'])): ?>
                <div class="error-text"><?= e($errors['isbn']) ?></div>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label for="title">Tên sách <span class="required">*</span></label>
            <input
                type="text"
                id="title"
                name="title"
                value="<?= e($data['title']) ?>"
                placeholder="Nhập tên sách"
                class="<?= isset($errors['title']) ? 'input-error' : '' ?>"
            >
            <?php if (isset($errors['title'])): ?>
                <div class="error-text"><?= e($errors['title']) ?></div>
            <?php endif; ?>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="author">Tác giả <span class="required">*</span></label>
                <input
                    type="text"
                    id="author"
                    name="author"
                    value="<?= e($data['author']) ?>"
                    placeholder="Nhập tên tác giả"
                    class="<?= isset($errors['author']) ? 'input-error' : '' ?>"
                >
                <?php if (isset($errors['author'])): ?>
                    <div class="error-text"><?= e($errors['author']) ?></div>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="category">Thể loại <span class="required">*</span></label>
                <select
                    id="category"
                    name="category"
                    class="<?= isset($errors['category']) ? 'input-error' : '' ?>"
                >
                    <?php foreach ($bookCategories as $cat): ?>
                        <option value="<?= e($cat) ?>" <?= $data['category'] === $cat ? 'selected' : '' ?>>
                            <?= e($cat) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($errors['category'])): ?>
                    <div class="error-text"><?= e($errors['category']) ?></div>
                <?php endif; ?>
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="publisher">Nhà xuất bản</label>
                <input
                    type="text"
                    id="publisher"
                    name="publisher"
                    value="<?= e($data['publisher']) ?>"
                    placeholder="Ví dụ: NXB Giáo dục"
                    class="<?= isset($errors['publisher']) ? 'input-error' : '' ?>"
                >
                <?php if (isset($errors['publisher'])): ?>
                    <div class="error-text"><?= e($errors['publisher']) ?></div>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="shelf_location">Vị trí kệ</label>
                <input
                    type="text"
                    id="shelf_location"
                    name="shelf_location"
                    value="<?= e($data['shelf_location']) ?>"
                    placeholder="Ví dụ: A1-02"
                    class="<?= isset($errors['shelf_location']) ? 'input-error' : '' ?>"
                >
                <?php if (isset($errors['shelf_location'])): ?>
                    <div class="error-text"><?= e($errors['shelf_location']) ?></div>
                <?php endif; ?>
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="publish_year">Năm xuất bản</label>
                <input
                    type="number"
                    id="publish_year"
                    name="publish_year"
                    value="<?= e($data['publish_year']) ?>"
                    placeholder="1900 - <?= $maxYear ?>"
                    class="<?= isset($errors['publish_year']) ? 'input-error' : '' ?>"
                >
                <?php if (isset($errors['publish_year'])): ?>
                    <div class="error-text"><?= e($errors['publish_year']) ?></div>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="total_copies">Tổng số bản <span class="required">*</span></label>
                <input
                    type="number"
                    id="total_copies"
                    name="total_copies"
                    value="<?= e($data['total_copies']) ?>"
                    placeholder="1 - 1000"
                    class="<?= isset($errors['total_copies']) ? 'input-error' : '' ?>"
                >
                <?php if (isset($errors['total_copies'])): ?>
                    <div class="error-text"><?= e($errors['total_copies']) ?></div>
                <?php endif; ?>
            </div>
        </div>

        <div class="form-group">
            <label for="cover">Ảnh bìa sách (không bắt buộc)</label>
            <input
                type="file"
                id="cover"
                name="cover"
                accept=".jpg,.jpeg,.png,.webp"
                class="<?= isset($errors['cover']) ? 'input-error' : '' ?>"
            >
            <div class="hint-text">Chấp nhận JPG, PNG, WEBP, tối đa 2MB.</div>
            <?php if (isset($errors['cover'])): ?>
                <div class="error-text"><?= e($errors['cover']) ?></div>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label for="description">Mô tả tóm tắt</label>
            <textarea
                id="description"
                name="description"
                placeholder="Nhập tóm tắt nội dung sách..."
                class="<?= isset($errors['description']) ? 'input-error' : '' ?>"
            ><?= e($data['description']) ?></textarea>
            <?php if (isset($errors['description'])): ?>
                <div class="error-text"><?= e($errors['description']) ?></div>
            <?php endif; ?>
        </div>

        <button type="submit" class="btn btn-primary btn-block">Lưu thông tin sách</button>
    </form>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
