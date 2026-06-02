<?php
declare(strict_types=1);

require __DIR__ . '/_bootstrap.php';

function qr_api_upload_fail(string $message, int $statusCode = 400): void
{
    qr_api_json_response(['ok' => false, 'error' => $message], $statusCode);
}

function qr_api_uploaded_file(string $field): array
{
    if (!isset($_FILES[$field]) || !is_array($_FILES[$field])) {
        qr_api_upload_fail('请先选择要上传的文件。');
    }

    $upload = $_FILES[$field];
    if (($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        qr_api_upload_fail('文件上传失败，请重试。');
    }

    $tmpPath = (string)($upload['tmp_name'] ?? '');
    if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
        qr_api_upload_fail('上传文件无效，请重新选择。');
    }

    return $upload;
}

function qr_api_replace_qr_image(string $field, callable $pathForExtension): array
{
    $upload = qr_api_uploaded_file($field);
    $tmpPath = (string)($upload['tmp_name'] ?? '');
    $originalName = (string)($upload['name'] ?? '');
    $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png', 'webp'];

    if (!in_array($extension, $allowed, true)) {
        qr_api_upload_fail('仅支持上传 jpg、jpeg、png 或 webp 图片。');
    }

    $mime = mime_content_type($tmpPath);
    $allowedMime = ['image/jpeg', 'image/png', 'image/webp'];
    if ($mime === false || !in_array($mime, $allowedMime, true)) {
        qr_api_upload_fail('上传文件不是有效的图片。');
    }

    foreach ($allowed as $oldExt) {
        $oldPath = $pathForExtension($oldExt);
        if (is_string($oldPath) && is_file($oldPath)) {
            @unlink($oldPath);
        }
    }

    $targetPath = $pathForExtension($extension);
    if (!is_string($targetPath) || !move_uploaded_file($tmpPath, $targetPath)) {
        qr_api_upload_fail('文件保存失败，请检查服务器权限。', 500);
    }

    @chmod($targetPath, 0644);
    return ['path' => $targetPath, 'extension' => $extension];
}

$token = (string)($_POST['csrfToken'] ?? $_POST['csrf_token'] ?? '');
qr_api_require_csrf(['csrfToken' => $token]);

$assetType = (string)($_POST['assetType'] ?? $_POST['type'] ?? '');

try {
    if ($assetType === 'service_qr') {
        qr_api_replace_qr_image('file', static fn (string $ext): string => qr_service_qr_absolute_path($ext));
        qr_touch_refresh_version();
        qr_api_json_response([
            'ok' => true,
            'message' => '专属客服二维码已更新。',
            'assets' => [
                'serviceQrUrl' => qr_service_qr_public_url(),
                'groupQrUrl' => qr_group_qr_public_url(),
                'planPdfUrl' => qr_plan_pdf_public_url(),
            ],
        ]);
    }

    if ($assetType === 'group_qr') {
        qr_api_replace_qr_image('file', static fn (string $ext): string => qr_group_qr_absolute_path($ext));
        qr_touch_refresh_version();
        qr_api_json_response([
            'ok' => true,
            'message' => '微信群二维码已更新。',
            'assets' => [
                'serviceQrUrl' => qr_service_qr_public_url(),
                'groupQrUrl' => qr_group_qr_public_url(),
                'planPdfUrl' => qr_plan_pdf_public_url(),
            ],
        ]);
    }

    if ($assetType === 'plan_pdf') {
        $upload = qr_api_uploaded_file('file');
        $tmpPath = (string)($upload['tmp_name'] ?? '');
        $originalName = (string)($upload['name'] ?? '');
        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        $mime = mime_content_type($tmpPath);

        if ($extension !== 'pdf' || $mime !== 'application/pdf') {
            qr_api_upload_fail('仅支持上传 PDF 文件。');
        }

        $targetPath = qr_plan_pdf_absolute_path();
        if (!move_uploaded_file($tmpPath, $targetPath)) {
            qr_api_upload_fail('PDF 保存失败，请检查服务器权限。', 500);
        }

        @chmod($targetPath, 0644);
        qr_touch_refresh_version();
        qr_api_json_response([
            'ok' => true,
            'message' => 'PDF 已更新。',
            'assets' => [
                'serviceQrUrl' => qr_service_qr_public_url(),
                'groupQrUrl' => qr_group_qr_public_url(),
                'planPdfUrl' => qr_plan_pdf_public_url(),
            ],
        ]);
    }

    qr_api_upload_fail('未知的素材类型。');
} catch (Throwable $throwable) {
    qr_api_json_response(['ok' => false, 'error' => '素材上传失败，请稍后重试。'], 500);
}
