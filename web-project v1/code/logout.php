<?php
require_once __DIR__ . '/includes/init.php';
if (!is_post()) redirect('index.php');
check_csrf();
$_SESSION = [];
session_regenerate_id(true);
flash('success', 'Vous êtes déconnecté.');
redirect('index.php');
