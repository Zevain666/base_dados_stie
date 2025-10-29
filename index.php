<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
require 'config/conexao.php';



// Redireciona se já estiver autenticado
if (isset($_SESSION['utilizador'])) {
    header('Location: views/dashboard.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $utilizador = $_POST['utilizador'];
    $senha = $_POST['senha'];

    $stmt = $pdo->prepare('SELECT * FROM utilizadores WHERE utilizador = ? AND ativo = 1');
    $stmt->execute([$utilizador]);
    $user = $stmt->fetch();

    if ($user && password_verify($senha, $user['senha_hash'])) {
        $_SESSION['utilizador'] = $user['utilizador'];
        $_SESSION['nome'] = $user['nome'];
        $_SESSION['tipo'] = $user['tipo'];
        $_SESSION['superadmin'] = $user['superadmin'];
        header('Location: views/dashboard.php');
        exit();
    } else {
        $erro = "Credenciais inválidas ou utilizador inativo.";
    }
}
?>

<!DOCTYPE html>
<html lang="pt">

<head>
    <meta charset="UTF-8">
    <title>Login - Gestão STIE</title>
    <link rel="stylesheet" href="assets/css/estilo.css">
    <link rel="stylesheet" href="assets/css/temas.css">
    <link rel="icon" type="image/png" href="assets/img/favicon.ico">
    <style>
        body {
            background-image: url('assets/img/fundo_login.png');
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            min-height: 100vh;
            margin: 0;
            padding: 0;
        }

        .container_index {
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
        }

        .form-box_index {
            background-color: rgba(255, 255, 255, 0.9);
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 0 20px rgba(0, 0, 0, 0.2);
            max-width: 400px;
            width: 100%;
        }
    </style>
</head>

<body>
    <div class="container_index">
        <div class="form-box_index">
            <div class="logos">
                <img src="assets/img/stie_lx.png" alt="STIE" style="height: 110px;">
            </div>

            <h2>Gestão STIE<br><span style="font-size: 14px;">Comando Territorial de Lisboa</span></h2>

            <?php if (isset($erro)): ?>
                <p style="color: red; text-align: center;"><strong><?= $erro ?></strong></p>
            <?php endif; ?>

            <form method="post">
                <label>Utilizador:</label>
                <input type="text" name="utilizador" required>

                <label>Palavra-passe:</label>
                <input type="password" name="senha" required>

                <div style="text-align: center;"><button type="submit">Entrar</button></div>
            </form>
        </div>
    </div>
</body>

</html>