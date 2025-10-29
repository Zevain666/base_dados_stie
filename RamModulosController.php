<?php
// controllers/RamModulosController.php
require_once __DIR__ . '/../config/conexao.php';


class RamModulosController
{
    public static function adicionarRam()
    {
        global $pdo;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $dadosRam = [
                'tipo' => isset($_POST['tipo']) ? $_POST['tipo'] : '',
                'capacidade_gb' => isset($_POST['capacidade_gb']) ? $_POST['capacidade_gb'] : '',
                'velocidade_mhz' => isset($_POST['velocidade_mhz']) ? $_POST['velocidade_mhz'] : '',
                'observacoes' => isset($_POST['observacoes']) ? $_POST['observacoes'] : '',
                // Fixos para Comando de Lisboa e STIE
                'estado_id'          => 2,
                'localizacao_id'     => 1,
                'secao_id'           => 20

            ];

            try {
                //Inserir dados da Ram
                $stmt = $pdo->prepare("INSERT INTO ram_:modulos (tipo, capacidade_gb, velocidade_mhz, observacoes, estado_id, localizacao_id, secao_id) 
                VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([
                    $dadosRam['tipo'],
                    $dadosRam['capacidade_gb'],
                    $dadosRam['velocidade_mhz'],
                    $dadosRam['observacoes'],
                    $dadosRam['estado_id'],
                    $dadosRam['localizacao_id'],
                    $dadosRam['secao_id']
                ]);

                $_SESSION['mensagem_sucesso'] = "✅ Disco inserido em stock com sucesso!";
                header('Location: ../views/ram/adicionar.php');
                exit();
            } catch (Exception $e) {
                echo "❌ Erro ao inserir disco: " . $e->getMessage();
            }
        } else {
            // Se for GET (mostrar formulário), obter próximo ID
            $nextId = self::getNextId();
            include __DIR__ . '/../views/ram/adicionar.php';
        }
    }
    public static function getNextId()
    {
        global $pdo;
        $status = $pdo->query("SHOW TABLE STATUS LIKE 'discos'")->fetch(PDO::FETCH_ASSOC);
        return $status ? $status['Auto_increment'] : null;
    }
}
