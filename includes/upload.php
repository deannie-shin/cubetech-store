<?php
// Rules for product photo uploads.
const PHOTO_MAX_BYTES = 5 * 1024 * 1024;   // 5 MB
const PHOTO_TYPES = [                      // real file type => extension we save
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/webp' => 'webp',
];

// Returns [extension, ''] if the file is a valid photo, or [null, error message].
function check_photo(array $file): array
{
    if (in_array($file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
        return [null, 'The photo is too large. The limit is 5 MB.'];
    }
    if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
        return [null, 'The photo did not upload. Please choose it again.'];
    }
    if ($file['size'] > PHOTO_MAX_BYTES) {
        return [null, 'The photo is too large. The limit is 5 MB.'];
    }
    // Look inside the file. The name and the browser's claim cannot be trusted.
    $type = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!isset(PHOTO_TYPES[$type]) || !in_array($extension, ['jpg', 'jpeg', 'png', 'webp'], true)
        || !getimagesize($file['tmp_name'])) {
        return [null, 'Choose a JPG, PNG or WEBP photo.'];
    }
    return [PHOTO_TYPES[$type], ''];
}

// Moves the upload into uploads/products with a new random name. Returns the path, or null.
function save_photo(array $file, string $extension): ?string
{
    $folder = __DIR__ . '/../uploads/products';
    if (!is_dir($folder) && !mkdir($folder, 0755, true)) {
        return null;
    }
    $path = 'uploads/products/' . bin2hex(random_bytes(12)) . '.' . $extension;
    return move_uploaded_file($file['tmp_name'], __DIR__ . '/../' . $path) ? $path : null;
}

// Deletes an old photo. Only files inside uploads/products can ever be deleted.
function delete_photo(string $path): void
{
    if (preg_match('#^uploads/products/[a-f0-9]+\.(jpg|png|webp)$#', $path) && is_file(__DIR__ . '/../' . $path)) {
        unlink(__DIR__ . '/../' . $path);
    }
}
