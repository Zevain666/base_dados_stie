<?php
require_once __DIR__ . '/../config/conexao.php';

class TelemovelController
{
    public static function adicionarTelemovel($tipo_id)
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
        // Obter o próximo ID
        $stmt = $pdo->query("SHOW TABLE STATUS LIKE 'telemoveis'");
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        $nextId = $row['Auto_increment'];
        // Obter os estados disponíveis
        $estados = $pdo->query("SELECT id, nome FROM estados ORDER BY nome")->fetchAll(PDO::FETCH_ASSOC);
        // Obter as funções disponíveis
        $funcoes = $pdo->query("SELECT id, nome FROM funcoes ORDER BY nome")->fetchAll(PDO::FETCH_ASSOC);
        // Obter cartões de telemóvel em stock
        $cartoes = $pdo->query("SELECT id, numero, operadora 
                        FROM cartoes 
                        WHERE estado_id = 2 AND tipo = 'Telemóvel' 
                        ORDER BY numero")->fetchAll();
        $localizacoes = $pdo->query("SELECT id, nome FROM localizacoes ORDER BY nome")->fetchAll(PDO::FETCH_ASSOC);

        file_put_contents('debug_post.log', print_r($_POST, true));

        // Verificar duplicados por IMEI ou Nº de Série


        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM telemoveis WHERE numero_serie = ? OR imei = ?");
            $stmt->execute([$_POST['numero_serie'], $_POST['imei']]);
            $existe = $stmt->fetchColumn();

            if ($existe > 0) {
                echo "<p style='color:red;font-weight:bold;'>❌ Já existe um telemóvel com este número de série ou IMEI!</p>";
                exit();
            }
            // 1. Inserir telemóvel
            $stmt = $pdo->prepare("INSERT INTO telemoveis (
    numero_imobilizado, numero_serie, imei, marca_id, modelo_id, estado_id,
    localizacao_id, funcao_id, data_entrada, garantia, data_entrega_equip, observacoes, tipo_equipamento_id
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");


            $stmt->execute([
                $_POST['numero_imobilizado'] ?: null,
                $_POST['numero_serie'],
                $_POST['imei'],
                $_POST['marca_id'],
                $_POST['modelo_id'],
                $_POST['estado_id'],
                $_POST['localizacao_id'],
                $_POST['funcao_id'] ?: null,
                $_POST['data_entrada'] ?: null,
                $_POST['garantia'] ?: null,
                $_POST['data_entrega_equip'] ?: null,
                $_POST['observacoes'],
                $tipo_equipamento_id
            ]);

            $id_telemovel = $pdo->lastInsertId();

            // 2. Associar cartão (se selecionado)
            if (!empty($_POST['id_cartao'])) {
                $stmt = $pdo->prepare("INSERT INTO cartoes_telemoveis (id_telemovel, id_cartao, data_associacao) VALUES (?, ?, ?)");
                $stmt->execute([$id_telemovel, $_POST['id_cartao'], date('Y-m-d')]);

                $stmt = $pdo->prepare("SELECT id FROM estados WHERE nome = 'Ativo'");
                $stmt->execute();
                $id_estado_ativo = $stmt->fetchColumn();

                if ($id_estado_ativo) {
                    $stmt = $pdo->prepare("UPDATE cartoes SET estado_id = ? WHERE id = ?");
                    $stmt->execute([$id_estado_ativo, $_POST['id_cartao']]);
                } else {
                    die("❌ Erro: Estado 'Ativo' não encontrado.");
                }
            }

            // 3. Inserir acessórios
            if (!empty($_POST['acessorios'])) {
                foreach ($_POST['acessorios'] as $acc) {
                    if (!empty($acc['tipo'])) {
                        $stmt = $pdo->prepare("INSERT INTO acessorios_telemovel (id_telemovel, tipo, estado_id, observacoes) VALUES (?, ?, ?, ?)");
                        $stmt->execute([
                            $id_telemovel,
                            $acc['tipo'],
                            $acc['estado_id'],
                            $acc['observacoes']
                        ]);
                    }
                }
            }

            header('Location: index.php');
            exit();
        }
        // Carregar dados auxiliares
        $marcas = self::getMarcasPorTipoId($tipo_id);    // Atualiza esta função se necessário
        $modelos = self::getModelosPorTipoId($tipo_id);  // Atualiza esta função se necessário


        include '../views/telemoveis/adicionar_telemoveis.php';
    }
    public static function pesquisarTelemovel()
    {
        global $pdo;

        // Receber o tipo de equipamento via GET
        $tipo_id = isset($_GET['tipo_equipamento_id']) ? $_GET['tipo_equipamento_id'] : '';

        // Filtros via POST
        $filtro = isset($_POST['tipo']) ? $_POST['tipo'] : '';
        $termo = isset($_POST['termo']) ? trim($_POST['termo']) : '';

        // Query base
        $sql = "
        SELECT t.*, 
               f.nome AS nome_funcao,
               l.nome AS nome_localizacao,
               m.nome AS nome_marca,
               mo.nome AS nome_modelo
        FROM telemoveis t
        LEFT JOIN funcoes f ON t.funcao_id = f.id
        LEFT JOIN localizacoes l ON t.localizacao_id = l.id
        LEFT JOIN marca m ON t.marca_id = m.id
        LEFT JOIN modelo mo ON t.modelo_id = mo.id
        WHERE 1
    ";

        $params = [];

        // Filtro por tipo (GET)
        if (!empty($tipo_id) && is_numeric($tipo_id)) {
            $sql .= " AND t.tipo_equipamento_id = ?";
            $params[] = $tipo_id;
        }

        // Campos válidos para pesquisa (POST)
        $filtros_validos = ['id', 'imei', 'numero_serie', 'numero_imobilizado'];

        if (in_array($filtro, $filtros_validos) && !empty($termo)) {
            if (in_array($filtro, ['id', 'imei', 'numero_serie'])) {
                $sql .= " AND t.$filtro = ?";
                $params[] = $termo;
            } elseif ($filtro === 'localizacao') {
                $sql .= " AND l.nome LIKE ? COLLATE utf8mb4_general_ci";
                $params[] = "%$termo%";
            } elseif ($filtro === 'funcao') {
                $sql .= " AND f.nome LIKE ? COLLATE utf8mb4_general_ci";
                $params[] = "%$termo%";
            } else {
                // Fallback para LIKE (por exemplo, numero_imobilizado)
                $sql .= " AND t.$filtro LIKE ?";
                $params[] = "%$termo%";
            }
        }

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $resultados = $stmt->fetchAll(PDO::FETCH_ASSOC);

        include '../views/telemoveis/pesquisar_telemoveis.php';
    }
    public static function modificarTelemovel($id)
    {
        global $pdo;

        // Obter dados do telemóvel
        $stmt = $pdo->prepare("
        SELECT t.*,
                f.nome AS nome_funcao,
                l.nome AS nome_localizacao,
                m.nome AS nome_marca,
                mo.nome AS nome_modelo,
                te.nome AS nome_tipo
            FROM telemoveis t 
            LEFT JOIN funcoes f ON t.funcao_id = f.id 
            LEFT JOIN localizacoes l ON t.localizacao_id = l.id
            LEFT JOIN marca m ON t.marca_id = m.id
            LEFT JOIN modelo mo ON t.modelo_id = mo.id
            LEFT JOIN tipo_equipamento te ON t.tipo_equipamento_id = te.id
            WHERE t.id = ?
       ");
        $stmt->execute([$id]);
        $telemovel = $stmt->fetch(PDO::FETCH_ASSOC);
        $estados = $pdo->query("SELECT id, nome FROM estados ORDER BY nome")->fetchAll();
        $localizacoes = $pdo->query("SELECT id, nome FROM localizacoes ORDER BY nome")->fetchAll();
        $funcoes = $pdo->query("SELECT id, nome FROM funcoes ORDER BY nome")->fetchAll();
        $marcas = self::getMarcasPorTipoId($telemovel['tipo_equipamento_id']);
        $modelos = self::getModelosPorTipoId($telemovel['tipo_equipamento_id']);

        if (!$telemovel) {
            echo "Telemóvel não encontrado.";
            exit();
        }

        // Obter cartão atual associado
        $stmt = $pdo->prepare("SELECT c.id, c.numero, c.operadora FROM cartoes_telemoveis ct JOIN cartoes c ON ct.id_cartao = c.id WHERE ct.id_telemovel = ? AND ct.data_desassociacao IS NULL");
        $stmt->execute([$id]);
        $cartaoAtual = $stmt->fetch();

        if ($cartaoAtual) {
            $stmt = $pdo->prepare("SELECT id, numero, operadora FROM cartoes WHERE (estado_id = 1 AND tipo = 'Telemóvel') OR id = ? ORDER BY numero");
            $stmt->execute([$cartaoAtual['id']]);
            $cartoes = $stmt->fetchAll();
        } else {
            $cartoes = $pdo->query("SELECT id, numero, operadora FROM cartoes WHERE estado_id = 2 AND tipo = 'Telemóvel' ORDER BY numero")->fetchAll();
        }

        // Obter acessórios associados
        $stmt = $pdo->prepare("SELECT * FROM acessorios_telemovel WHERE id_telemovel = ?");
        $stmt->execute([$id]);
        $acessorios = $stmt->fetchAll();

        file_put_contents(__DIR__ . '/debug_modificar_post.log', print_r($_POST, true));
        file_put_contents(__DIR__ . '/log_teste.log', "Entrou no ficheiro modificar.php a " . date('Y-m-d H:i:s') . PHP_EOL, FILE_APPEND);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // Atualizar dados do telemóvel
            $stmt = $pdo->prepare("UPDATE telemoveis SET numero_imobilizado = ?, numero_serie = ?, imei = ?, marca_id = ?, modelo_id = ?, estado_id = ?, localizacao_id = ?, funcao_id = ?, data_entrada = ?, garantia = ?, data_entrega_equip = ?, observacoes = ? WHERE id = ?");
            $stmt->execute([
                $_POST['numero_imobilizado'] ?: null,
                $_POST['numero_serie'],
                $_POST['imei'],
                $_POST['marca_id'],
                $_POST['modelo_id'],
                $_POST['estado_id'],
                $_POST['localizacao_id'],
                $_POST['funcao_id'] ?: null,
                $_POST['data_entrada'] ?: null,
                $_POST['garantia'] ?: null,
                $_POST['data_entrega_equip'] ?: null,
                $_POST['observacoes'],
                $id
            ]);

            // Verificar troca de cartão
            $novo_cartao = $_POST['id_cartao'] ?: null;
            if ($cartaoAtual && $cartaoAtual['id'] != $novo_cartao) {
                $stmt = $pdo->prepare("UPDATE cartoes_telemoveis SET data_desassociacao = ? WHERE id_telemovel = ? AND data_desassociacao IS NULL");
                $stmt->execute([date('Y-m-d'), $id]);

                $stmt = $pdo->prepare("SELECT id FROM estados WHERE nome = 'Em Stock'");
                $stmt->execute();
                $id_estado_stock = $stmt->fetchColumn();

                $stmt = $pdo->prepare("UPDATE cartoes SET estado_id = ? WHERE id = ?");
                $stmt->execute([$id_estado_stock, $cartaoAtual['id']]);
            }

            if ($novo_cartao && (!$cartaoAtual || $novo_cartao != $cartaoAtual['id'])) {
                $stmt = $pdo->prepare("INSERT INTO cartoes_telemoveis (id_telemovel, id_cartao, data_associacao) VALUES (?, ?, ?)");
                $stmt->execute([$id, $novo_cartao, date('Y-m-d')]);

                $stmt = $pdo->prepare("SELECT id FROM estados WHERE nome = 'Ativo'");
                $stmt->execute();
                $id_estado_ativo = $stmt->fetchColumn();

                $stmt = $pdo->prepare("UPDATE cartoes SET estado_id = ? WHERE id = ?");
                $stmt->execute([$id_estado_ativo, $novo_cartao]);
            }

            // Atualizar acessórios existentes
            if (!empty($_POST['acessorios_existentes'])) {
                foreach ($_POST['acessorios_existentes'] as $acc_id => $acc) {
                    $stmt = $pdo->prepare("UPDATE acessorios_telemovel SET tipo = ?, estado_id = ?, observacoes = ? WHERE id = ?");
                    $stmt->execute([
                        $acc['tipo'],
                        $acc['estado_id'],
                        $acc['observacoes'],
                        $acc_id
                    ]);
                }
            }

            // Inserir novos acessórios
            if (!empty($_POST['acessorios_novos'])) {
                foreach ($_POST['acessorios_novos'] as $novo) {
                    if (!empty($novo['tipo']) && isset($novo['estado_id'])) {
                        $stmt = $pdo->prepare("INSERT INTO acessorios_telemovel (id_telemovel, tipo, estado_id, observacoes) VALUES (?, ?, ?, ?)");
                        $stmt->execute([
                            $id,
                            $novo['tipo'],
                            $novo['estado_id'],
                            $novo['observacoes']
                        ]);
                    }
                }
            }

            file_put_contents(__DIR__ . '/log_teste.log', "Recebeu POST com dados: " . print_r($_POST, true), FILE_APPEND);

            header("Location: modificar.php?id=$id");
            exit();
        }
        include '../views/telemoveis/modificar_telemoveis.php';
    }
    public static function listarTelemoveis()
    {
        global $pdo;
        $estadoSelecionado = isset($_GET['estado']) ? $_GET['estado'] : 'Ativo';
        $telemoveis = [];

        try {
            $sqlBase = "
    SELECT 
        t.id, t.imei, t.numero_serie, t.numero_imobilizado, e.nome AS estado, l.nome AS localizacao, f.nome AS funcao,
        
        c.numero AS numero_telemovel, 
        c.operadora,
        COALESCE(GROUP_CONCAT(DISTINCT a.tipo SEPARATOR ', '), '') AS acessorios
    FROM telemoveis t
    LEFT JOIN estados e ON t.estado_id = e.id
    LEFT JOIN cartoes_telemoveis ct ON t.id = ct.id_telemovel AND ct.data_desassociacao IS NULL
    LEFT JOIN cartoes c ON c.id = ct.id_cartao
    LEFT JOIN acessorios_telemovel a ON t.id = a.id_telemovel
    LEFT JOIN localizacoes l ON t.localizacao_id = l.id
    LEFT JOIN funcoes f ON t.funcao_id = f.id
    ";

            $sqlWhere = $estadoSelecionado === 'Todos' ? "" : "WHERE e.nome = ?";
            $sqlGroup = "GROUP BY t.id ORDER BY t.id DESC";

            $sql = "$sqlBase $sqlWhere $sqlGroup";

            if ($estadoSelecionado === 'Todos') {
                $stmt = $pdo->query($sql);
            } else {
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$estadoSelecionado]);
            }

            $telemoveis = $stmt->fetchAll();
        } catch (Exception $e) {
            echo "<h3 style='color:red;'>Erro: " . $e->getMessage() . "</h3>";
            exit();
        }
        include '../views/telemoveis/listar_telemoveis.php';
    }
    public static function exportarCSV()
    {
        global $pdo;
        $estadoSelecionado = isset($_GET['estado']) ? $_GET['estado'] : 'Ativo';

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=telemoveis_exportados.csv');

        $output = fopen('php://output', 'w');

        // Cabeçalho da tabela
        fputcsv($output, [
            'ID',
            'IMEI',
            'Nº Série',
            'Nº Imobilizado',
            'Estado',
            'Localização',
            'Função',
            'Cartão',
            'Operadora',
            'Acessórios'
        ], ';', '"');

        try {
            $sqlBase = "
        SELECT 
            t.id, t.imei, t.numero_serie, t.numero_imobilizado, t.estado,
            t.localizacao, t.funcao,
            c.numero AS numero_telemovel, 
            c.operadora,
            COALESCE(GROUP_CONCAT(DISTINCT a.tipo SEPARATOR ', '), '') AS acessorios
        FROM telemoveis t
        LEFT JOIN cartoes_telemoveis ct ON t.id = ct.id_telemovel AND ct.data_desassociacao IS NULL
        LEFT JOIN cartoes c ON c.id = ct.id_cartao
        LEFT JOIN acessorios_telemovel a ON t.id = a.id_telemovel
    ";

            $sqlWhere = $estadoSelecionado === 'Todos' ? "" : "WHERE t.estado = ?";
            $sqlGroup = "GROUP BY t.id ORDER BY t.id DESC";
            $sql = "$sqlBase $sqlWhere $sqlGroup";

            if ($estadoSelecionado === 'Todos') {
                $stmt = $pdo->query($sql);
            } else {
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$estadoSelecionado]);
            }

            $registos = $stmt->fetchAll();

            foreach ($registos as $t) {
                fputcsv($output, [
                    $t['id'],
                    $t['imei'],
                    $t['numero_serie'],
                    $t['numero_imobilizado'],
                    $t['estado'],
                    $t['localizacao'],
                    $t['funcao'],
                    isset($t['numero_telemovel']) ? $t['numero_telemovel'] : '',
                    isset($t['operadora']) ? $t['operadora'] : '',
                    isset($t['acessorios']) ? $t['acessorios'] : ''
                ], ';', '"');
            }
        } catch (Exception $e) {
            fputcsv($output, ['Erro ao exportar: ' . $e->getMessage()]);
        }

        fclose($output);
        exit();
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
