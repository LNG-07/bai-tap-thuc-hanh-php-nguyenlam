<?php
session_start();

function e($v)
{
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

function clean_input($v)
{
    return trim((string)$v);
}

function text_length($v)
{
    return mb_strlen((string)$v, 'UTF-8');
}

// Kiem tra file anh upload: kich thuoc toi da, dinh dang + MIME thuc te
function validate_avatar_upload($file, $maxSize = 2097152)
{
    if (!is_array($file) || !isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['ok' => false, 'error' => 'Vui lòng chọn ảnh đại diện.'];
    }

    if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE) {
        return ['ok' => false, 'error' => 'Dung lượng ảnh vượt quá giới hạn cho phép (tối đa 2MB).'];
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => 'Tải ảnh lên thất bại, vui lòng thử lại.'];
    }

    if (!isset($file['tmp_name']) || !is_file($file['tmp_name'])) {
        return ['ok' => false, 'error' => 'Không tìm thấy file tạm khi tải lên.'];
    }

    // Kiem tra 1: Kich thuoc toi da
    if ($file['size'] <= 0 || $file['size'] > $maxSize) {
        return ['ok' => false, 'error' => 'Kích thước ảnh phải nhỏ hơn hoặc bằng 2MB.'];
    }

    // Kiem tra 2: Phan mo rong cho phep va MIME thuc te
    $allowedExts = ['jpg', 'jpeg', 'png', 'webp'];
    $ext = strtolower(pathinfo((string)($file['name'] ?? ''), PATHINFO_EXTENSION));
    if (!in_array($ext, $allowedExts, true)) {
        return ['ok' => false, 'error' => 'Chỉ chấp nhận ảnh định dạng JPG, PNG hoặc WEBP.'];
    }

    $allowedMimes = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    if (!isset($allowedMimes[$mime])) {
        return ['ok' => false, 'error' => 'Nội dung file không đúng định dạng ảnh hợp lệ.'];
    }

    if (@getimagesize($file['tmp_name']) === false) {
        return ['ok' => false, 'error' => 'File tải lên không phải là ảnh hợp lệ.'];
    }

    return [
        'ok' => true,
        'tmp_name' => $file['tmp_name'],
        'safe_ext' => $allowedMimes[$mime],
    ];
}

// Kiem tra 3: Doi ten file moi an toan truoc khi luu
function save_avatar($validatedFile, $targetDir)
{
    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0755, true);
    }

    $newName = 'avatar_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $validatedFile['safe_ext'];
    $destPath = rtrim($targetDir, '/\\') . DIRECTORY_SEPARATOR . $newName;

    if (!is_uploaded_file($validatedFile['tmp_name'])) {
        return ['ok' => false, 'error' => 'File tải lên không hợp lệ.'];
    }

    if (!move_uploaded_file($validatedFile['tmp_name'], $destPath)) {
        return ['ok' => false, 'error' => 'Không thể lưu file ảnh trên máy chủ.'];
    }

    return ['ok' => true, 'filename' => $newName];
}

$subjects = [
    'Hỗ trợ kỹ thuật',
    'Góp ý dịch vụ',
    'Hỏi đáp chung',
    'Liên hệ khác',
];

$errors = [];
$data = [
    'name' => '',
    'email' => '',
    'subject' => $subjects[0],
    'message' => '',
];

$flash = $_SESSION['contact_flash'] ?? null;
unset($_SESSION['contact_flash']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (empty($_POST) && empty($_FILES) && !empty($_SERVER['CONTENT_LENGTH'])) {
        $errors['form'] = 'Dữ liệu gửi lên vượt quá dung lượng cho phép của máy chủ.';
    } else {
        $data['name'] = clean_input($_POST['name'] ?? '');
        $data['email'] = strtolower(clean_input($_POST['email'] ?? ''));
        $data['subject'] = clean_input($_POST['subject'] ?? '');
        $data['message'] = clean_input($_POST['message'] ?? '');

        if ($data['name'] === '') {
            $errors['name'] = 'Vui lòng nhập họ tên.';
        } elseif (text_length($data['name']) < 2 || text_length($data['name']) > 100) {
            $errors['name'] = 'Họ tên phải từ 2 đến 100 ký tự.';
        }

        if ($data['email'] === '') {
            $errors['email'] = 'Vui lòng nhập email.';
        } elseif (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Email không đúng định dạng.';
        }

        if (!in_array($data['subject'], $subjects, true)) {
            $errors['subject'] = 'Chủ đề được chọn không hợp lệ.';
        }

        $msgLen = text_length($data['message']);
        if ($data['message'] === '') {
            $errors['message'] = 'Vui lòng nhập nội dung liên hệ.';
        } elseif ($msgLen < 10 || $msgLen > 500) {
            $errors['message'] = 'Nội dung phải từ 10 đến 500 ký tự.';
        }

        $uploadCheck = validate_avatar_upload($_FILES['avatar'] ?? null, 2 * 1024 * 1024);
        if (!$uploadCheck['ok']) {
            $errors['avatar'] = $uploadCheck['error'];
        }

        if (empty($errors)) {
            $saved = save_avatar($uploadCheck, __DIR__ . '/uploads/avatars');
            if (!$saved['ok']) {
                $errors['avatar'] = $saved['error'];
            } else {
                $_SESSION['contact_flash'] = [
                    'name' => $data['name'],
                    'email' => $data['email'],
                    'subject' => $data['subject'],
                    'message' => $data['message'],
                    'avatar' => $saved['filename'],
                ];
                header('Location: index.php');
                exit;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Liên hệ</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <main class="page">
        <section class="card">
            <h1 class="form-title">Liên hệ</h1>
            <p class="form-subtitle">Vui lòng nhập đầy đủ thông tin bên dưới.</p>

            <?php if ($flash): ?>
                <div class="alert alert-success">
                    <strong>Gửi liên hệ thành công!</strong>
                    <ul class="result-list">
                        <li><strong>Họ tên:</strong> <?= e($flash['name']) ?></li>
                        <li><strong>Email:</strong> <?= e($flash['email']) ?></li>
                        <li><strong>Chủ đề:</strong> <?= e($flash['subject']) ?></li>
                        <li><strong>Nội dung:</strong> <?= nl2br(e($flash['message'])) ?></li>
                        <li>
                            <strong>Ảnh đại diện đã lưu:</strong> <?= e($flash['avatar']) ?>
                            <img class="preview-img" src="uploads/avatars/<?= rawurlencode(basename($flash['avatar'])) ?>" alt="Ảnh đại diện">
                        </li>
                    </ul>
                </div>
            <?php endif; ?>

            <?php if (!empty($errors['form'])): ?>
                <div class="alert alert-error"><?= e($errors['form']) ?></div>
            <?php endif; ?>

            <form method="post" action="index.php" enctype="multipart/form-data" novalidate>
                <div class="form-group">
                    <label for="name">Họ tên <span class="required">*</span></label>
                    <input
                        type="text"
                        id="name"
                        name="name"
                        value="<?= e($data['name']) ?>"
                        placeholder="Nhập họ tên"
                        class="<?= isset($errors['name']) ? 'input-error' : '' ?>"
                    >
                    <?php if (isset($errors['name'])): ?>
                        <div class="error-text"><?= e($errors['name']) ?></div>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="email">Email <span class="required">*</span></label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        value="<?= e($data['email']) ?>"
                        placeholder="ten@example.com"
                        class="<?= isset($errors['email']) ? 'input-error' : '' ?>"
                    >
                    <?php if (isset($errors['email'])): ?>
                        <div class="error-text"><?= e($errors['email']) ?></div>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="subject">Chủ đề <span class="required">*</span></label>
                    <select
                        id="subject"
                        name="subject"
                        class="<?= isset($errors['subject']) ? 'input-error' : '' ?>"
                    >
                        <?php foreach ($subjects as $item): ?>
                            <option value="<?= e($item) ?>" <?= $data['subject'] === $item ? 'selected' : '' ?>>
                                <?= e($item) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($errors['subject'])): ?>
                        <div class="error-text"><?= e($errors['subject']) ?></div>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="message">Nội dung <span class="required">*</span></label>
                    <textarea
                        id="message"
                        name="message"
                        placeholder="Nhập nội dung liên hệ..."
                        class="<?= isset($errors['message']) ? 'input-error' : '' ?>"
                    ><?= e($data['message']) ?></textarea>
                    <?php if (isset($errors['message'])): ?>
                        <div class="error-text"><?= e($errors['message']) ?></div>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="avatar">Ảnh đại diện <span class="required">*</span></label>
                    <input
                        type="file"
                        id="avatar"
                        name="avatar"
                        accept=".jpg,.jpeg,.png,.webp"
                        class="<?= isset($errors['avatar']) ? 'input-error' : '' ?>"
                    >
                    <div class="hint-text">Chấp nhận định dạng JPG, PNG, WEBP. Kích thước tối đa 2MB.</div>
                    <?php if (isset($errors['avatar'])): ?>
                        <div class="error-text"><?= e($errors['avatar']) ?></div>
                    <?php elseif (!empty($errors)): ?>
                        <div class="hint-text">Vui lòng chọn lại ảnh đại diện trước khi gửi lại form.</div>
                    <?php endif; ?>
                </div>

                <button type="submit" class="btn-submit">Gửi liên hệ</button>
            </form>
        </section>
    </main>
</body>
</html>
