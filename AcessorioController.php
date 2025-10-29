<?php
// controllers/AcessorioController.php
require_once __DIR__ . '/../config/conexao.php';

class AcessorioController
{
    public static function adicionarAcessorio()
    {
        global $pdo;

        $erro = '';
        $success = false;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $tipoSelecionado = !empty($_POST['novo_tipo']) ? $_POST['novo_tipo'] : $_POST['tipo'];

            $dados = [
                'numero_imobilizado' => isset($_POST['numero_imobilizado']) ? $_POST['numero_imobilizado'] : '',
                'marca'              => isset($_POST['marca']) ? $_POST['marca'] : '',
                'modelo'             => isset($_POST['modelo']) ? $_POST['modelo'] : '',
                'numero_serie'       => isset($_POST['numero_serie']) ? $_POST['numero_serie'] : '',
                'tipo'               => $tipoSelecionado,
                'estado_id'          => isset($_POST['estado_id']) ? $_POST['estado_id'] : null,
                'data_entrega_equip' => isset($_POST['data_entrega_equip']) ? $_POST['data_entrega_equip'] : null,
                'observacoes'        => isset($_POST['observacoes']) ? $_POST['observacoes'] : ''
            ];

            try {
                self::inserirAcessorio($dados);

                $lastId = $pdo->lastInsertId();
                $_SESSION['mensagem_sucesso'] = "✅ Acessório registado com sucesso (ID #$lastId)";

                header('Location: adicionar.php');
                exit();
            } catch (Exception $e) {
                $erro = "Erro ao inserir acessório: " . $e->getMessage();
            }
        }

        // Carregar dados auxiliares
        $nextId = self::getNextId();
        $estados = self::getEstados();
        $tipos = self::getTiposAcessorio();

        // Incluir a view
        include __DIR__ . '/../views/acessorios/adicionar_acessorio.php';
    }

    public static function getNextId()
    {
        global $pdo;
        $status = $pdo->query("SHOW TABLE STATUS LIKE 'acessorios_computador'")->fetch(PDO::FETCH_ASSOC);
        return $status ? $status['Auto_increment'] : null;
    }

    public static function getEstados()
    {
        global $pdo;
        return $pdo->query("SELECT id, nome FROM estados ORDER BY nome")->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function getTiposAcessorio()
    {
        global $pdo;
        return $pdo->query("SELECT DISTINCT tipo FROM acessorios_computador WHERE tipo IS NOT NULL AND tipo <> '' ORDER BY tipo")->fetchAll(PDO::FETCH_COLUMN);
    }

    public static function inserirAcessorio($dados)
    {
        global $pdo;

        $stmt = $pdo->prepare("
            INSERT INTO acessorios_computador 
            (numero_imobilizado, numero_serie, tipo, estado_id, data_entrega_equip, observacoes)
            VALUES
            (:numero_imobilizado, :numero_serie, :tipo, :estado_id, :data_entrega_equip, :observacoes)
        ");

        $stmt->execute([
            ':numero_imobilizado' => $dados['numero_imobilizado'],
            ':numero_serie'       => $dados['numero_serie'],
            ':tipo'               => $dados['tipo'],
            ':estado_id'          => $dados['estado_id'],
            ':data_entrega_equip' => $dados['data_entrega_equip'],
            ':observacoes'        => $dados['observacoes']
        ]);
    }
}
