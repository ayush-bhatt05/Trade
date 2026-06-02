<?php

namespace App\Services;

use RuntimeException;

class ChatAttachmentService
{
    private const MAX_BYTES = 10485760;

    private const ALLOWED = [
        'jpg' => ['type' => 'image', 'mimes' => ['image/jpeg', 'image/pjpeg']],
        'jpeg' => ['type' => 'image', 'mimes' => ['image/jpeg', 'image/pjpeg']],
        'png' => ['type' => 'image', 'mimes' => ['image/png']],
        'webp' => ['type' => 'image', 'mimes' => ['image/webp']],
        'gif' => ['type' => 'image', 'mimes' => ['image/gif']],
    ];

    public function store(array $file): ?array
    {
        if (empty($file['name']) && (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }

        $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($error !== UPLOAD_ERR_OK) {
            throw new RuntimeException($this->uploadErrorMessage($error));
        }

        $tmpName = (string) ($file['tmp_name'] ?? '');
        if ($tmpName === '' || !is_uploaded_file($tmpName)) {
            throw new RuntimeException('Invalid upload. Please choose the file again.');
        }

        $size = (int) ($file['size'] ?? 0);
        if ($size <= 0) {
            throw new RuntimeException('The selected file is empty.');
        }

        if ($size > self::MAX_BYTES) {
            throw new RuntimeException('Images must be 10 MB or smaller.');
        }

        $originalName = $this->safeOriginalName((string) ($file['name'] ?? 'attachment'));
        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        if (!isset(self::ALLOWED[$extension])) {
            throw new RuntimeException('Only JPG, PNG, WEBP, or GIF images can be uploaded.');
        }

        $mime = $this->detectMime($tmpName);
        if (!in_array($mime, self::ALLOWED[$extension]['mimes'], true)) {
            throw new RuntimeException('The selected file type does not match its extension.');
        }

        if (self::ALLOWED[$extension]['type'] === 'image' && @getimagesize($tmpName) === false) {
            throw new RuntimeException('The selected image could not be verified.');
        }

        $relativeDir = 'uploads/chat/' . date('Y/m');
        $absoluteDir = dirname(__DIR__, 2) . '/public/' . $relativeDir;
        if (!is_dir($absoluteDir) && !mkdir($absoluteDir, 0755, true) && !is_dir($absoluteDir)) {
            throw new RuntimeException('Unable to prepare the attachment storage directory.');
        }

        $this->writeUploadGuard(dirname(__DIR__, 2) . '/public/uploads/chat');

        $filename = date('YmdHis') . '_' . bin2hex(random_bytes(12)) . '.' . $extension;
        $destination = $absoluteDir . '/' . $filename;

        if (!move_uploaded_file($tmpName, $destination)) {
            throw new RuntimeException('The attachment could not be saved.');
        }

        @chmod($destination, 0644);

        return [
            'type' => self::ALLOWED[$extension]['type'],
            'url' => $relativeDir . '/' . $filename,
            'name' => $originalName,
            'mime' => $mime,
            'size' => $size,
        ];
    }

    private function safeOriginalName(string $name): string
    {
        $name = basename(str_replace('\\', '/', $name));
        $name = preg_replace('/[^A-Za-z0-9._() -]+/', '_', $name) ?: 'attachment';
        $name = trim($name, " .\t\n\r\0\x0B");

        return $name !== '' ? substr($name, 0, 180) : 'attachment';
    }

    private function detectMime(string $path): string
    {
        if (class_exists(\finfo::class)) {
            $finfo = new \finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($path);
            if (is_string($mime) && $mime !== '') {
                return $mime;
            }
        }

        return mime_content_type($path) ?: 'application/octet-stream';
    }

    private function uploadErrorMessage(int $error): string
    {
        return match ($error) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Images must be 10 MB or smaller.',
            UPLOAD_ERR_PARTIAL => 'The attachment upload was interrupted. Please try again.',
            UPLOAD_ERR_NO_TMP_DIR, UPLOAD_ERR_CANT_WRITE => 'The server could not store the attachment.',
            default => 'The attachment could not be uploaded.',
        };
    }

    private function writeUploadGuard(string $directory): void
    {
        if (!is_dir($directory)) {
            return;
        }

        $guardPath = $directory . '/.htaccess';
        if (is_file($guardPath)) {
            return;
        }

        @file_put_contents($guardPath, "Options -ExecCGI\n<FilesMatch \"\\.(php|phtml|php3|php4|php5|phar)$\">\n    Require all denied\n</FilesMatch>\n");
    }
}
