<?php
// controllers/DiscoController.php
require_once __DIR__ . '/../config/conexao.php';


class DiscoController
{
    public static function adicionarDisco()
    {
        global $pdo;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $dadosDiscos = [
                'tipo' => isset($_POST['tipo']) ? $_POST['tipo'] : '',
                'capacidade_gb' => isset($_POST['capacidade_gb']) ? $_POST['capacidade_gb'] : '',
                'observacoes' => isset($_POST['observacoes']) ? $_POST['observacoes'] : '',
                // Fixos para Comando de Lisboa e STIE
                'estado_id'     => 2,
                'localizacao_id'     => 1,
                'secao_id'           => 20

            ];

            try {
                //Inserir dados do disco
                $stmt = $pdo->prepare("INSERT INTO discos (tipo, capacidade_gb, observacoes, estado_id, localizacao_id, secao_id) 
                VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([
                    $dadosDiscos['tipo'],
                    $dadosDiscos['capacidade_gb'],
                    $dadosDiscos['observacoes'],
                    $dadosDiscos['estado_id'],
                    $dadosDiscos['localizacao_id'],
                    $dadosDiscos['secao_id']
                ]);

                $_SESSION['mensagem_sucesso'] = "✅ Disco inserido em stock com sucesso!";
                header('Location: ../views/discos/adicionar.php');
                exit();
            } catch (Exception $e) {
                echo "❌ Erro ao inserir disco: " . $e->getMessage();
            }
        } else {
            // Se for GET (mostrar formulário), obter próximo ID
            $nextId = self::getNextId();
            include __DIR__ . '/../views/discos/adicionar.php';
        }
    }
    public static function getNextId()
    {
        global $pdo;
        $status = $pdo->query("SHOW TABLE STATUS LIKE 'discos'")->fetch(PDO::FETCH_ASSOC);
        return $status ? $status['Auto_increment'] : null;
    }
}
