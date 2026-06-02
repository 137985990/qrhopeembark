<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

if (qr_is_admin() || qr_is_counselor()) {
    qr_redirect_after_login();
}

?><!doctype html>
<html lang="zh-CN">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>恒点学术科研项目登录</title>
  <link rel="stylesheet" href="/qr-redirect/admin/assets/admin.css">
  <?php echo qr_react_asset_tags(); ?>
</head>
<body<?php echo qr_auto_refresh_body_attrs(); ?>>
  <?php echo qr_react_mount_html('login'); ?>
  <?php echo qr_admin_script_tag(); ?>
</body>
</html>
