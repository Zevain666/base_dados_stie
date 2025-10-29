<?php
session_start();
require_once __DIR__ . '/../config/conexao.php';

class MarcasController
{
    public static function adicionarMarca()
    {
        if (!isset($_SESSION['superadmin']) || $_SESSION['superadmin'] != 1) {
            echo "<h3 style='color:red;'>Acesso restrito a Superadmins.</h3>";
            exit();
        }

        global $pdo;
        $tipos = $pdo->query("SELECT id, nome FROM tipo_equipamento ORDER BY nome")->fetchAll();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $stmt = $pdo->prepare("INSERT INTO marcas (nome, tipo_equipamento_id) VALUES (?, ?)");
            $stmt->execute([$_POST['nome'], $_POST['tipo_equipamento_id']]);

            $_SESSION['mensagem_sucesso'] = "Marca adicionada com sucesso!";
            header("Location: adicionar_marca.php");
            exit();
        }

        include '../views/marcas/adicionar_marca.php';
    }
}
