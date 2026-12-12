<?php

declare(strict_types=1);

function upload_file(array $file, string $directory, array $allowedTypes = []): array
{
    $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($error !== UPLOAD_ERR_OK) {
        return ['success' => false, 'message' => upload_error_message($error)];
    }

    $temporaryPath = (string) ($file['tmp_name'] ?? '');
    $size = (int) ($file['size'] ?? 0);
    if ($temporaryPath === '' || !is_uploaded_file($temporaryPath)) {
        return ['success' => false, 'message' => 'Invalid uploaded file.'];
    }
    if ($size < 1 || $size > MAX_FILE_SIZE) {
        return ['success' => false, 'message' => 'File too large. Maximum size is 5 MB.'];
    }

    $directory = trim(str_replace('\\', '/', $directory), '/');
    if ($directory === '' || str_contains($directory, '..') || preg_match('/[^a-zA-Z0-9_\/-]/', $directory)) {
        return ['success' => false, 'message' => 'Invalid upload folder.'];
    }

    $mimeToExtension = [
        'application/pdf' => 'pdf',
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];
    $fileInfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = (string) $fileInfo->file($temporaryPath);
    if (!isset($mimeToExtension[$mime]) || ($allowedTypes !== [] && !in_array($mime, $allowedTypes, true))) {
        return ['success' => false, 'message' => 'Invalid file type.'];
    }

    $targetDirectory = UPLOAD_PATH . str_replace('/', DIRECTORY_SEPARATOR, $directory);
    if (!is_dir($targetDirectory) && !mkdir($targetDirectory, 0775, true) && !is_dir($targetDirectory)) {
        return ['success' => false, 'message' => 'Failed to create upload folder.'];
    }
    if (!is_writable($targetDirectory)) {
        return ['success' => false, 'message' => 'Upload folder is not writable.'];
    }

    $filename = 'bc_' . bin2hex(random_bytes(16)) . '.' . $mimeToExtension[$mime];
    $destination = $targetDirectory . DIRECTORY_SEPARATOR . $filename;
    if (!move_uploaded_file($temporaryPath, $destination)) {
        return ['success' => false, 'message' => 'Failed to save file.'];
    }

    return ['success' => true, 'filename' => $filename, 'path' => $destination, 'mime' => $mime];
}

function delete_uploaded_file(string $directory, string $filename): bool
{
    $safeDirectory = trim(str_replace('\\', '/', $directory), '/');
    $safeFilename = basename($filename);
    if ($safeDirectory === '' || $safeFilename === '' || str_contains($safeDirectory, '..')) {
        return false;
    }

    $path = UPLOAD_PATH . str_replace('/', DIRECTORY_SEPARATOR, $safeDirectory) . DIRECTORY_SEPARATOR . $safeFilename;

    return is_file($path) && unlink($path);
}

function upload_error_message(int $error): string
{
    return match ($error) {
        UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'File too large. Maximum size is 5 MB.',
        UPLOAD_ERR_PARTIAL => 'The file was only partially uploaded.',
        UPLOAD_ERR_NO_FILE => 'No file was uploaded.',
        default => 'Upload error. Please try again.',
    };
}
