<?php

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

// Kiem tra file anh upload: loi upload, kich thuoc toi da, dinh dang + MIME thuc te
function validate_image_upload($file, $required = true, $maxSize = 2097152)
{
    if (!is_array($file) || !isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        if ($required) {
            return ['ok' => false, 'error' => 'Vui lòng chọn ảnh tải lên.'];
        }
        return ['ok' => true, 'empty' => true];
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

    if ($file['size'] <= 0 || $file['size'] > $maxSize) {
        return ['ok' => false, 'error' => 'Kích thước ảnh phải nhỏ hơn hoặc bằng 2MB.'];
    }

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
        'empty' => false,
        'tmp_name' => $file['tmp_name'],
        'safe_ext' => $allowedMimes[$mime],
        'size' => (int)$file['size'],
        'mime' => $mime,
    ];
}

// Doi ten file moi an toan truoc khi luu vao thu muc uploads
function save_uploaded_image($validatedFile, $targetDir, $prefix = 'img')
{
    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0755, true);
    }

    $newName = $prefix . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $validatedFile['safe_ext'];
    $destPath = rtrim($targetDir, '/\\') . DIRECTORY_SEPARATOR . $newName;

    if (!is_uploaded_file($validatedFile['tmp_name'])) {
        return ['ok' => false, 'error' => 'File tải lên không hợp lệ.'];
    }

    if (!move_uploaded_file($validatedFile['tmp_name'], $destPath)) {
        return ['ok' => false, 'error' => 'Không thể lưu file ảnh trên máy chủ.'];
    }

    return ['ok' => true, 'filename' => $newName];
}
