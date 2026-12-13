<?php
require_once __DIR__ . '/../config/helpers.php';

session_start();
$_SESSION = [];
session_destroy();

jsonResponse(['success' => true, 'message' => 'Berhasil logout.']);