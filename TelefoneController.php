<?php
require_once __DIR__ . '/../config/conexao.php';

class TelefoneController
{
    public static function adicionarTelefone($tipo_id)
    {
        global $pdo;
        $erro = '';
        $success = false;
        $tipo_equipamento_id = $tipo_id; // define a variável

        // Obter o nome do tipo de equipamento a partir do ID
        $stmt = $pdo->prepare("SELECT nome FROM tipo_equipamento WHERE id = ?");
        $stmt->execute(array($tipo_id));
        $tipo_nome = $stmt->fetchColumn();
        if (!$tipo_nome) {
            echo "Tipo de equipamento inválido.";
            exit();
        }

        // Carregar dados auxiliares
        $nextId = $pdo->query("SHOW TABLE STATUS LIKE 'telefones'")->fetch(PDO::FETCH_ASSOC)['Auto_increment'];
        $estados = $pdo->query("SELECT id, nome FROM estados ORDER BY nome")->fetchAll(PDO::FETCH_ASSOC);
        $localizacoes = $pdo->query("SELECT id, nome FROM localizacoes ORDER BY nome")->fetchAll(PDO::FETCH_ASSOC);
        $seccoes = $pdo->query("SELECT id, nome FROM seccoes ORDER BY nome")->fetchAll(PDO::FETCH_ASSOC);
        $marcas = self::getMarcasPorTipoId($tipo_id);    // Atualiza esta função se necessário
        $modelos = self::getModelosPorTipoId($tipo_id);  // Atualiza esta função se necessário

        // POST
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // Verificar duplicado por número de série
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM telefones WHERE numero_serie = ?");
            $stmt->execute([$_POST['numero_serie']]);
            $existe = $stmt->fetchColumn();

            if ($existe > 0) {
                echo "<p style='color:red;font-weight:bold;'>❌ Já existe um telefone com este número de série!</p>";
                exit();
            }

            $stmt = $pdo->prepare("INSERT INTO telefones (
                numero_imobilizado, marca_id, modelo_id, numero_serie, mac_address, ip_atribuido, extensao,
                ddi, utilizador, data_entrega_equip, data_aquisicao, garantia, data_registo,
                observacoes, localizacao_id, secao_id, estado_id, tipo_equipamento_id
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

            $stmt->execute([
                $_POST['numero_imobilizado'],
                $_POST['marca_id'],
                $_POST['modelo_id'],
                $_POST['numero_serie'],
                $_POST['mac_address'],
                $_POST['ip_atribuido'],
                $_POST['extensao'],
                $_POST['ddi'],
                $_POST['utilizador'],
                $_POST['data_entrega_equip'] ?: null,
                $_POST['data_aquisicao'] ?: null,
                $_POST['garantia'] ?: null,
                date('Y-m-d'),
                $_POST['observacoes'],
                $_POST['localizacao_id'],
                $_POST['secao_id'],
                $_POST['estado_id'],
                $tipo_equipamento_id
            ]);

            $_SESSION['mensagem_sucesso'] = "✅ Telefone VOIP adicionado com sucesso!";
            header("Location: adicionar.php");
            exit();
        }


        include '../views/telefones/adicionar_telefone.php';
    }

    public static function getNextId()
    {
        global $pdo;
        $status = $pdo->query("SHOW TABLE STATUS LIKE 'telefones'")->fetch(PDO::FETCH_ASSOC);
        return $status ? $status['Auto_increment'] : null;
    }

    public static function pesquisarTelefone()
    {
        global $pdo;

        $tipo_id = isset($_GET['tipo_equipamento_id']) ? $_GET['tipo_equipamento_id'] : '';
        $filtro = isset($_POST['tipo']) ? $_POST['tipo'] : '';
        $termo  = isset($_POST['termo']) ? trim($_POST['termo']) : '';

        $sql = "
        SELECT t.*, 
               l.nome AS nome_localizacao,
               m.nome AS nome_marca,
               mo.nome AS nome_modelo,
               e.nome AS nome_estado
        FROM telefones t
        LEFT JOIN localizacoes l ON t.localizacao_id = l.id
        LEFT JOIN marca m ON t.marca_id = m.id
        LEFT JOIN modelo mo ON t.modelo_id = mo.id
        LEFT JOIN estados e ON t.estado_id = e.id
        WHERE 1 = 1
    ";

        $params = array();

        if (!empty($tipo_id) && is_numeric($tipo_id)) {
            $sql .= " AND t.tipo_equipamento_id = ?";
            $params[] = $tipo_id;
        }

        $filtros_validos = array('id', 'numero_serie', 'numero_imobilizado', 'mac_address', 'ip_atribuido', 'extensao', 'ddi', 'localizacao', 'estado_id');

        if (in_array($filtro, $filtros_validos) && !empty($termo)) {
            if (($filtro === 'id' || $filtro === 'estado_id') && is_numeric($termo)) {
                $sql .= " AND t." . $filtro . " = ?";
                $params[] = $termo;
            } elseif ($filtro === 'localizacao') {
                $sql .= " AND l.nome LIKE ? COLLATE utf8mb4_general_ci";
                $params[] = "%" . $termo . "%";
            } else {
                $sql .= " AND t." . $filtro . " LIKE ?";
                $params[] = "%" . $termo . "%";
            }
        }

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $resultados = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if ($filtro === 'id' && count($resultados) === 1) {
            header("Location: modificar.php?id=" . $resultados[0]['id']);
            exit();
        }

        include '../views/telefones/pesquisar_telefone.php';
    }

    public static function modificarTelefone($id)
    {
        global $pdo;

        // Buscar dados do telefone
        $stmt = $pdo->prepare("
        SELECT t.*,
            l.nome AS nome_localizacao,
            m.nome AS nome_marca,
            mo.nome AS nome_modelo,
            te.nome AS nome_tipo
         FROM telefones t
         LEFT JOIN localizacoes l ON t.localizacao_id = l.id
         LEFT JOIN marca m ON t.marca_id = m.id
         LEFT JOIN modelo mo ON t.modelo_id = mo.id
         LEFT JOIN tipo_equipamento te ON t.tipo_equipamento_id = te.id
        WHERE t.id = ?
        ");

        $stmt->execute([$id]);
        $telefone = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$telefone) {
            echo "Telefone não encontrado.";
            return;
        }

        $estados = $pdo->query("SELECT id, nome FROM estados ORDER BY nome")->fetchAll(PDO::FETCH_ASSOC);
        $localizacoes = $pdo->query("SELECT id, nome FROM localizacoes ORDER BY nome")->fetchAll(PDO::FETCH_ASSOC);
        $seccoes = $pdo->query("SELECT id, nome FROM seccoes ORDER BY nome")->fetchAll(PDO::FETCH_ASSOC);
        $marcas = self::getMarcasPorTipoId($telefone['tipo_equipamento_id']);
        $modelos = self::getModelosPorTipoId($telefone['tipo_equipamento_id']);

        // Se foi submetido o formulário (POST), faz o update
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $stmt = $pdo->prepare("UPDATE telefones SET
            numero_imobilizado = ?, marca_id = ?, modelo_id = ?, numero_serie = ?, mac_address = ?,
            ip_atribuido = ?, extensao = ?, ddi = ?, utilizador = ?, data_entrega_equip = ?,
            data_aquisicao = ?, garantia = ?, observacoes = ?, localizacao_id = ?, secao_id = ?, estado_id = ?
            WHERE id = ?
        ");

            $stmt->execute([
                isset($_POST['numero_imobilizado']) ? $_POST['numero_imobilizado'] : null,
                isset($_POST['marca_id']) ? $_POST['marca_id'] : null,
                isset($_POST['modelo_id']) ? $_POST['modelo_id'] : null,
                isset($_POST['numero_serie']) ? $_POST['numero_serie'] : null,
                isset($_POST['mac_address']) ? $_POST['mac_address'] : null,
                isset($_POST['ip_atribuido']) ? $_POST['ip_atribuido'] : null,
                isset($_POST['extensao']) ? $_POST['extensao'] : null,
                isset($_POST['ddi']) ? $_POST['ddi'] : null,
                isset($_POST['utilizador']) ? $_POST['utilizador'] : null,
                isset($_POST['data_entrega_equip']) ? $_POST['data_entrega_equip'] : null,
                isset($_POST['data_aquisicao']) ? $_POST['data_aquisicao'] : null,
                isset($_POST['garantia']) ? $_POST['garantia'] : null,
                isset($_POST['observacoes']) ? $_POST['observacoes'] : null,
                isset($_POST['localizacao_id']) ? $_POST['localizacao_id'] : null,
                isset($_POST['secao_id']) ? $_POST['secao_id'] : null,
                isset($_POST['estado_id']) ? $_POST['estado_id'] : null,
                $id
            ]);


            $_SESSION['mensagem_sucesso'] = "✅ Telefone modificado com sucesso!";
            header("Location: modificar.php?id=$id");
            exit();
        }



        include '../views/telefones/modificar_telefones.php';
    }

    public static function listarTelefones()
    {
        global $pdo;

        $estadosList = $pdo->query("SELECT id, nome FROM estados ORDER BY nome")->fetchAll(PDO::FETCH_ASSOC);

        $estadoSelecionado = isset($_GET['estado']) ? $_GET['estado'] : 'Todos';
        $telefones = [];


        try {
            if ($estadoSelecionado === 'Todos') {
                $query = "
                SELECT t.*, 
                    l.nome AS localizacao, 
                    e.nome AS estado, 
                    s.nome AS secao,
                    m.nome AS marca,
                    mo.nome AS modelo
                FROM telefones t
                LEFT JOIN localizacoes l ON t.localizacao_id = l.id
                LEFT JOIN estados e ON t.estado_id = e.id
                LEFT JOIN seccoes s ON t.secao_id = s.id
                LEFT JOIN marca m ON t.marca_id = m.id
                LEFT JOIN modelo mo ON t.modelo_id = mo.id
                ORDER BY l.nome
            ";
                $stmt = $pdo->query($query);
            } else {
                $query = "
                SELECT t.*, 
                l.nome AS localizacao, 
                e.nome AS estado, 
                s.nome AS secao,
                m.nome AS marca,
                mo.nome AS modelo
                FROM telefones t
                LEFT JOIN localizacoes l ON t.localizacao_id = l.id
                LEFT JOIN estados e ON t.estado_id = e.id
                LEFT JOIN seccoes s ON t.secao_id = s.id
                LEFT JOIN marca m ON t.marca_id = m.id
                LEFT JOIN modelo mo ON t.modelo_id = mo.id
                WHERE t.estado_id = ?
                ORDER BY l.nome
            ";
                $stmt = $pdo->prepare($query);
                $stmt->execute([$estadoSelecionado]);
            }

            $telefones = $stmt->fetchAll();
        } catch (Exception $e) {
            echo "<h3 style='color:red;'>Erro: " . $e->getMessage() . "</h3>";
            exit();
        }
        // Chama a view, com as variáveis que ela precisa
        include __DIR__ . '/../views/telefones/listar_telefones.php';
    }

    public static function exportarCSV()
    {
        global $pdo;

        $estadoSelecionado = isset($_GET['estado']) ? $_GET['estado'] : 'Ativo';


        try {
            if ($estadoSelecionado === 'Todos') {
                $query = "
                SELECT r.id, r.numero_imobilizado, r.marca_id, r.modelo_id, r.numero_serie, r.mac_address, 
                r.ip_atribuido, r.extensao, r.ddi, r.utilizador, r.data_entrega_equip, r.data_aquisicao, r.garantia, r.observacoes, 
                       l.nome AS localizacao, e.nome AS estado
                FROM telefones r
                LEFT JOIN localizacoes l ON r.localizacao_id = l.id
                LEFT JOIN estados e ON r.estado_id = e.id
                ORDER BY l.nome
            ";
                $stmt = $pdo->query($query);
            } else {
                $query = "
                SELECT r.id, r.numero_imobilizado, r.marca_id, r.modelo_id, r.numero_serie, r.mac_address, 
                r.ip_atribuido, r.extensao, r.ddi, r.utilizador, r.data_entrega_equip, r.data_aquisicao, r.garantia, r.observacoes, 
                       l.nome AS localizacao, e.nome AS estado
                FROM telefones r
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
            header('Content-Disposition: attachment; filename=telefones_exportados.csv');

            $output = fopen('php://output', 'w');

            // Cabeçalho da tabela
            fputcsv($output, ['ID', 'Nº Imobilizado', 'Marca', 'Modelo', 'Nº Série', 'MAC Address', 'IP Atribuído', 'Extensão', 'DDI', 'Utilizador', 'Data Entrega Equip', 'Data Aquisição', 'Garantia', 'Observações', 'Localização', 'Estado'], ';', '"');

            // Escrever linhas
            foreach ($registos as $r) {
                fputcsv($output, [
                    $r['id'],
                    $r['numero_imobilizado'],
                    $r['marca_id'],
                    $r['modelo_id'],
                    $r['numero_serie'],
                    $r['mac_address'],
                    $r['ip_atribuido'],
                    $r['extensao'],
                    $r['ddi'],
                    $r['utilizador'],
                    $r['data_entrega_equip'],
                    $r['data_aquisicao'],
                    $r['garantia'],
                    $r['observacoes'],
                    $r['issis'],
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
