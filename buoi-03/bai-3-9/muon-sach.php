<?php
session_start();
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/books_data.php';

$booksByIsbn = [];
foreach ($sampleBooks as $book) {
    $booksByIsbn[$book['isbn']] = $book;
}

$today = date('Y-m-d');
$defaultDue = date('Y-m-d', strtotime('+14 days'));

$errors = [];
$data = [
    'member_code' => '',
    'full_name' => '',
    'email' => '',
    'phone' => '',
    'book_isbn' => '',
    'loan_date' => $today,
    'due_date' => $defaultDue,
    'note' => '',
];

$flash = $_SESSION['borrow_flash'] ?? null;
unset($_SESSION['borrow_flash']);

function parse_ymd_date($str)
{
    $dt = DateTime::createFromFormat('!Y-m-d', $str);
    if (!$dt || $dt->format('Y-m-d') !== $str) {
        return null;
    }
    return $dt;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data['member_code'] = clean_input($_POST['member_code'] ?? '');
    $data['full_name'] = clean_input($_POST['full_name'] ?? '');
    $data['email'] = strtolower(clean_input($_POST['email'] ?? ''));
    $data['phone'] = clean_input($_POST['phone'] ?? '');
    $data['book_isbn'] = clean_input($_POST['book_isbn'] ?? '');
    $data['loan_date'] = clean_input($_POST['loan_date'] ?? '');
    $data['due_date'] = clean_input($_POST['due_date'] ?? '');
    $data['note'] = clean_input($_POST['note'] ?? '');

    if ($data['member_code'] === '') {
        $errors['member_code'] = 'Vui lòng nhập mã thẻ / MSSV.';
    } elseif (!preg_match('/^[A-Za-z0-9_-]{4,20}$/', $data['member_code'])) {
        $errors['member_code'] = 'Mã thẻ / MSSV gồm 4 đến 20 ký tự chữ, số, "_" hoặc "-".';
    }

    if ($data['full_name'] === '') {
        $errors['full_name'] = 'Vui lòng nhập họ tên độc giả.';
    } elseif (text_length($data['full_name']) < 2 || text_length($data['full_name']) > 120) {
        $errors['full_name'] = 'Họ tên phải từ 2 đến 120 ký tự.';
    }

    if ($data['email'] === '') {
        $errors['email'] = 'Vui lòng nhập email.';
    } elseif (strlen($data['email']) > 150 || !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Địa chỉ email không hợp lệ.';
    }

    $digits = preg_replace('/[\s.\-+()]/', '', $data['phone']);
    if ($data['phone'] === '') {
        $errors['phone'] = 'Vui lòng nhập số điện thoại.';
    } elseif (text_length($data['phone']) > 20) {
        $errors['phone'] = 'Số điện thoại không vượt quá 20 ký tự.';
    } elseif (!preg_match('/^[0-9]{9,15}$/', $digits)) {
        $errors['phone'] = 'Số điện thoại phải gồm 9 đến 15 chữ số.';
    }

    if ($data['book_isbn'] === '') {
        $errors['book_isbn'] = 'Vui lòng chọn đầu sách cần mượn.';
    } elseif (!isset($booksByIsbn[$data['book_isbn']])) {
        $errors['book_isbn'] = 'Đầu sách được chọn không tồn tại trong hệ thống.';
    } elseif ($booksByIsbn[$data['book_isbn']]['available_copies'] < 1) {
        $errors['book_isbn'] = 'Sách đã hết bản khả dụng trong kho.';
    }

    $loanDt = null;
    if ($data['loan_date'] === '') {
        $errors['loan_date'] = 'Vui lòng chọn ngày mượn.';
    } else {
        $loanDt = parse_ymd_date($data['loan_date']);
        $todayDt = parse_ymd_date($today);
        if (!$loanDt) {
            $errors['loan_date'] = 'Ngày mượn không hợp lệ (YYYY-MM-DD).';
        } elseif ($loanDt < $todayDt) {
            $errors['loan_date'] = 'Ngày mượn không được nhỏ hơn ngày hiện tại.';
        }
    }

    if ($data['due_date'] === '') {
        $errors['due_date'] = 'Vui lòng chọn ngày hẹn trả.';
    } else {
        $dueDt = parse_ymd_date($data['due_date']);
        if (!$dueDt) {
            $errors['due_date'] = 'Ngày hẹn trả không hợp lệ (YYYY-MM-DD).';
        } elseif ($loanDt) {
            $diffDays = (int)$loanDt->diff($dueDt)->format('%r%a');
            if ($diffDays < 0) {
                $errors['due_date'] = 'Ngày hẹn trả phải lớn hơn hoặc bằng ngày mượn.';
            } elseif ($diffDays > 60) {
                $errors['due_date'] = 'Thời hạn mượn tối đa là 60 ngày.';
            }
        }
    }

    if ($data['note'] !== '' && text_length($data['note']) > 255) {
        $errors['note'] = 'Ghi chú tối đa 255 ký tự.';
    }

    if (empty($errors)) {
        $selectedBook = $booksByIsbn[$data['book_isbn']];
        $_SESSION['borrow_flash'] = [
            'member_code' => $data['member_code'],
            'full_name' => $data['full_name'],
            'email' => $data['email'],
            'phone' => $data['phone'],
            'book_label' => $selectedBook['isbn'] . ' - ' . $selectedBook['title'],
            'loan_date' => $data['loan_date'],
            'due_date' => $data['due_date'],
            'note' => $data['note'],
        ];
        header('Location: muon-sach.php');
        exit;
    }
}

$pageTitle = 'Đăng ký mượn sách - Thư viện mini';
$currentPage = 'borrow';
require __DIR__ . '/includes/header.php';
?>

<section class="card form-card">
    <h1 class="form-title">Đăng ký mượn sách</h1>
    <p class="form-subtitle">Thời hạn mượn mặc định 14 ngày, tối đa 60 ngày (phí trễ hạn 5.000 đ/ngày).</p>

    <?php if ($flash): ?>
        <div class="alert alert-success">
            <strong>Đăng ký mượn sách thành công!</strong> (Dữ liệu chưa lưu vào CSDL)
            <ul class="result-list">
                <li><strong>Độc giả:</strong> <?= e($flash['full_name']) ?> (<?= e($flash['member_code']) ?>)</li>
                <li><strong>Email:</strong> <?= e($flash['email']) ?></li>
                <li><strong>Số điện thoại:</strong> <?= e($flash['phone']) ?></li>
                <li><strong>Đầu sách:</strong> <?= e($flash['book_label']) ?></li>
                <li><strong>Ngày mượn:</strong> <?= e($flash['loan_date']) ?></li>
                <li><strong>Ngày hẹn trả:</strong> <?= e($flash['due_date']) ?></li>
                <?php if ($flash['note'] !== ''): ?>
                    <li><strong>Ghi chú:</strong> <?= nl2br(e($flash['note'])) ?></li>
                <?php endif; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="post" action="muon-sach.php" novalidate>
        <div class="form-row">
            <div class="form-group">
                <label for="member_code">Mã thẻ / MSSV <span class="required">*</span></label>
                <input
                    type="text"
                    id="member_code"
                    name="member_code"
                    value="<?= e($data['member_code']) ?>"
                    placeholder="Ví dụ: 225002007"
                    class="<?= isset($errors['member_code']) ? 'input-error' : '' ?>"
                >
                <?php if (isset($errors['member_code'])): ?>
                    <div class="error-text"><?= e($errors['member_code']) ?></div>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="full_name">Họ tên độc giả <span class="required">*</span></label>
                <input
                    type="text"
                    id="full_name"
                    name="full_name"
                    value="<?= e($data['full_name']) ?>"
                    placeholder="Nhập họ tên"
                    class="<?= isset($errors['full_name']) ? 'input-error' : '' ?>"
                >
                <?php if (isset($errors['full_name'])): ?>
                    <div class="error-text"><?= e($errors['full_name']) ?></div>
                <?php endif; ?>
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="email">Email <span class="required">*</span></label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    value="<?= e($data['email']) ?>"
                    placeholder="225002007@student.edu.vn"
                    class="<?= isset($errors['email']) ? 'input-error' : '' ?>"
                >
                <?php if (isset($errors['email'])): ?>
                    <div class="error-text"><?= e($errors['email']) ?></div>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="phone">Số điện thoại <span class="required">*</span></label>
                <input
                    type="text"
                    id="phone"
                    name="phone"
                    value="<?= e($data['phone']) ?>"
                    placeholder="0912345678"
                    class="<?= isset($errors['phone']) ? 'input-error' : '' ?>"
                >
                <?php if (isset($errors['phone'])): ?>
                    <div class="error-text"><?= e($errors['phone']) ?></div>
                <?php endif; ?>
            </div>
        </div>

        <div class="form-group">
            <label for="book_isbn">Đầu sách cần mượn <span class="required">*</span></label>
            <select
                id="book_isbn"
                name="book_isbn"
                class="<?= isset($errors['book_isbn']) ? 'input-error' : '' ?>"
            >
                <option value="">-- Chọn đầu sách --</option>
                <?php foreach ($sampleBooks as $book): ?>
                    <option value="<?= e($book['isbn']) ?>" <?= $data['book_isbn'] === $book['isbn'] ? 'selected' : '' ?>>
                        <?= e($book['isbn'] . ' - ' . $book['title']) ?>
                        <?= $book['available_copies'] > 0 ? ' (Còn ' . $book['available_copies'] . '/' . $book['total_copies'] . ')' : ' (Hết sách)' ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?php if (isset($errors['book_isbn'])): ?>
                <div class="error-text"><?= e($errors['book_isbn']) ?></div>
            <?php endif; ?>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="loan_date">Ngày mượn <span class="required">*</span></label>
                <input
                    type="date"
                    id="loan_date"
                    name="loan_date"
                    value="<?= e($data['loan_date']) ?>"
                    class="<?= isset($errors['loan_date']) ? 'input-error' : '' ?>"
                >
                <?php if (isset($errors['loan_date'])): ?>
                    <div class="error-text"><?= e($errors['loan_date']) ?></div>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="due_date">Ngày hẹn trả <span class="required">*</span></label>
                <input
                    type="date"
                    id="due_date"
                    name="due_date"
                    value="<?= e($data['due_date']) ?>"
                    class="<?= isset($errors['due_date']) ? 'input-error' : '' ?>"
                >
                <?php if (isset($errors['due_date'])): ?>
                    <div class="error-text"><?= e($errors['due_date']) ?></div>
                <?php endif; ?>
            </div>
        </div>

        <div class="form-group">
            <label for="note">Ghi chú</label>
            <textarea
                id="note"
                name="note"
                placeholder="Ghi chú thêm nếu có (tối đa 255 ký tự)..."
                class="<?= isset($errors['note']) ? 'input-error' : '' ?>"
            ><?= e($data['note']) ?></textarea>
            <?php if (isset($errors['note'])): ?>
                <div class="error-text"><?= e($errors['note']) ?></div>
            <?php endif; ?>
        </div>

        <button type="submit" class="btn btn-primary btn-block">Gửi đăng ký mượn</button>
    </form>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
