<?php
session_start();
session_destroy();
header('Location: /app/gestao_stie/index.php');
?>