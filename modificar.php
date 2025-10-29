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
if (!isset($_GET['id'])) {
    echo "ID do AC não especificado.";
    exit();
}

$id = (int)$_GET['id']; // segurança: força para inteiro
MaterialArmazemController::modificar($id);
