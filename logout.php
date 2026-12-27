<?php
require __DIR__ . '/inc/lib.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_ok()) sign_out();
go('index.php');
