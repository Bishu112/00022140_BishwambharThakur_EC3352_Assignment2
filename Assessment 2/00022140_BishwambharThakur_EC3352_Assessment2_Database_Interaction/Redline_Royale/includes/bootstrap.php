<?php
error_reporting(E_ALL);
ini_set('display_errors', '0');
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
if (!headers_sent()) {
    header('Content-Type: text/html; charset=utf-8');
}
if (!defined('APP_ROOT')) {
    define('APP_ROOT', dirname(__DIR__));
}
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/report_export.php';
require_once __DIR__ . '/report_export_xml.php';

if ($pdo === null) {
    error_page(503, 'Database Unavailable', $_SESSION['db_error'] ?? 'Database connection failed.');
}
