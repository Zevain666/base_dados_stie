<?php
// controllers/PostoController.php
require_once __DIR__ . '/../config/conexao.php';

class PostoController
{
    public static function criarPosto()
    {
        global $pdo;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            try {
                // Inserir o posto principal
                $stmt = $pdo->prepare("
                    INSERT INTO postos_trabalho (
                        computador_id, monitor_id, rato_id, teclado_id,
                        localizacao_id, secao_id, utilizador, data_entrega_equip, observacoes
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([
                    $_POST['computador_id'],
                    $_POST['monitor_id'],
                    $_POST['rato_id'],
                    $_POST['teclado_id'],
                    $_POST['localizacao_id'],
                    $_POST['secao_id'] ?: null,
                    $_POST['utilizador'],
                    $_POST['data_entrega_equip'] ?: null,
                    $_POST['observacoes']
                ]);

                $postoId = $pdo->lastInsertId();

                // Associar cartão (se selecionado)
                if (!empty($_POST['cartao_id'])) {
                    // Registar associação na tabela cartoes_computador
                    $stmtCartao = $pdo->prepare("
                    INSERT INTO cartoes_computador 
                    (computador_id, cartao_id, data_associacao) 
                    VALUES (?, ?, NOW())
                    ");
                    $stmtCartao->execute([
                        $_POST['computador_id'],
                        $_POST['cartao_id']
                    ]);

                    // Atualizar estado do cartão para Ativo (estado_id = 1)
                    $stmtUpdateCartao = $pdo->prepare("
                    UPDATE cartoes SET estado_id = 1 WHERE id = ?
                    ");
                    $stmtUpdateCartao->execute([$_POST['cartao_id']]);
                }

                // Atualizar estado dos monitores
                if (!empty($_POST['monitores'])) {
                    $stmtInsertMonitor = $pdo->prepare("INSERT INTO monitores_posto_trabalho (posto_trabalho_id, monitor_id) VALUES (?, ?)");
                    $stmtUpdateEstado = $pdo->prepare("UPDATE perifericos SET estado_id = 1 WHERE id = ?");
                    foreach ($_POST['monitores'] as $monitorId) {
                        $stmtInsertMonitor->execute([$postoId, $monitorId]);
                        $stmtUpdateEstado->execute([$monitorId]);
                    }
                }

                // Atualizar estado do rato
                if (!empty($_POST['rato_id'])) {
                    $stmtRato = $pdo->prepare("UPDATE perifericos SET estado_id = 1 WHERE id = ?");
                    $stmtRato->execute([$_POST['rato_id']]);
                }

                // Atualizar estado do teclado
                if (!empty($_POST['teclado_id'])) {
                    $stmtTeclado = $pdo->prepare("UPDATE perifericos SET estado_id = 1 WHERE id = ?");
                    $stmtTeclado->execute([$_POST['teclado_id']]);
                }

                // Atualizar estado do computador principal
                $stmtUpdateComputador = $pdo->prepare("UPDATE perifericos SET estado_id = 1 WHERE id = ?");
                $stmtUpdateComputador->execute([$_POST['computador_id']]);

                // Associar acessórios (se existirem) — mantém-se porque usas computador_id nesta tabela
                if (!empty($_POST['acessorios'])) {
                    $stmtAcessorio = $pdo->prepare("UPDATE acessorios_computador SET computador_id = ? WHERE id = ?");
                    foreach ($_POST['acessorios'] as $acessorioId) {
                        $stmtAcessorio->execute([$_POST['computador_id'], $acessorioId]);
                    }
                }

                // Guardar mensagem e redirect
                $_SESSION['mensagem_sucesso'] = "✅ Posto de trabalho criado com sucesso (ID #$postoId)";
                header('Location: ' . $_SERVER['REQUEST_URI']);
                exit();
            } catch (Exception $e) {
                echo "<h3 style='color:red;'>Erro ao criar posto: " . $e->getMessage() . "</h3>";
                exit();
            }
        }

        // Se não for POST → carregar dados auxiliares
        self::mostrarFormulario();
    }

    public static function mostrarFormulario()
    {
        global $pdo;

        $pcs = $pdo->query("
            SELECT 
                pe.id, 
                pe.numero_imobilizado, 
                m.nome AS nome_marca, 
                mo.nome AS nome_modelo
            FROM perifericos pe
            LEFT JOIN marca m ON pe.marca_id = m.id
            LEFT JOIN modelo mo ON pe.modelo_id = mo.id
            WHERE pe.tipo_equipamento_id = 4
            AND pe.estado_id = 2
            AND pe.id NOT IN (
                SELECT computador_id FROM postos_trabalho WHERE computador_id IS NOT NULL
            )
            ORDER BY pe.id DESC
        ")->fetchAll(PDO::FETCH_ASSOC);

        $monitores = $pdo->query("
        SELECT 
            pe.id, 
            m.nome AS nome_marca, 
            mo.nome AS nome_modelo 
        FROM perifericos pe
        LEFT JOIN marca m ON pe.marca_id = m.id
        LEFT JOIN modelo mo ON pe.modelo_id = mo.id
        WHERE pe.tipo_equipamento_id = 13 
        AND pe.estado_id = 2 
        AND pe.id NOT IN (
                SELECT computador_id FROM postos_trabalho WHERE computador_id IS NOT NULL
            )
        ORDER BY pe.id DESC
        ")->fetchAll(PDO::FETCH_ASSOC);

        $rato = $pdo->query("
        SELECT 
            pe.id, 
            m.nome AS nome_marca, 
            mo.nome AS nome_modelo 
        FROM perifericos pe 
        LEFT JOIN marca m ON pe.marca_id = m.id
        LEFT JOIN modelo mo ON pe.modelo_id = mo.id
        WHERE pe.tipo_equipamento_id = 14 
        AND pe.estado_id = 2 
        AND pe.id NOT IN (
                SELECT computador_id FROM postos_trabalho WHERE computador_id IS NOT NULL
            )
        ORDER BY pe.id DESC
        ")->fetchAll(PDO::FETCH_ASSOC);

        $teclado = $pdo->query("
        SELECT 
            pe.id, 
            m.nome AS nome_marca, 
            mo.nome AS nome_modelo 
        FROM perifericos pe 
        LEFT JOIN marca m ON pe.marca_id = m.id
        LEFT JOIN modelo mo ON pe.modelo_id = mo.id
        WHERE pe.tipo_equipamento_id = 15 
        AND pe.estado_id = 2 
        AND pe.id NOT IN (
                SELECT computador_id FROM postos_trabalho WHERE computador_id IS NOT NULL
            )
        ORDER BY pe.id DESC
        ")->fetchAll(PDO::FETCH_ASSOC);

        $acessorios = $pdo->query("SELECT id, tipo FROM acessorios_computador WHERE computador_id IS NULL")->fetchAll();
        $cartoes = $pdo->query("
            SELECT c.id, c.numero, c.operadora
            FROM cartoes c
            LEFT JOIN cartoes_computador cc ON c.id = cc.cartao_id AND cc.data_desassociacao IS NULL
            WHERE c.tipo = 'Dados' AND cc.id IS NULL
            ORDER BY c.numero
            ")->fetchAll();
        $localizacoes = $pdo->query("SELECT id, nome FROM localizacoes ORDER BY nome")->fetchAll();
        $seccoes = $pdo->query("SELECT id, nome FROM seccoes ORDER BY nome")->fetchAll();

        // Incluir a view
        include __DIR__ . '/../views/postos_trabalho/criar_posto.php';
    }

    public static function pesquisarPostos()
    {
        global $pdo;

        // Filtros do formulário
        $estadoSelecionado = isset($_GET['estado']) && ctype_digit($_GET['estado']) ? $_GET['estado'] : 'Todos';
        $localizacaoSelecionada = isset($_GET['localizacao']) && ctype_digit($_GET['localizacao']) ? $_GET['localizacao'] : '';

        // Carregar lista de localizações para o filtro
        $localizacoesListadas = $pdo->query("SELECT id, nome FROM localizacoes")->fetchAll(PDO::FETCH_ASSOC);

        // Construir query base
        $sql = "
        SELECT 
            pt.id AS posto_id,
            pt.utilizador,
            pt.data_entrega_equip,
            pe.id AS computador_id,
            pe.nomenclatura,
            pe.numero_imobilizado,
            m.nome AS marca,
            mo.nome AS modelo,
            l.nome AS nome_localizacao,
            s.nome AS nome_secao,
            (
                SELECT CONCAT(c2.id, ' / ', c2.numero)
                FROM cartoes_computador cc
                JOIN cartoes c2 ON cc.cartao_id = c2.id
                WHERE cc.computador_id = pe.id AND cc.data_desassociacao IS NULL
                LIMIT 1
            ) AS cartao
        FROM postos_trabalho pt
        JOIN perifericos pe ON pt.computador_id = pe.id AND pe.tipo_equipamento_id = 4
        LEFT JOIN marca m ON pe.marca_id = m.id
        LEFT JOIN modelo mo ON pe.modelo_id = mo.id
        LEFT JOIN localizacoes l ON pt.localizacao_id = l.id
        LEFT JOIN seccoes s ON pt.secao_id = s.id
        WHERE 1 = 1
    ";

        $params = [];

        // Filtro por localização
        if ($localizacaoSelecionada !== '') {
            $sql .= " AND pt.localizacao_id = ?";
            $params[] = (int)$localizacaoSelecionada;
        }

        // Filtro por estado do computador
        if ($estadoSelecionado !== 'Todos') {
            $sql .= " AND pe.estado_id = ?";
            $params[] = (int)$estadoSelecionado;
        }

        $sql .= " ORDER BY pe.numero_imobilizado ASC";

        // Executar
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $postos = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Incluir a view
        include __DIR__ . '/../views/postos_trabalho/pesquisar_postos.php';
    }

    public static function modificarPosto()
    {
        global $pdo;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            try {
                $id = $_POST['id'];

                // Atualizar o posto principal
                $stmt = $pdo->prepare("
                UPDATE postos_trabalho SET
                    computador_id = ?, rato_id = ?, teclado_id = ?, utilizador = ?, 
                    localizacao_id = ?, secao_id = ?, data_entrega_equip = ?, observacoes = ?
                WHERE id = ?
            ");
                $stmt->execute([
                    $_POST['computador_id'],
                    $_POST['rato_id'] ?: null,
                    $_POST['teclado_id'] ?: null,
                    $_POST['utilizador'],
                    $_POST['localizacao_id'],
                    $_POST['secao_id'] ?: null,
                    $_POST['data_entrega_equip'] ?: null,
                    $_POST['observacoes'],
                    $id
                ]);

                // Atualizar monitores (tabela de relação)
                $stmtDel = $pdo->prepare("DELETE FROM monitores_posto_trabalho WHERE posto_trabalho_id = ?");
                $stmtDel->execute([$id]);

                if (!empty($_POST['monitores'])) {
                    $stmtIns = $pdo->prepare("INSERT INTO monitores_posto_trabalho (posto_trabalho_id, monitor_id) VALUES (?, ?)");
                    foreach ($_POST['monitores'] as $monitorId) {
                        $stmtIns->execute([$id, $monitorId]);
                    }
                }

                $_SESSION['mensagem_sucesso'] = "✅ Posto de trabalho atualizado com sucesso.";
                header("Location: pesquisar_postos.php");
                exit();
            } catch (Exception $e) {
                echo "<p style='color:red;'>Erro ao modificar o posto: " . $e->getMessage() . "</p>";
            }
        }

        // Carregar dados para o formulário (GET)
        if (!isset($_GET['id']) || !ctype_digit($_GET['id'])) {
            echo "<p style='color:red;'>ID do posto inválido.</p>";
            return;
        }

        $id = (int)$_GET['id'];

        // Carregar dados do posto
        $stmt = $pdo->prepare("SELECT * FROM postos_trabalho WHERE id = ?");
        $stmt->execute([$id]);
        $posto = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$posto) {
            echo "<p style='color:red;'>Posto não encontrado.</p>";
            return;
        }

        // Carregar lista de PCs, monitores, etc.
        $pcs = $pdo->query("SELECT id, numero_imobilizado FROM perifericos WHERE tipo_equipamento_id = 4")->fetchAll(PDO::FETCH_ASSOC);
        $ratos = $pdo->query("SELECT id FROM perifericos WHERE tipo_equipamento_id = 14")->fetchAll(PDO::FETCH_ASSOC);
        $teclados = $pdo->query("SELECT id FROM perifericos WHERE tipo_equipamento_id = 15")->fetchAll(PDO::FETCH_ASSOC);
        $monitores = $pdo->query("SELECT id FROM perifericos WHERE tipo_equipamento_id = 13")->fetchAll(PDO::FETCH_ASSOC);
        $localizacoes = $pdo->query("SELECT id, nome FROM localizacoes")->fetchAll(PDO::FETCH_ASSOC);
        $seccoes = $pdo->query("SELECT id, nome FROM seccoes")->fetchAll(PDO::FETCH_ASSOC);

        // Monitores associados
        $stmtMon = $pdo->prepare("SELECT monitor_id FROM monitores_posto_trabalho WHERE posto_trabalho_id = ?");
        $stmtMon->execute([$id]);
        $monitoresSelecionados = array_column($stmtMon->fetchAll(PDO::FETCH_ASSOC), 'monitor_id');
        $postoId = $id;

        // View
        include __DIR__ . '/../views/postos_trabalho/modificar_posto.php';
    }

    public static function listarComponentes($computador_id, $tabela, $colunas, $condicao_extra = '')
    {
        global $pdo;

        $cols = implode(", ", $colunas);
        $sql = "SELECT $cols FROM $tabela WHERE computador_id = ?";
        if ($condicao_extra) {
            $sql .= " AND $condicao_extra";
        }

        try {
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$computador_id]);
            $dados = $stmt->fetchAll(PDO::FETCH_ASSOC);

            if (empty($dados)) {
                return '—';
            }

            $linhas = array_map(function ($d) {
                return implode(" / ", array_map(function ($valor) {
                    return $valor !== null ? htmlspecialchars($valor) : '—';
                }, $d));
            }, $dados);

            return implode("<br>", $linhas);
        } catch (Exception $e) {
            return 'Erro ao carregar';
        }
    }
}
