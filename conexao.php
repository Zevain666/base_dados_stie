<?php
$pdo = new PDO(
    'mysql:host=127.0.0.1;port=3306;dbname=ctlisboa_stie;charset=utf8mb4',
    'root',
    'admin'
);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

define('BASE_URL', '/app/gestao_stie');
