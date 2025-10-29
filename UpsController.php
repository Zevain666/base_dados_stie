<?php
// controllers/UpsController.php
require_once '../config/conexao.php';

class UpsController
{
    public static function adicionar()
    {
        global $pdo;

        $erro = null;

        // Obter estados
        try {
            $stmt = $pdo->query("SELECT id, nome FROM estados ORDER BY nome");
            $estados = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            die("Erro ao obter estados: " . $e->getMessage());
        }

        // Inserção
        if ($_SERVER["REQUEST_METHOD"] === "POST") {
            $numero_imobilizado = $_POST['numero_imobilizado'];
            $numero_serie = $_POST['numero_serie'];
            $marca = $_POST['marca'];
            $modelo = $_POST['modelo'];
            $potencia_va = $_POST['potencia_va'];
            $autonomia_min = $_POST['autonomia_min'];
            $observacoes = $_POST['observacoes'];
            $estado_id = $_POST['estado_id'];

            // Fixar localização e secção automaticamente
            $localizacao_id = 1;
            $secao_id = 20;

            try {
                $stmt = $pdo->prepare("INSERT INTO ups (numero_imobilizado, numero_serie, marca, modelo, potencia_va, autonomia_min, estad_id, observacoes, localizacao_id, secao_id)
                                       VALUES (:numero_imobilizado, :numero_serie, :marca, :modelo, :potencia_va, :autonomia_min, :estado_id, :observacoes, :localizacao_id, :secao_id)");
                $stmt->execute([
                    ':numero_imobilizado' => $numero_imobilizado,
                    ':numero_serie' => $numero_serie,
                    ':marca' => $marca,
                    ':modelo' => $modelo,
                    ':potencia_va' => $potencia_va,
                    ':autonomia_min' => $autonomia_min,
                    ':estado_id' => $estado_id,
                    ':observacoes' => $observacoes,
                    ':localizacao_id' => $localizacao_id,
                    ':secao_id' => $secao_id

                ]);

                header("Location: ../datacenters/index.php");
                exit();
            } catch (PDOException $e) {
                $erro = "Erro ao inserir UPS: " . $e->getMessage();
            }
        }

        include '../views/ups/adicionar.php';
    }

    public static function pesquisar()
    {
        global $pdo;

        try {
            // Buscar todas as UPS
            $stmt = $pdo->query("SELECT u.*, l.nome AS localizacao, e.nome AS estado
                             FROM ups u
                             LEFT JOIN datacenters d ON u.datacenter_id = d.id
                             LEFT JOIN localizacoes l ON d.localizacao_id = l.id
                             LEFT JOIN estados e ON u.estado_id = e.id
                             ORDER BY l.nome, u.marca");
            $ups = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            die("Erro ao obter UPS: " . $e->getMessage());
        }

        include '../views/ups/pesquisar.php';
    }

    public static function modificarUps($id)
    {
        global $pdo;

        if (!is_numeric($id)) {
            echo "ID inválido.";
            return;
        }

        // Buscar dados da UPS
        $stmt = $pdo->prepare("SELECT * FROM ups WHERE id = ?");
        $stmt->execute([$id]);
        $ups = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$ups) {
            echo "UPS não encontrada.";
            return;
        }

        // Dropdowns
        $estados = $pdo->query("SELECT id, nome FROM estados ORDER BY nome")->fetchAll(PDO::FETCH_ASSOC);
        $localizacoes = $pdo->query("SELECT id, nome FROM localizacoes ORDER BY nome")->fetchAll(PDO::FETCH_ASSOC);

        // Processa POST
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $stmt = $pdo->prepare("UPDATE ups SET
            numero_imobilizado = ?, 
            numero_serie = ?, 
            marca = ?, 
            modelo = ?, 
            potencia_va = ?, 
            autonomia_min = ?, 
            observacoes = ?, 
            localizacao_id = ?, 
            estado_id = ?
            WHERE id = ?
        ");

            $stmt->execute([
                isset($_POST['numero_imobilizado']) ? $_POST['numero_imobilizado'] : null,
                isset($_POST['numero_serie']) ? $_POST['numero_serie'] : null,
                isset($_POST['marca']) ? $_POST['marca'] : null,
                isset($_POST['modelo']) ? $_POST['modelo'] : null,
                isset($_POST['potencia_va']) ? $_POST['potencia_va'] : null,
                isset($_POST['autonomia_min']) ? $_POST['autonomia_min'] : null,
                isset($_POST['observacoes']) ? $_POST['observacoes'] : null,
                isset($_POST['localizacao_id']) ? $_POST['localizacao_id'] : null,
                isset($_POST['estado_id']) ? $_POST['estado_id'] : null,
                $id
            ]);

            $_SESSION['mensagem_sucesso'] = "✅ UPS modificada com sucesso!";
            header("Location: modificar.php?id=$id");
            exit();
        }

        include '../views/ups/modificar.php';
    }
}
