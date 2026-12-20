<?php
require_once __DIR__ . '/config/app.php';
logout_user($pdo);
session_start();
set_flash('info', 'Anda telah keluar dari sistem.');
redirect('index.php');
