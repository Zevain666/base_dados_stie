<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
if (!isset($_SESSION['utilizador'])) {
    header('Location: ../index.php');
    exit();
}

require_once '../controllers/MaterialArmazemController.php';
MaterialArmazemController::exportarCSV();
