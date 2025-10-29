<?php
// controllers/PostoController.php
require_once __DIR__ . '/../config/conexao.php';
class PostosVigiaController
{
    public static function adicionarpostoVigia()
    {
        global $pdo;

        // Buscar localizações para o dropdown
        $stmt = $pdo->query("SELECT id, nome FROM localizacoes ORDER BY nome");
        $localizacoes = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Processar submissão
        if ($_SERVER["REQUEST_METHOD"] === "POST") {
            $nome = isset($_POST['nome']) ? $_POST['nome'] : '';
            $localizacao_id = isset($_POST['localizacao_id']) ? $_POST['localizacao_id'] : '';
            $observacoes = isset($_POST['observacoes']) ? $_POST['observacoes'] : '';

            if (!empty($nome)) {
                $sql = "INSERT INTO postos_vigia (nome, localizacao_id, observacoes)
                        VALUES (:nome, :localizacao_id, :observacoes)";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    ':nome' => $nome,
                    ':localizacao_id' => $localizacao_id,
                    ':observacoes' => $observacoes
                ]);
                header("Location: listar_postos.php");
                exit;
            } else {
                $erro = "O nome do posto é obrigatório.";
            }
        }

        // Carregar a view
        include '../views/postos_vigia/adicionar.php';
    }

    public static function listarPostosVigia()
    {
        global $pdo;

        // Obter os postos e as respetivas localizações
        $sql = "SELECT p.id, p.nome, l.nome AS localizacao, p.observacoes
            FROM postos_vigia p
            LEFT JOIN localizacoes l ON p.localizacao_id = l.id
            ORDER BY p.nome";
        $stmt = $pdo->query($sql);
        $postos = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Carregar view
        include '../views/postos_vigia/listar.php';
    }
    public static function materiaisPorPosto($posto_id)
    {
        global $pdo;

        // Obter info do posto
        $stmt = $pdo->prepare("SELECT * FROM postos_vigia WHERE id = ?");
        $stmt->execute([$posto_id]);
        $posto = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$posto) {
            die("Posto não encontrado.");
        }

        // Obter materiais disponíveis para dropdown
        $materiaisDisponiveis = $pdo->query("SELECT id, tipo, modelo FROM materiais ORDER BY tipo")->fetchAll(PDO::FETCH_ASSOC);

        // Processar adição
        if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['adicionar_material'])) {
            $material_id = isset($_POST['material_id']) ? $_POST['material_id'] : '';
            $quantidade = isset($_POST['quantidade']) ? $_POST['quantidade'] : '';
            $observacoes = isset($_POST['observacoes']) ? $_POST['observacoes'] : '';

            if ($material_id) {
                $sql = "INSERT INTO materiais_por_posto (posto_id, material_id, quantidade, observacoes)
                    VALUES (:posto_id, :material_id, :quantidade, :observacoes)";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    ':posto_id' => $posto_id,
                    ':material_id' => $material_id,
                    ':quantidade' => $quantidade,
                    ':observacoes' => $observacoes
                ]);
                header("Location: materiais_por_posto.php?id=" . $posto_id);
                exit;
            }
        }

        // Processar remoção
        if (isset($_GET['remover'])) {
            $idRemover = (int)$_GET['remover'];
            $stmt = $pdo->prepare("DELETE FROM materiais_por_posto WHERE id = ? AND posto_id = ?");
            $stmt->execute([$idRemover, $posto_id]);
            header("Location: materiais_por_posto.php?id=" . $posto_id);
            exit;
        }

        // Obter materiais atribuídos
        $sql = "SELECT mpp.id, m.tipo, m.modelo, mpp.quantidade, mpp.observacoes
            FROM materiais_por_posto mpp
            JOIN materiais m ON m.id = mpp.material_id
            WHERE mpp.posto_id = ?
            ORDER BY m.tipo";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$posto_id]);
        $materiais = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Carregar view
        include '../views/postos_vigia/materiais_por_posto.php';
    }

    public static function registarInstalacaoAnual($posto_id)
    {
        global $pdo;

        // Obter info do posto
        $stmt = $pdo->prepare("SELECT * FROM postos_vigia WHERE id = ?");
        $stmt->execute([$posto_id]);
        $posto = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$posto) {
            die("Posto não encontrado.");
        }

        // Obter materiais padrão atribuídos ao posto
        $sql = "SELECT mpp.id, m.id as material_id, m.tipo, m.modelo, mpp.quantidade
            FROM materiais_por_posto mpp
            JOIN materiais m ON m.id = mpp.material_id
            WHERE mpp.posto_id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$posto_id]);
        $materiais = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Processar submissão
        if ($_SERVER["REQUEST_METHOD"] === "POST") {
            $ano = isset($_POST['ano']) ? $_POST['ano'] : date('Y');
            $data_instalacao = isset($_POST['data_instalacao']) ? $_POST['data_instalacao'] : date('Y-m-d');
            $observacoes = isset($_POST['observacoes']) ? $_POST['observacoes'] : '';

            // Inserir registo da instalação
            $stmt = $pdo->prepare("INSERT INTO instalacoes_vigia_ano (posto_id, ano, data_instalacao, observacoes)
                               VALUES (?, ?, ?, ?)");
            $stmt->execute([$posto_id, $ano, $data_instalacao, $observacoes]);
            $instalacao_id = $pdo->lastInsertId();

            // Registar materiais entregues
            if (isset($_POST['materiais']) && is_array($_POST['materiais'])) {
                foreach ($_POST['materiais'] as $index => $material_id) {
                    $quant = isset($_POST['quantidade'][$index]) ? $_POST['quantidade'][$index] : 1;
                    $estado_antes = isset($_POST['estado_antes'][$index]) ? $_POST['estado_antes'][$index] : '';
                    $estado_depois = isset($_POST['estado_depois'][$index]) ? $_POST['estado_depois'][$index] : '';

                    $stmt = $pdo->prepare("INSERT INTO instalacoes_materiais
                    (instalacao_id, material_id, quantidade_utilizada, estado_antes, estado_depois)
                    VALUES (?, ?, ?, ?, ?)");
                    $stmt->execute([$instalacao_id, $material_id, $quant, $estado_antes, $estado_depois]);
                }
            }

            header("Location: historico_instalacoes.php?id=" . $posto_id);
            exit;
        }

        // Carregar view
        include '../views/postos_vigia/registar_instalacao.php';
    }

    public static function historicoInstalacoes($posto_id)
    {
        global $pdo;

        // Obter info do posto
        $stmt = $pdo->prepare("SELECT * FROM postos_vigia WHERE id = ?");
        $stmt->execute([$posto_id]);
        $posto = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$posto) {
            die("Posto não encontrado.");
        }

        // Obter todas as instalações deste posto
        $stmt = $pdo->prepare("SELECT * FROM instalacoes_vigia_ano WHERE posto_id = ? ORDER BY ano DESC");
        $stmt->execute([$posto_id]);
        $instalacoes = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Obter os materiais por instalação
        $materiaisPorInstalacao = [];

        foreach ($instalacoes as $instalacao) {
            $stmt = $pdo->prepare("
            SELECT m.tipo, m.modelo, im.quantidade_utilizada, im.estado_antes, im.estado_depois
            FROM instalacoes_materiais im
            JOIN materiais m ON m.id = im.material_id
            WHERE im.instalacao_id = ?
        ");
            $stmt->execute([$instalacao['id']]);
            $materiaisPorInstalacao[$instalacao['id']] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }

        // Carregar view
        include '../views/postos_vigia/historico_instalacoes.php';
    }
}
