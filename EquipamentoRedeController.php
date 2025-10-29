<?php
// controllers/CartaoController.php
require_once '../config/conexao.php';

class EquipamentoRedeController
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
            $tipo = $_POST['tipo'];
            $marca = $_POST['marca'];
            $modelo = $_POST['modelo'];
            $portas = $_POST['portas'];
            $numero_serie = $_POST['numero_serie'];
            $ip = $_POST['ip'];
            $observacoes = $_POST['observacoes'];
            $estado_id = $_POST['estado_id'];

            // Fixar localização e secção automaticamente
            $localizacao_id = 1;
            $secao_id = 20;

            try {
                $stmt = $pdo->prepare("INSERT INTO equipamentos_rede (numero_imobilizado, tipo, marca, modelo, portas, numero_serie, ip, estado_id, observacoes, localizacao_id, secao_id)
                                       VALUES (:numero_imobilizado, :tipo, :marca, :modelo, :portas, :numero_serie, :ip, :estado_id, :observacoes, :localizacao_id, :secao_id)");
                $stmt->execute([
                    ':numero_imobilizado' => $numero_imobilizado,
                    ':tipo' => $tipo,
                    ':marca' => $marca,
                    ':modelo' => $modelo,
                    ':portas' => $portas,
                    ':numero_serie' => $numero_serie,
                    ':ip' => $ip,
                    ':estado_id' => $estado_id,
                    ':observacoes' => $observacoes,
                    ':localizacao_id' => $localizacao_id,
                    ':secao_id' => $secao_id
                ]);

                header("Location: ../equipamentos_rede/index.php");
                exit();
            } catch (PDOException $e) {
                $erro = "Erro ao inserir equipamento: " . $e->getMessage();
            }
        }

        include '../views/equipamentos_rede/adicionar.php';
    }

    public static function pesquisar()
    {
        global $pdo;

        try {
            $stmt = $pdo->query("
            SELECT er.*, 
                   l.nome AS localizacao, 
                   e.nome AS estado, 
                   s.nome AS secao
            FROM equipamentos_rede er
            LEFT JOIN localizacoes l ON er.localizacao_id = l.id
            LEFT JOIN estados e ON er.estado_id = e.id
            LEFT JOIN seccoes s ON er.secao_id = s.id
            ORDER BY l.nome, er.marca
        ");
            $equipamentosrede = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            die('Erro ao obter Equipamentos de Rede: ' . $e->getMessage());
        }

        include '../views/equipamentos_rede/pesquisar.php';
    }
    public static function modificarER($id)
    {
        global $pdo;

        if (!is_numeric($id)) {
            echo "ID inválido.";
            return;
        }

        // Buscar dados da ER
        $stmt = $pdo->prepare("SELECT * FROM equipamentos_rede WHERE id = ?");
        $stmt->execute([$id]);
        $er = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$er) {
            echo "ER não encontrado.";
            return;
        }

        // Dropdowns
        $estados = $pdo->query("SELECT id, nome FROM estados ORDER BY nome")->fetchAll(PDO::FETCH_ASSOC);
        $localizacoes = $pdo->query("SELECT id, nome FROM localizacoes ORDER BY nome")->fetchAll(PDO::FETCH_ASSOC);

        // Processa POST dos Equipamentos de Rede
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $stmt = $pdo->prepare("UPDATE equipamentos_rede SET
                numero_imobilizado = ?,
                tipo = ?,
                marca = ?,
                modelo = ?,
                portas = ?,
                numero_serie = ?,
                ip = ?,
                observacoes = ?,
                localizacao_id = ?,
                estado_id = ?
                WHERE id = ?
            ");

            $stmt->execute([
                isset($_POST['numero_imobilizado']) ? $_POST['numero_imobilizado'] : null,
                isset($_POST['tipo']) ? $_POST['tipo'] : null,
                isset($_POST['marca']) ? $_POST['marca'] : null,
                isset($_POST['modelo']) ? $_POST['modelo'] : null,
                isset($_POST['portas']) ? $_POST['portas'] : null,
                isset($_POST['numero_serie']) ? $_POST['numero_serie'] : null,
                isset($_POST['ip']) ? $_POST['ip'] : null,
                isset($_POST['observacoes']) ? $_POST['observacoes'] : null,
                isset($_POST['localizacao_id']) ? $_POST['localizacao_id'] : null,
                isset($_POST['estado_id']) ? $_POST['estado_id'] : null,
                $id
            ]);

            $_SESSION['mensagem_sucesso'] = "✅ Equipamento de Rede modificado com sucesso!";
            header("Location: modificar.php?id=$id");
            exit();
        }
        include '../views/equipamentos_rede/modificar.php';
    }
}
