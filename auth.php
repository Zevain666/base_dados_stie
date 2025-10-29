<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['utilizador'])) {
    header('Location: ../../index.php');
    exit;
}

//Se quiseres forçar superadmin em certas páginas:
if (!isset($_SESSION['superadmin']) || $_SESSION['superadmin'] != 1) {
    header('Location: ../../index.php');
    exit;
}
