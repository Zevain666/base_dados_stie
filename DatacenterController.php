<?php
// controllers/ComputadorController.php
require_once __DIR__ . '/../config/conexao.php';

class datacenterController
{
    public static function adicionarDatacenter()
    {
        global $pdo;

        $erro = null;
        $localizacoes = [];

        // Obter localizações
        try {
            $stmt = $pdo->query("SELECT id, nome FROM localizacoes ORDER BY nome");
            $localizacoes = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            die("Erro ao obter localizações: " . $e->getMessage());
        }

        // Obter equipamentos ainda não associados
        $ups = $pdo->query("SELECT * FROM ups WHERE datacenter_id IS NULL ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
        $bastidores = $pdo->query("SELECT * FROM bastidores WHERE datacenter_id IS NULL ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
        $equipamentos_rede = $pdo->query("SELECT * FROM equipamentos_rede WHERE datacenter_id IS NULL ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
        $ar_condicionados = $pdo->query("SELECT * FROM ar_condicionado WHERE datacenter_id IS NULL ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);

        if ($_SERVER["REQUEST_METHOD"] === "POST") {

            $localizacao_id = isset($_POST['localizacao_id']) ? $_POST['localizacao_id'] : '';
            $temperatura_media = isset($_POST['temperatura_media']) ? $_POST['temperatura_media'] : '';
            $observacoes = isset($_POST['observacoes']) ? $_POST['observacoes'] : '';
            $data_registo = isset($_POST['data_registo']) ? $_POST['data_registo'] : date("Y-m-d H:i:s");

            $ups_ids = isset($_POST['ups_ids']) ? $_POST['ups_ids'] : array();
            $bastidor_ids = isset($_POST['bastidor_ids']) ? $_POST['bastidor_ids'] : array();
            $equipamentos_rede_ids = isset($_POST['equipamentos_rede_ids']) ? $_POST['equipamentos_rede_ids'] : array();
            $ar_condicionado_ids = isset($_POST['ar_condicionado_ids']) ? $_POST['ar_condicionado_ids'] : array();

            try {
                // Inserir datacenter
                $stmt = $pdo->prepare("INSERT INTO datacenters (localizacao_id, temperatura_media, observacoes, data_registo)
                                       VALUES (:localizacao_id, :temperatura_media, :observacoes, :data_registo)");
                $stmt->execute([
                    'localizacao_id' => $localizacao_id,
                    'temperatura_media' => $temperatura_media,
                    'observacoes' => $observacoes,
                    'data_registo' => $data_registo
                ]);

                $datacenter_id = $pdo->lastInsertId();

                // Associar UPS
                if (!empty($ups_ids)) {
                    $stmt = $pdo->prepare("UPDATE ups SET datacenter_id = ? WHERE id = ?");
                    foreach ($ups_ids as $id) {
                        $stmt->execute([$datacenter_id, $id]);
                    }
                }

                // Associar Bastidores
                if (!empty($bastidor_ids)) {
                    $stmt = $pdo->prepare("UPDATE bastidores SET datacenter_id = ? WHERE id = ?");
                    foreach ($bastidor_ids as $id) {
                        $stmt->execute([$datacenter_id, $id]);
                    }
                }

                // Associar Equipamentos de Rede
                if (!empty($equipamentos_rede_ids)) {
                    $stmt = $pdo->prepare("UPDATE equipamentos_rede SET datacenter_id = ? WHERE id = ?");
                    foreach ($equipamentos_rede_ids as $id) {
                        $stmt->execute([$datacenter_id, $id]);
                    }
                }

                // Associar Ar Condicionado
                if (!empty($ar_condicionado_ids)) {
                    $stmt = $pdo->prepare("UPDATE ar_condicionado SET datacenter_id = ? WHERE id = ?");
                    foreach ($ar_condicionado_ids as $id) {
                        $stmt->execute([$datacenter_id, $id]);
                    }
                }

                header("Location: ../datacenters/index.php");
                exit();
            } catch (PDOException $e) {
                $erro = "Erro ao registar datacenter: " . $e->getMessage();
            }
        }

        // View com acesso a tudo
        include '../views/datacenters/adicionar_datacenter.php';
    }

    public static function listarDatacenters()
    {
        global $pdo;

        $localizacaoSelecionada = isset($_GET['localizacao']) && ctype_digit($_GET['localizacao']) ? $_GET['localizacao'] : '';

        // Lista de localizações para o filtro
        $localizacoesListadas = $pdo->query("SELECT id, nome FROM localizacoes ORDER BY nome")->fetchAll(PDO::FETCH_ASSOC);

        try {
            // Query base com filtro
            $sql = "
            SELECT d.*, l.nome AS localizacao
            FROM datacenters d
            LEFT JOIN localizacoes l ON d.localizacao_id = l.id
            WHERE 1=1
        ";
            $params = [];

            if ($localizacaoSelecionada !== '') {
                $sql .= " AND d.localizacao_id = ?";
                $params[] = $localizacaoSelecionada;
            }

            $sql .= " ORDER BY l.nome";

            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $datacenters = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Buscar os equipamentos associados a cada datacenter
            foreach ($datacenters as &$dc) {
                $id = $dc['id'];

                $stmt = $pdo->prepare("SELECT * FROM ups WHERE datacenter_id = ?");
                $stmt->execute([$id]);
                $dc['ups'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

                $stmt = $pdo->prepare("SELECT * FROM bastidores WHERE datacenter_id = ?");
                $stmt->execute([$id]);
                $dc['bastidores'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

                $stmt = $pdo->prepare("SELECT * FROM equipamentos_rede WHERE datacenter_id = ?");
                $stmt->execute([$id]);
                $dc['equipamentos_rede'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

                $stmt = $pdo->prepare("SELECT * FROM ar_condicionado WHERE datacenter_id = ?");
                $stmt->execute([$id]);
                $dc['ar_condicionados'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
            }

            // Chamar a view
            include '../views/datacenters/listar_datacenters.php';
        } catch (Exception $e) {
            echo "<h3 style='color:red;'>Erro ao listar datacenters: " . $e->getMessage() . "</h3>";
            exit();
        }
    }


    public static function exportarCSV()
    {
        global $pdo;

        // Cabeçalhos CSV
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=datacenters_exportados.csv');

        $output = fopen('php://output', 'w');

        // Cabeçalho da tabela
        fputcsv($output, [
            'ID',
            'Localização',
            'Temperatura Média',
            'Observações',
            'Data de Registo',
            'UPS',
            'Bastidores',
            'Equipamentos de Rede',
            'Ar Condicionado'
        ], ';', '"');

        try {
            // Obter todos os datacenters
            $stmt = $pdo->query("
            SELECT d.*, l.nome AS localizacao
            FROM datacenters d
            LEFT JOIN localizacoes l ON d.localizacao_id = l.id
            ORDER BY l.nome
        ");
            $datacenters = $stmt->fetchAll(PDO::FETCH_ASSOC);

            foreach ($datacenters as $dc) {
                $id = $dc['id'];

                // UPS associados
                $ups = $pdo->query("SELECT marca, modelo FROM ups WHERE datacenter_id = $id")->fetchAll(PDO::FETCH_ASSOC);
                $ups_str = implode(" | ", array_map(function ($u) {
                    return $u['marca'] . ' ' . $u['modelo'];
                }, $ups));


                // Bastidores
                $bastidores = $pdo->query("SELECT marca, modelo FROM bastidores WHERE datacenter_id = $id")->fetchAll(PDO::FETCH_ASSOC);
                $bastidores_str = implode(" | ", array_map(function ($b) {
                    return $b['marca'] . ' ' . $b['modelo'];
                }, $bastidores));

                // Equipamentos de rede
                $equipamentos = $pdo->query("SELECT marca, modelo FROM equipamentos_rede WHERE datacenter_id = $id")->fetchAll(PDO::FETCH_ASSOC);
                $equipamentos_str = implode(" | ", array_map(function ($e) {
                    return $e['marca'] . ' ' . $e['modelo'];
                }, $equipamentos));

                // Ar condicionado
                $acs = $pdo->query("SELECT marca, modelo FROM ar_condicionado WHERE datacenter_id = $id")->fetchAll(PDO::FETCH_ASSOC);
                $acs_str = implode(" | ", array_map(function ($ac) {
                    return $ac['marca'] . ' ' . $ac['modelo'];
                }, $acs));


                // Linha CSV
                fputcsv($output, [
                    $dc['id'],
                    $dc['localizacao'],
                    $dc['temperatura_media'],
                    $dc['observacoes'],
                    $dc['data_registo'],
                    $ups_str,
                    $bastidores_str,
                    $equipamentos_str,
                    $acs_str
                ], ';', '"');
            }

            fclose($output);
            exit();
        } catch (PDOException $e) {
            echo "<h3 style='color:red;'>Erro ao exportar CSV: " . $e->getMessage() . "</h3>";
            exit();
        }
    }

    public static function pesquisarEquipamento()
    {
        global $pdo;

        // Carrega localizações para o dropdown (para manter o formulário funcional mesmo sem submissão)
        $stmt = $pdo->query("SELECT id, nome FROM localizacoes ORDER BY nome");
        $localizacoes = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $tipo = isset($_GET['tipo']) ? $_GET['tipo'] : '';
        $localizacaoId = isset($_GET['localizacao_id']) ? $_GET['localizacao_id'] : '';

        // Se o tipo foi selecionado, faz redirecionamento para o controller/view apropriado
        if (!empty($tipo)) {
            $queryString = '';
            if (!empty($localizacaoId)) {
                $queryString = '?localizacao_id=' . urlencode($localizacaoId);
            }

            switch ($tipo) {
                case 'bastidor':
                    header("Location: ../bastidores/pesquisar.php" . $queryString);
                    break;
                case 'ups':
                    header("Location: ../ups/pesquisar.php" . $queryString);
                    break;
                case 'equipamento_rede':
                    header("Location: ../equipamentos_rede/pesquisar.php" . $queryString);
                    break;
                case 'ar_condicionado':
                    header("Location: ../ar_condicionado/pesquisar.php" . $queryString);
                    break;
                default:
                    echo "<p style='color:red;'>Tipo inválido.</p>";
            }

            exit();
        }

        // Se ainda não há tipo escolhido, mostra o formulário
        include '../views/datacenters/pesquisar.php';
    }
}
