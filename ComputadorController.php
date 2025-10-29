<?php
// controllers/ComputadorController.php
require_once __DIR__ . '/../config/conexao.php';


class ComputadorController
{
    public static function adicionarComputador()
    {
        global $pdo;

        $erro = '';
        $success = false;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $dadosComputador = [
                'numero_imobilizado' => isset($_POST['numero_imobilizado']) ? $_POST['numero_imobilizado'] : '',
                'nomenclatura'       => isset($_POST['nomenclatura']) ? $_POST['nomenclatura'] : '',
                'tipo'               => isset($_POST['tipo']) ? $_POST['tipo'] : '',
                'marca_id'           => isset($_POST['marca_id']) ? $_POST['marca_id'] : '',
                'modelo_id'          => isset($_POST['modelo_id']) ? $_POST['modelo_id'] : '',
                'numero_serie'       => isset($_POST['numero_serie']) ? $_POST['numero_serie'] : '',
                'estado_id'          => 2,
                'data_aquisicao'     => isset($_POST['data_aquisicao']) ? $_POST['data_aquisicao'] : null,
                'garantia'           => isset($_POST['garantia']) ? $_POST['garantia'] : null,
                'observacoes'        => isset($_POST['observacoes']) ? $_POST['observacoes'] : '',

                // Fixos para Comando de Lisboa e STIE
                'localizacao_id'     => 1,
                'secao_id'           => 20
            ];

            try {
                $computadorId = self::inserirComputador($dadosComputador);

                // Aqui podes mais tarde chamar inserirDisco() e inserirRAM(), se quiseres
                self::inserirDiscos($computadorId);
                self::inserirRAM($computadorId);


                $_SESSION['mensagem_sucesso'] = "✅ Computador registado com sucesso (ID #$computadorId)";
                header('Location: adicionar.php');
                exit();
            } catch (Exception $e) {
                $erro = "Erro ao inserir computador: " . $e->getMessage();
            }
        }

        // Carregar dados auxiliares
        $nextId = self::getNextId();
        $estados = self::getEstados();
        $cartoes = self::getCartoesDados();
        $marcas = self::getMarcasComputadores();
        $modelos = self::getModelosComputadores();


        // Incluir a view
        include __DIR__ . '/../views/computadores/adicionar_computador.php';
    }

    public static function inserirDiscos($computadorId)
    {
        global $pdo;

        for ($i = 1; $i <= 2; $i++) {
            $tipo = isset($_POST["armazenamento_tipo_$i"]) ? trim($_POST["armazenamento_tipo_$i"]) : '';
            $capacidade = isset($_POST["armazenamento_capacidade_$i"]) && $_POST["armazenamento_capacidade_$i"] !== ''
                ? trim($_POST["armazenamento_capacidade_$i"])
                : null;
            $observacoes = isset($_POST["armazenamento_observacoes_$i"]) ? trim($_POST["armazenamento_observacoes_$i"]) : '';
            $estado_id = isset($_POST["armazenamento_estado_id_$i"]) ? $_POST["armazenamento_estado_id_$i"] : null;

            // Só insere se houver pelo menos tipo ou capacidade preenchido
            if ($tipo !== '' || $capacidade !== null) {
                $stmt = $pdo->prepare("
            INSERT INTO discos (computador_id, tipo, capacidade_gb, observacoes, estado_id)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
                $stmt->execute([
                    $computadorId,
                    $tipo,
                    $capacidade,
                    $observacoes,
                    $estado_id
                ]);
            }
        }
        // Discos já existentes
        if (!empty($_POST['discos_existentes'])) {
            foreach ($_POST['discos_existentes'] as $idDisco) {
                $stmt = $pdo->prepare("UPDATE discos SET computador_id = ?, estado_id = 1 WHERE id = ?");
                $stmt->execute([$computadorId, $idDisco]);
            }
        }
    }

    public static function inserirRAM($computadorId)
    {
        global $pdo;

        for ($i = 1; $i <= 2; $i++) {
            $capacidade = isset($_POST["memoria_capacidade_$i"]) && $_POST["memoria_capacidade_$i"] !== ''
                ? trim($_POST["memoria_capacidade_$i"])
                : null;
            $tipo = isset($_POST["memoria_tipo_$i"]) ? trim($_POST["memoria_tipo_$i"]) : '';
            $velocidade = isset($_POST["memoria_velocidade_$i"]) && $_POST["memoria_velocidade_$i"] !== ''
                ? trim($_POST["memoria_velocidade_$i"])
                : null;
            $observacoes = isset($_POST["memoria_observacoes_$i"]) ? trim($_POST["memoria_observacoes_$i"]) : '';
            $estado_id = isset($_POST["memoria_estado_id_$i"]) ? $_POST["memoria_estado_id_$i"] : null;

            // Só insere se houver pelo menos capacidade ou tipo ou velocidade preenchido
            if ($capacidade !== null || $tipo !== '' || $velocidade !== null) {
                $stmt = $pdo->prepare("
            INSERT INTO ram_modulos (computador_id, capacidade_gb, tipo, velocidade_mhz, observacoes, estado_id)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
                $stmt->execute([
                    $computadorId,
                    $capacidade,
                    $tipo,
                    $velocidade,
                    $observacoes,
                    $estado_id
                ]);
            }
        }
        // RAMs já existentes
        if (!empty($_POST['rams_existentes'])) {
            foreach ($_POST['rams_existentes'] as $idRAM) {
                $stmt = $pdo->prepare("UPDATE ram_modulos SET computador_id = ?, estado_id = 1 WHERE id = ?");
                $stmt->execute([$computadorId, $idRAM]);
            }
        }
    }

    public static function getNextId()
    {
        global $pdo;
        $status = $pdo->query("SHOW TABLE STATUS LIKE 'computadores'")->fetch(PDO::FETCH_ASSOC);
        return $status ? $status['Auto_increment'] : null;
    }

    public static function getMarcasComputadores()
    {
        global $pdo;
        // Tipo 4 = Computador
        return $pdo->query("SELECT id, nome FROM marca WHERE tipo_equipamento_id = 4 ORDER BY nome")->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function getModelosComputadores()
    {
        global $pdo;

        return $pdo->query("
        SELECT modelo.id, modelo.nome, modelo.marca_id
        FROM modelo
        INNER JOIN marca ON modelo.marca_id = marca.id
        WHERE marca.tipo_equipamento_id = 4
        ORDER BY modelo.nome
    ")->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function getEstados()
    {
        global $pdo;
        return $pdo->query("SELECT id, nome FROM estados ORDER BY nome")->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function getCartoesDados()
    {
        global $pdo;
        return $pdo->query("
            SELECT c.id, c.numero, c.operadora, c.observacoes
            FROM cartoes c
            JOIN estados e ON c.estado_id = e.id
            WHERE c.tipo = 'Dados' AND e.nome = 'Em stock'
            ORDER BY c.numero
        ")->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function inserirComputador($dadosComputador)
    {
        global $pdo;

        $stmt = $pdo->prepare("
            INSERT INTO computadores 
            (numero_imobilizado, nomenclatura, tipo, marca_id, modelo_id, numero_serie, estado_id, data_aquisicao, garantia, observacoes, localizacao_id, secao_id)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");

        $stmt->execute([
            $dadosComputador['numero_imobilizado'],
            $dadosComputador['nomenclatura'],
            $dadosComputador['tipo'],
            $dadosComputador['marca_id'],
            $dadosComputador['modelo_id'],
            $dadosComputador['numero_serie'],
            $dadosComputador['estado_id'],
            $dadosComputador['data_aquisicao'],
            $dadosComputador['garantia'],
            $dadosComputador['observacoes'],
            $dadosComputador['localizacao_id'],
            $dadosComputador['secao_id']
        ]);

        return $pdo->lastInsertId();
    }

    public static function modificarComputador($id)
    {
        global $pdo;

        // Buscar dados atuais do computador
        $stmt = $pdo->prepare("SELECT * FROM computadores WHERE id = ?");
        $stmt->execute([$id]);
        $computador = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$computador) {
            echo "Computador não encontrado.";
            exit();
        }

        // Se o formulário for submetido
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $stmt = $pdo->prepare("UPDATE computadores SET
                numero_imobilizado = ?,
                nomenclatura = ?,
                tipo = ?,
                marca_id = ?,
                modelo_id = ?,
                numero_serie = ?,
                estado_id = ?,
                data_aquisicao = ?,
                garantia = ?,
                observacoes = ?
                WHERE id = ?
            ");

            $stmt->execute([
                $_POST['numero_imobilizado'],
                $_POST['nomenclatura'],
                $_POST['tipo'],
                $_POST['marca_id'],
                $_POST['modelo_id'],
                $_POST['numero_serie'],
                $_POST['estado_id'],
                $_POST['data_aquisicao'],
                $_POST['garantia'],
                $_POST['observacoes'],
                $id
            ]);


            //Apresentar mensagem de sucesso no pesquisar.php
            $_SESSION['mensagem_sucesso'] = "✅ Computador modificado com sucesso (ID #$id)";
            header('Location: pesquisar.php');
            exit();
        }

        // Obter dados auxiliares
        $estados = $pdo->query("SELECT id, nome FROM estados ORDER BY nome")->fetchAll(PDO::FETCH_ASSOC);
        $cartoes = $pdo->query("SELECT id, numero FROM cartoes ORDER BY numero")->fetchAll(PDO::FETCH_ASSOC);
        // Carregar marcas do tipo "Computador" (tipo_equipamento_id = 4)
        $marcas = $pdo->query("SELECT id, nome FROM marca WHERE tipo_equipamento_id = 4 ORDER BY nome")->fetchAll(PDO::FETCH_ASSOC);

        // Carregar todos os modelos (serão filtrados no JS por marca)
        $modelos = $pdo->query("SELECT id, nome, marca_id FROM modelo ORDER BY nome")->fetchAll(PDO::FETCH_ASSOC);
        // Buscar discos associados
        $stmt = $pdo->prepare("SELECT * FROM discos WHERE computador_id = ?");
        $stmt->execute([$id]);
        $discos = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Buscar RAMs associadas
        $stmt = $pdo->prepare("SELECT * FROM ram_modulos WHERE computador_id = ?");
        $stmt->execute([$id]);
        $ram_modulos = $stmt->fetchAll(PDO::FETCH_ASSOC);


        // Incluir a view
        include __DIR__ . '/../views/computadores/modificar_computador.php';
    }
    public static function getCartoesPorComputador($pdo)
    {
        $cartoes = $pdo->query("
        SELECT cc.computador_id, c.numero
        FROM cartoes_computador cc
        JOIN cartoes c ON cc.cartao_id = c.id
        WHERE cc.data_desassociacao IS NULL
    ")->fetchAll(PDO::FETCH_ASSOC);

        $resultado = [];
        foreach ($cartoes as $c) {
            $resultado[$c['computador_id']] = $c['numero'];
        }

        return $resultado;
    }

    public static function getPostosPorComputador($pdo)
    {
        return $pdo->query("
        SELECT p.computador_id, l.nome AS localizacao, s.nome AS secao, p.utilizador
        FROM postos_trabalho p
        LEFT JOIN localizacoes l ON p.localizacao_id = l.id
        LEFT JOIN seccoes s ON p.secao_id = s.id
    ")->fetchAll(PDO::FETCH_UNIQUE | PDO::FETCH_ASSOC);
    }

    public static function listarEquipamentos()
    {
        global $pdo;

        $resultados = [];
        $erro = '';
        $termo = '';
        $tipo = 'numero_imobilizado';

        $estadoSelecionado = (isset($_GET['estado']) && ctype_digit($_GET['estado'])) ? (int)$_GET['estado'] : null;
        $localizacaoSelecionada = (isset($_GET['localizacao']) && ctype_digit($_GET['localizacao'])) ? (int)$_GET['localizacao'] : null;
        $tipoEquipamento = isset($_GET['tipoEquipamento']) ? $_POST['tipoEquipamento'] : 'computador';

        $estadosListados = $pdo->query("SELECT id, nome FROM estados ORDER BY nome")->fetchAll(PDO::FETCH_ASSOC);
        $localizacoesListadas = $pdo->query("SELECT id, nome FROM localizacoes ORDER BY nome")->fetchAll(PDO::FETCH_ASSOC);
        $equipamentos = [];

        // BLOCO DE PESQUISA POR TERMO
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $termo = trim($_POST['termo']);
            $tipo = $_POST['tipo'];

            if ($tipoEquipamento === 'computador') {
                if ($tipo === 'id' && is_numeric($termo)) {
                    $stmt = $pdo->prepare("SELECT id FROM computadores WHERE id = ?");
                    $stmt->execute([$termo]);
                    $reg = $stmt->fetch();
                    if ($reg) {
                        header("Location: modificar.php?id=" . $reg['id']);
                        exit();
                    } else {
                        $erro = "Computador não encontrado com esse ID.";
                    }
                } elseif ($tipo === 'numero_serie') {
                    $stmt = $pdo->prepare("SELECT id FROM computadores WHERE numero_serie = ?");
                    $stmt->execute([$termo]);
                    $reg = $stmt->fetch();
                    if ($reg) {
                        header("Location: modificar.php?id=" . $reg['id']);
                        exit();
                    } else {
                        $erro = "Computador não encontrado com esse Nº de Série.";
                    }
                } elseif ($tipo === 'numero_imobilizado') {
                    $stmt = $pdo->prepare("SELECT id FROM computadores WHERE numero_imobilizado = ?");
                    $stmt->execute([$termo]);
                    $reg = $stmt->fetch();
                    if ($reg) {
                        header("Location: modificar.php?id=" . $reg['id']);
                        exit();
                    } else {
                        $erro = "Computador não encontrado com esse Nº Imobilizado.";
                    }
                } elseif ($tipo === 'localizacao') {
                    $stmt = $pdo->prepare("
                    SELECT c.* FROM computadores c
                    JOIN postos_trabalho p ON c.id = p.computador_id
                    JOIN localizacoes l ON p.localizacao_id = l.id
                    WHERE l.nome LIKE ?
                ");
                    $stmt->execute(["%$termo%"]);
                    $equipamentos = $stmt->fetchAll();

                    if ($equipamentos) {
                        foreach ($equipamentos as &$comp) {
                            $stmtRAM = $pdo->prepare("SELECT * FROM ram_modulos WHERE id_computador = ?");
                            $stmtRAM->execute([$comp['id']]);
                            $comp['ram_modulos'] = $stmtRAM->fetchAll();

                            $stmtDiscos = $pdo->prepare("SELECT * FROM discos WHERE id_computador = ?");
                            $stmtDiscos->execute([$comp['id']]);
                            $comp['discos'] = $stmtDiscos->fetchAll();
                        }
                    } else {
                        $erro = "Nenhum registo encontrado para essa localização.";
                    }

                    include __DIR__ . '/../views/computadores/listar_equipamentos.php';
                    return;
                }
            }
        }

        // LISTAGENS NORMAIS (SEM POST)
        if ($tipoEquipamento === 'computador') {
            $sql = "
        SELECT c.*, 
            e.nome AS nome_estado, 
            l.nome AS nome_localizacao,
            m.nome AS nome_marca,
            mo.nome AS nome_modelo
        FROM computadores c
        LEFT JOIN estados e ON c.estado_id = e.id
        LEFT JOIN postos_trabalho pt ON pt.computador_id = c.id
        LEFT JOIN localizacoes l ON pt.localizacao_id = l.id
        LEFT JOIN marca m ON c.marca_id = m.id
        LEFT JOIN modelo mo ON c.modelo_id = mo.id
        WHERE 1=1
        ";
            $params = [];

            if ($estadoSelecionado !== null) {
                $sql .= " AND c.estado_id = ?";
                $params[] = $estadoSelecionado;
            }

            if ($localizacaoSelecionada !== null) {
                $sql .= " AND pt.localizacao_id = ?";
                $params[] = $localizacaoSelecionada;
            }

            $sql .= " ORDER BY c.id DESC";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $equipamentos = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $cartoes_por_pc = self::getCartoesPorComputador($pdo);
            $postos_por_pc = self::getPostosPorComputador($pdo);
        }

        if ($tipoEquipamento === 'monitor') {
            $sql = "
        SELECT p.*, 
            e.nome AS nome_estado, 
            l.nome AS nome_localizacao,
            m.nome AS nome_marca,
            mo.nome AS nome_modelo
        FROM perifericos p
        LEFT JOIN estados e ON p.estado_id = e.id
        LEFT JOIN localizacoes l ON p.localizacao_id = l.id
        LEFT JOIN marca m ON p.marca_id = m.id
        LEFT JOIN modelo mo ON p.modelo_id = mo.id
        WHERE p.tipo = 'Monitor' AND m.tipo_equipamento_id = 7
        ";
            $params = [];

            if ($estadoSelecionado !== null) {
                $sql .= " AND p.estado_id = ?";
                $params[] = $estadoSelecionado;
            }

            if ($localizacaoSelecionada !== null) {
                $sql .= " AND p.localizacao_id = ?";
                $params[] = $localizacaoSelecionada;
            }

            $sql .= " ORDER BY p.id DESC";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $equipamentos = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }

        if ($tipoEquipamento === 'impressora') {
            $sql = "
        SELECT p.*, 
            e.nome AS nome_estado, 
            l.nome AS nome_localizacao,
            m.nome AS nome_marca,
            mo.nome AS nome_modelo
        FROM perifericos p
        LEFT JOIN estados e ON p.estado_id = e.id
        LEFT JOIN localizacoes l ON p.localizacao_id = l.id
        LEFT JOIN marca m ON p.marca_id = m.id
        LEFT JOIN modelo mo ON p.modelo_id = mo.id
        WHERE p.tipo = 'Impressora'
        ";
            $params = [];

            if ($estadoSelecionado !== null) {
                $sql .= " AND p.estado_id = ?";
                $params[] = $estadoSelecionado;
            }

            if ($localizacaoSelecionada !== null) {
                $sql .= " AND p.localizacao_id = ?";
                $params[] = $localizacaoSelecionada;
            }

            $sql .= " ORDER BY p.id DESC";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $equipamentos = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }

        include __DIR__ . '/../views/computadores/listar_equipamentos.php';
    }


    public static function exportarCSVComputadores()
    {
        global $pdo;

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=computadores_exportados.csv');

        $output = fopen('php://output', 'w');

        // Cabeçalho CSV
        fputcsv($output, [
            'ID',
            'IP',
            'Nº Imobilizado',
            'marca_id',
            'modelo_id',
            'Nº Série',
            'Data Aquisição',
            'Garantia',
            'Data Entrega Equip.',
            'Estado',
            'Localização'
        ], ';', '"');

        try {
            $sql = "
            SELECT c.*, e.nome AS nome_estado, l.nome AS nome_localizacao
            FROM computadores c
            LEFT JOIN estados e ON c.estado_id = e.id
            LEFT JOIN postos_trabalho pt ON pt.computador_id = c.id
            LEFT JOIN localizacoes l ON pt.localizacao_id = l.id
            ORDER BY c.id DESC
        ";

            $stmt = $pdo->query($sql);
            $registos = $stmt->fetchAll(PDO::FETCH_ASSOC);

            foreach ($registos as $c) {
                fputcsv($output, [
                    $c['id'],
                    $c['ip'],
                    $c['numero_imobilizado'],
                    $c['marca_id'],
                    $c['modelo_id'],
                    $c['numero_serie'],
                    $c['data_aquisicao'],
                    $c['garantia'],
                    $c['data_entrega_equip'],
                    $c['nome_estado'],
                    $c['nome_localizacao']
                ], ';', '"');
            }
        } catch (Exception $e) {
            fputcsv($output, ['Erro ao exportar: ' . $e->getMessage()]);
        }

        fclose($output);
        exit();
    }
}
