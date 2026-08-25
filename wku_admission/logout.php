<?php
require __DIR__ . '/config/db.php';
$_SESSION = [];
session_destroy();
redirect('index.php?msg=logout');
