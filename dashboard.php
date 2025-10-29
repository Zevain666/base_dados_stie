<?php
session_start();
if (!isset($_SESSION['utilizador'])) {
    header('Location: index.php');
    exit();
}

$admins_autorizados = ['g2100522', 'g2040480'];
?>

<!DOCTYPE html>
<html lang="pt">

<head>
    <script>
        const temaSalvo = localStorage.getItem('tema') || 'claro';
        document.documentElement.setAttribute('data-tema', temaSalvo);
    </script>

    <meta charset="UTF-8">
    <link rel="icon" type="image/x-icon" href="../assets/img/favicon.ico">
    <title>Dashboard - Gestão STIE</title>
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@500&family=Roboto&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/temas.css">
    <link rel="stylesheet" href="../assets/css/estilo.css">
    <link rel="stylesheet" href="../assets/css/layout.css">
    <link rel="stylesheet" href="../assets/css/temas_lateral.css">
    <link rel="stylesheet" href="../assets/css/estilo_lateral.css">
    <link rel="stylesheet" href="../assets/css/temas_header.css">
    <link rel="stylesheet" href="../assets/css/estilo_header.css">
</head>

<body>
    <?php include '../includes/header.php'; ?>
    <div class="wrapper">
        <?php include '../includes/menu_lateral.php'; ?>
        <div class="container">
            <div class="form-box">
                <h2>👋 Bem-vindo, <?= htmlspecialchars($_SESSION['nome']); ?></h2>
                <div class="grid">
                    <a class="card" href="../computadores/index.php">💻 Computadores e Periféricos</a>
                    <a class="card" href="../datacenters/index.php">🖧 Datacenters</a>
                    <a class="card" href="../telemoveis/index.php">📱 Telemóveis</a>
                    <a class="card" href="../cartoes/index.php">💳 Cartões</a>
                    <a class="card" href="../telefones/index.php">☎️ Telefones VOIP</a>
                    <a class="card" href="../radios/index.php">📻 Rádios</a>
                    <a class="card" href="../armazem/index.php">📦 Material de Armazém</a>
                    <!--<a class="card" href="../postos_vigia/index.php"> Postos de Vigia</a>
                   <a class="card" href="../reparacoes/index.php">🔧 Reparações / Garantias</a>-->
                </div>
            </div>
        </div>
        <?php include '../includes/footer.php'; ?>
    </div>
    <script src="../assets/js/tema.js"></script>
</body>

</html>