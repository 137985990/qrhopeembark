<?php
declare(strict_types=1);

require __DIR__ . '/../bootstrap.php';

qr_require_admin();
qr_redirect(qr_admin_react_path() . '#post-submit');
