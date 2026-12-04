<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;

/**
 * Hardened marketplace image upload handler.
 * Verifies MIME magic bytes with finfo_file, enforces size limits,
 * strips original filenames, and logs rejected suspicious uploads.
 */
final class UploadService
{
    /** @var array<string, string> */
    private const ALLOWED_MIMES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    public function __construct(
        private readonly string $publicRoot,
        private readonly ?ForensicsService $forensics = null
    ) {
    }

    /**
     * @param UploadedFile|array<string, mixed>|null $file
     * @return array{ok: bool, path?: string, message?: string}
     */
    public function uploadImage(UploadedFile|array|null $file, string $subDir, int $actorUserId, Request $request, int $maxBytes = 2097152): array
    {
        if ($file instanceof UploadedFile) {
            if (!$file->isValid()) {
                return ['ok' => false, 'message' => 'Upload failed with error code ' . $file->getError()];
            }
            $size = (int) $file->getSize();
            $tmpPath = $file->getRealPath() ?: $file->getPathname();
            $origName = basename($file->getClientOriginalName());
            $reportedMime = (string) $file->getClientMimeType();
        } else {
            if ($file === null || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                return ['ok' => false, 'message' => 'No image file provided.'];
            }
            if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
                return ['ok' => false, 'message' => 'Upload failed with error code ' . (int) $file['error']];
            }
            $size = (int) ($file['size'] ?? 0);
            $tmpPath = (string) ($file['tmp_name'] ?? '');
            $origName = basename((string) ($file['name'] ?? 'upload'));
            $reportedMime = (string) ($file['type'] ?? '');
        }

        if ($size <= 0 || $size > $maxBytes) {
            return ['ok' => false, 'message' => 'Image must be between 1 byte and 2 MB.'];
        }
        if ($tmpPath === '' || !is_file($tmpPath)) {
            return ['ok' => false, 'message' => 'Temporary upload file not found.'];
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $detectedMime = (string) $finfo->file($tmpPath);

        if (!isset(self::ALLOWED_MIMES[$detectedMime]) || preg_match('/\.(php|phtml|phar|exe|sh)\b/i', $origName) === 1) {
            $this->forensics?->recordEvent(
                'file_upload_rejected',
                'medium',
                sprintf('Rejected unsafe upload "%s" (detected MIME: %s)', $origName, $detectedMime),
                [
                    'user_id' => $actorUserId,
                    'ip' => $request->ip(),
                    'user_agent' => (string) $request->userAgent(),
                    'path' => '/' . ltrim($request->path(), '/'),
                    'method' => $request->method(),
                    'object_type' => 'upload',
                    'object_id' => $origName,
                    'payload' => "detected_mime={$detectedMime};reported_mime={$reportedMime}",
                ]
            );
            return ['ok' => false, 'message' => 'Invalid file type. Only JPEG, PNG, and WebP images are permitted.'];
        }

        $ext = self::ALLOWED_MIMES[$detectedMime];
        $safeSub = trim(preg_replace('/[^a-zA-Z0-9_-]/', '', $subDir) ?: 'products', '/');
        $targetDir = rtrim($this->publicRoot, '/\\') . '/assets/uploads/' . $safeSub;
        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0755, true);
        }

        $newFilename = bin2hex(random_bytes(16)) . '.' . $ext;
        $destPath = $targetDir . '/' . $newFilename;

        $moved = is_uploaded_file($tmpPath) ? move_uploaded_file($tmpPath, $destPath) : copy($tmpPath, $destPath);
        if (!$moved) {
            return ['ok' => false, 'message' => 'Unable to store uploaded image.'];
        }

        return ['ok' => true, 'path' => '/assets/uploads/' . $safeSub . '/' . $newFilename];
    }
}
