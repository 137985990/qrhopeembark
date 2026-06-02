<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

$code = isset($_GET['c']) ? qr_counselor_code((string)$_GET['c']) : '';
if ($code === '' || !preg_match('/^[A-Z0-9]{1,16}$/', $code)) {
    http_response_code(400);
    echo '无效的顾问编号。';
    exit;
}

?><!doctype html>
<html lang="zh-CN">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>报名入口</title>
  <link rel="stylesheet" href="/qr-redirect/admin/assets/admin.css">
  <?php echo qr_react_asset_tags(); ?>
</head>
<body<?php echo qr_auto_refresh_body_attrs(); ?>>
  <?php echo qr_react_mount_html('intake'); ?>
  <?php echo qr_admin_script_tag(); ?>
</body>
</html>
