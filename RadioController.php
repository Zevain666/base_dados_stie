<?php
// controllers/RadioController.php
require_once '../config/conexao.php';

class RadioController
{
    public static function adicionarRadio($tipo_id)
    {
        global $pdo;
        $erro = '';
        $success = false;
        $tipo_equipamento_id = $tipo_id;

        // Obter o nome do tipo de equipamento
        $stmt = $pdo->prepare("SELECT nome FROM tipo_equipamento WHERE id = ?");
        $stmt->execute([$tipo_id]);
        $tipo_nome = $stmt->fetchColumn();

        if (!$tipo_nome) {
            echo "Tipo de equipamento inválido.";
            exit();
        }

        // Obter dados auxiliares
        $nextId = $pdo->query("SHOW TABLE STATUS LIKE 'radios'")->fetch(PDO::FETCH_ASSOC)['Auto_increment'];
        $estados = $pdo->query("SELECT id, nome FROM estados ORDER BY nome")->fetchAll(PDO::FETCH_ASSOC);
        $localizacoes = $pdo->query("SELECT id, nome FROM localizacoes ORDER BY nome")->fetchAll(PDO::FETCH_ASSOC);
        $seccoes = $pdo->query("SELECT id, nome FROM seccoes ORDER BY nome")->fetchAll(PDO::FETCH_ASSOC);
        $marcas = self::getMarcasPorTipoId($tipo_id);    // Atualiza esta função se necessário
        $modelos = self::getModelosPorTipoId($tipo_id);  // Atualiza esta função se necessário

        // POST
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // Verificar duplicado por número de série
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM radios WHERE numero_serie = ?");
            $stmt->execute([$_POST['numero_serie']]);
            $existe = $stmt->fetchColumn();

            if ($existe > 0) {
                echo "<p style='color:red;font-weight:bold;'>❌ Já existe um rádio com este número de série!</p>";
                exit();
            }

            // Inserir rádio
            $stmt = $pdo->prepare("INSERT INTO radios (
            numero_imobilizado, issis, numero_serie, alias, marca_id, modelo_id, tipo,
            localizacao_id, secao_id, utilizador, estado_id, data_entrega_equip, data_aquisicao,
            garantia, data_registo, observacoes, tipo_equipamento_id
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

            $stmt->execute([
                $_POST['numero_imobilizado'] ?: null,
                $_POST['issis'],
                $_POST['numero_serie'],
                $_POST['alias'],
                $_POST['marca_id'],
                $_POST['modelo_id'],
                $_POST['tipo'],
                $_POST['localizacao_id'],
                $_POST['secao_id'],
                $_POST['utilizador'],
                $_POST['estado_id'],
                $_POST['data_entrega_equip'] ?: null,
                $_POST['data_aquisicao'] ?: null,
                $_POST['garantia'] ?: null,
                date('Y-m-d'), // data_registo
                $_POST['observacoes'],
                $tipo_equipamento_id
            ]);

            header('Location: ../radios/index.php');
            exit();
        }

        // Guardar submissão para debug se necessário
        file_put_contents('debug_post.log', print_r($_POST, true));

        // Incluir a view
        include '../views/radios/adicionar_radio.php';
    }

    public static function pesquisarRadio()
    {
        global $pdo;

        // Receber o tipo de equipamento via GET
        $tipo_id = isset($_GET['tipo_equipamento_id']) ? $_GET['tipo_equipamento_id'] : '';

        // Filtros via POST
        $filtro = isset($_POST['tipo']) ? $_POST['tipo'] : '';
        $termo = isset($_POST['termo']) ? trim($_POST['termo']) : '';

        // Query base
        $sql = "
        SELECT r.*, 
               l.nome AS nome_localizacao,
               m.nome AS nome_marca,
               mo.nome AS nome_modelo
        FROM radios r
        LEFT JOIN localizacoes l ON r.localizacao_id = l.id
        LEFT JOIN marca m ON r.marca_id = m.id
        LEFT JOIN modelo mo ON r.modelo_id = mo.id
        WHERE 1
    ";

        $params = [];

        // Filtro por tipo de equipamento (GET)
        if (!empty($tipo_id) && is_numeric($tipo_id)) {
            $sql .= " AND r.tipo_equipamento_id = ?";
            $params[] = $tipo_id;
        }

        // Campos válidos para pesquisa (POST)
        $filtros_validos = ['id', 'numero_serie', 'issis', 'numero_imobilizado'];

        if (in_array($filtro, $filtros_validos) && !empty($termo)) {
            if (in_array($filtro, ['id', 'issis', 'numero_serie'])) {
                $sql .= " AND r.$filtro = ?";
                $params[] = $termo;
            } elseif ($filtro === 'localizacao') {
                $sql .= " AND l.nome LIKE ? COLLATE utf8mb4_general_ci";
                $params[] = "%$termo%";
            } else {
                // Fallback para LIKE (por exemplo, numero_imobilizado)
                $sql .= " AND r.$filtro LIKE ?";
                $params[] = "%$termo%";
            }
        }

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $resultados = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Incluir a view com os resultados
        include '../views/radios/pesquisar_radio.php';
    }


    public static function modificarRadio($id)
    {
        global $pdo;

        // Obter o rádio atual
        $stmt = $pdo->prepare("
        SELECT r.*,
            l.nome AS nome_localizacao,
            m.nome AS nome_marca,
            mo.nome AS nome_modelo,
            te.nome AS nome_tipo
         FROM radios r
         LEFT JOIN localizacoes l ON r.localizacao_id = l.id
         LEFT JOIN marca m ON r.marca_id = m.id
         LEFT JOIN modelo mo ON r.modelo_id = mo.id
         LEFT JOIN tipo_equipamento te ON r.tipo_equipamento_id = te.id
         WHERE r.id = ?
         ");

        $stmt->execute([$id]);
        $radio = $stmt->fetch(PDO::FETCH_ASSOC);

        // Obter dados auxiliares
        $estados = $pdo->query("SELECT id, nome FROM estados ORDER BY nome")->fetchAll(PDO::FETCH_ASSOC);
        $localizacoes = $pdo->query("SELECT id, nome FROM localizacoes ORDER BY nome")->fetchAll(PDO::FETCH_ASSOC);
        $seccoes = $pdo->query("SELECT id, nome FROM seccoes ORDER BY nome")->fetchAll(PDO::FETCH_ASSOC);
        $marcas = self::getMarcasPorTipoId($radio['tipo_equipamento_id']);
        $modelos = self::getModelosPorTipoId($radio['tipo_equipamento_id']);

        if (!$radio) {
            echo "Rádio não encontrado.";
            exit();
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $stmt = $pdo->prepare("UPDATE radios SET
            numero_imobilizado = ?, issis = ?, numero_serie = ?, alias = ?, marca_id = ?, modelo_id = ?, tipo = ?,
            localizacao_id = ?, secao_id = ?, utilizador = ?, estado_id = ?, data_entrega_equip = ?, data_aquisicao = ?,
            garantia = ?, observacoes = ?
            WHERE id = ?");

            $stmt->execute([
                $_POST['numero_imobilizado'],
                $_POST['issis'],
                $_POST['numero_serie'],
                $_POST['alias'],
                $_POST['marca_id'],
                $_POST['modelo_id'],
                $_POST['tipo'],
                $_POST['localizacao_id'],
                $_POST['secao_id'],
                $_POST['utilizador'],
                $_POST['estado_id'],
                $_POST['data_entrega_equip'] ?: null,
                $_POST['data_aquisicao'] ?: null,
                $_POST['garantia'] ?: null,
                $_POST['observacoes'],
                $id
            ]);

            $_SESSION['mensagem_sucesso'] = "✅ Rádios modificado com sucesso!";
            header("Location: modificar.php?id=$id");
            exit();
        }

        // Incluir a view
        include '../views/radios/modificar_radio.php';
    }

    public static function listarRadios()
    {
        global $pdo;

        $estadosList = $pdo->query("SELECT id, nome FROM estados ORDER BY nome")->fetchAll(PDO::FETCH_ASSOC);

        $estadoSelecionado = isset($_GET['estado']) ? $_GET['estado'] : 'Todos';
        $radios = [];

        try {
            $queryBase = "
            SELECT 
                r.id, r.numero_imobilizado, r.issis, r.numero_serie, r.localizacao_id, r.estado_id,
                l.nome AS localizacao,
                e.nome AS estado
            FROM radios r
            LEFT JOIN localizacoes l ON r.localizacao_id = l.id
            LEFT JOIN estados e ON r.estado_id = e.id
        ";

            if ($estadoSelecionado === 'Todos') {
                $query = $queryBase . " ORDER BY l.nome";
                $stmt = $pdo->query($query);
            } else {
                $query = $queryBase . " WHERE r.estado_id = ? ORDER BY l.nome";
                $stmt = $pdo->prepare($query);
                $stmt->execute([$estadoSelecionado]);
            }

            $radios = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            echo "<h3 style='color:red;'>Erro: " . $e->getMessage() . "</h3>";
            exit();
        }

        // Chama a view
        include '../views/radios/listar_radio.php';
    }
    public static function exportarCSV()
    {
        global $pdo;

        $estadoSelecionado = isset($_GET['estado']) ? $_GET['estado'] : 'Ativo';


        try {
            if ($estadoSelecionado === 'Todos') {
                $query = "
                SELECT r.id, r.numero_imobilizado, r.issis, r.numero_serie, 
                       l.nome AS localizacao, e.nome AS estado
                FROM radios r
                LEFT JOIN localizacoes l ON r.localizacao_id = l.id
                LEFT JOIN estados e ON r.estado_id = e.id
                ORDER BY l.nome
            ";
                $stmt = $pdo->query($query);
            } else {
                $query = "
                SELECT r.id, r.numero_imobilizado, r.issis, r.numero_serie, 
                       l.nome AS localizacao, e.nome AS estado
                FROM radios r
                LEFT JOIN localizacoes l ON r.localizacao_id = l.id
                LEFT JOIN estados e ON r.estado_id = e.id
                WHERE e.nome = ?
                ORDER BY l.nome
            ";
                $stmt = $pdo->prepare($query);
                $stmt->execute([$estadoSelecionado]);
            }

            $registos = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Cabeçalhos CSV
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename=radios_exportados.csv');

            $output = fopen('php://output', 'w');

            // Cabeçalho da tabela
            fputcsv($output, ['ID', 'Nº Imobilizado', 'ISSIS', 'Nº Série', 'Localização', 'Estado'], ';', '"');

            // Escrever linhas
            foreach ($registos as $r) {
                fputcsv($output, [
                    $r['id'],
                    $r['numero_imobilizado'],
                    $r['issis'],
                    $r['numero_serie'],
                    $r['localizacao'],
                    $r['estado']
                ], ';', '"');
            }

            fclose($output);
            exit();
        } catch (Exception $e) {
            echo "<h3 style='color:red;'>Erro ao exportar CSV: " . $e->getMessage() . "</h3>";
            exit();
        }
    }
    public static function getMarcasPorTipoId($tipo_id)
    {
        global $pdo;
        $stmt = $pdo->prepare("SELECT id, nome FROM marca WHERE tipo_equipamento_id = ? ORDER BY nome");
        $stmt->execute([$tipo_id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function getModelosPorTipoId($tipo_id)
    {
        global $pdo;

        $stmt = $pdo->prepare("
        SELECT mo.id, mo.nome, mo.marca_id
        FROM modelo mo
        INNER JOIN marca ma ON mo.marca_id = ma.id
        WHERE ma.tipo_equipamento_id = ?
        ORDER BY mo.nome
    ");
        $stmt->execute([$tipo_id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
