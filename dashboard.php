<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

qr_require_counselor();

?><!doctype html>
<html lang="zh-CN">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>我的数据看板</title>
  <link rel="stylesheet" href="/qr-redirect/admin/assets/admin.css">
  <?php echo qr_react_asset_tags(); ?>
</head>
<body<?php echo qr_auto_refresh_body_attrs(); ?>>
  <?php echo qr_react_mount_html('counselor-dashboard'); ?>
  <?php echo qr_admin_script_tag(); ?>
</body>
</html>
