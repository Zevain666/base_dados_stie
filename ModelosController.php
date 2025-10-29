<?php
// controllers/AcessorioController.php
require_once __DIR__ . '/../config/conexao.php';

if (!isset($_SESSION['superadmin']) || $_SESSION['superadmin'] != 1) {
    echo "<h3 style='color:red;'>Acesso restrito a Superadmins.</h3>";
    exit();
}
class ModelosController
{
    public static function adicionarModelo()
    {
        global $pdo;

        if (!isset($_SESSION['superadmin']) || $_SESSION['superadmin'] != 1) {
            echo "Acesso restrito.";
            exit();
        }

        $marcas = $pdo->query("SELECT id, nome FROM marcas ORDER BY nome")->fetchAll();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $stmt = $pdo->prepare("INSERT INTO modelos (nome, marca_id) VALUES (?, ?)");
            $stmt->execute([$_POST['nome'], $_POST['marca_id']]);

            $_SESSION['mensagem_sucesso'] = "Modelo adicionado com sucesso!";
            header("Location: adicionar_modelo.php");
            exit();
        }

        include '../views/modelos/adicionar_modelo.php';
    }
}
