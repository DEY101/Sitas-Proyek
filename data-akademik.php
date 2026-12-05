<?php
require_once __DIR__ . '/includes/auth.php';
wajib_login();
redirect('pengaturan.php?tab=akademik');
