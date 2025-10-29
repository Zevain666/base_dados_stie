<?php
// controllers/PerifericoController.php
require_once __DIR__ . '/../config/conexao.php';

class PerifericoController
{
    public static function adicionarPeriferico($tipo_id)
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

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $dados = array(
                'id'                 => isset($_POST['id']) ? $_POST['id'] : null,
                'ip'                 => isset($_POST['ip']) ? $_POST['ip'] : null,
                'mac_address'        => isset($_POST['mac_address']) ? $_POST['mac_address'] : null,
                'nomenclatura'       => isset($_POST['nomenclatura']) ? $_POST['nomenclatura'] : '',
                'numero_imobilizado' => isset($_POST['numero_imobilizado']) ? $_POST['numero_imobilizado'] : '',
                'marca_id'           => isset($_POST['marca_id']) ? $_POST['marca_id'] : '',
                'modelo_id'          => isset($_POST['modelo_id']) ? $_POST['modelo_id'] : '',
                'numero_serie'       => isset($_POST['numero_serie']) ? $_POST['numero_serie'] : '',
                'estado_id'          => 2,
                'data_aquisicao'     => isset($_POST['data_aquisicao']) ? $_POST['data_aquisicao'] : null,
                'garantia'           => isset($_POST['garantia']) ? $_POST['garantia'] : null,
                'data_entrega_equip' => isset($_POST['data_entrega_equip']) ? $_POST['data_entrega_equip'] : null,
                'observacoes'        => isset($_POST['observacoes']) ? $_POST['observacoes'] : '',
                'tipo_equipamento_id' => $tipo_id,
                'tipo_computador'    => isset($_POST['tipo_computador']) ? $_POST['tipo_computador'] : ''
            );

            // Impressoras têm localização e secção definidas manualmente
            if (strtolower($tipo_nome) === 'impressora') {
                $dados['localizacao_id'] = isset($_POST['localizacao_id']) ? $_POST['localizacao_id'] : null;
                $dados['secao_id'] = isset($_POST['secao_id']) ? $_POST['secao_id'] : null;
            } else {
                $dados['localizacao_id'] = 1; // Comando de Lisboa
                $dados['secao_id'] = 20;      // STIE
            }

            try {
                $perifericoId = self::inserirPeriferico($dados);

                $_SESSION['mensagem_sucesso'] = "✅ $tipo_nome registado com sucesso (ID #$perifericoId)";
                header('Location: ' . $_SERVER['REQUEST_URI']);
                exit();
            } catch (Exception $e) {
                $erro = "Erro ao inserir $tipo_nome: " . $e->getMessage();
            }
        }

        // Carregar dados auxiliares
        $nextId = self::getNextId();
        $estados = self::getEstados();
        $localizacoes = self::getLocalizacoes();
        $seccoes = self::getSeccoes();
        $marcas = self::getMarcasPorTipoId($tipo_id);    // Atualiza esta função se necessário
        $modelos = self::getModelosPorTipoId($tipo_id);  // Atualiza esta função se necessário
        $discosStock = self::obterDiscosEmStock();
        $ramsStock = self::obterRAMsEmStock();


        include __DIR__ . '/../views/perifericos/adicionar_periferico.php';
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

    public static function obterDiscosEmStock()
    {
        global $pdo;
        $stmt = $pdo->prepare("SELECT * FROM discos WHERE estado_id = 2 AND computador_id IS NULL");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function obterRAMsEmStock()
    {
        global $pdo;
        $stmt = $pdo->prepare("SELECT * FROM ram_modulos WHERE estado_id = 2 AND computador_id IS NULL");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }


    public static function getLocalizacoes()
    {
        global $pdo;
        return $pdo->query("SELECT id, nome FROM localizacoes ORDER BY nome")->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function getSeccoes()
    {
        global $pdo;
        return $pdo->query("SELECT id, nome FROM seccoes ORDER BY nome")->fetchAll(PDO::FETCH_ASSOC);
    }


    public static function getNextId()
    {
        global $pdo;
        $status = $pdo->query("SHOW TABLE STATUS LIKE 'perifericos'")->fetch(PDO::FETCH_ASSOC);
        return $status ? $status['Auto_increment'] : null;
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


    public static function getEstados()
    {
        global $pdo;
        return $pdo->query("SELECT id, nome FROM estados ORDER BY nome")->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function inserirPeriferico($dados)
    {
        global $pdo;

        $stmt = $pdo->prepare("
            INSERT INTO perifericos 
            (ip, mac_address, nomenclatura, numero_imobilizado, tipo_equipamento_id, tipo_computador, marca_id, modelo_id, numero_serie, estado_id, data_aquisicao, garantia, data_entrega_equip, observacoes, localizacao_id, secao_id)
            VALUES
            (:ip, :mac_address, :nomenclatura, :numero_imobilizado, :tipo_equipamento_id, :tipo_computador, :marca_id, :modelo_id, :numero_serie, :estado_id, :data_aquisicao, :garantia, :data_entrega_equip, :observacoes, :localizacao_id, :secao_id)
        ");


        $stmt->execute([
            ':ip'                 => $dados['ip'],
            ':mac_address'        => $dados['mac_address'],
            ':nomenclatura'       => $dados['nomenclatura'],
            ':numero_imobilizado' => $dados['numero_imobilizado'],
            ':tipo_equipamento_id' => $dados['tipo_equipamento_id'],
            ':tipo_computador'    => $dados['tipo_computador'],
            ':marca_id'           => $dados['marca_id'],
            ':modelo_id'          => $dados['modelo_id'], // opcional, no rato e teclado não tens modelo no form original
            ':numero_serie'       => $dados['numero_serie'],
            ':estado_id'          => $dados['estado_id'],
            ':data_aquisicao'     => $dados['data_aquisicao'],
            ':garantia'           => $dados['garantia'],
            ':data_entrega_equip' => $dados['data_entrega_equip'],
            ':observacoes'        => $dados['observacoes'],
            ':localizacao_id'     => $dados['localizacao_id'],
            ':secao_id'           => $dados['secao_id']
        ]);

        return $pdo->lastInsertId();
    }

    public static function pesquisarEquipamento()
    {
        global $pdo;

        // Receber o tipo via GET
        $tipo_id = isset($_GET['tipo_equipamento_id']) ? $_GET['tipo_equipamento_id'] : '';

        // Filtros via POST
        $filtro = isset($_POST['filtro']) ? $_POST['filtro'] : '';
        $termo = isset($_POST['termo']) ? trim($_POST['termo']) : '';

        $sql = "
        SELECT p.*, 
               t.nome AS nome_tipo, 
               m.nome AS nome_marca, 
               mo.nome AS nome_modelo,
               l.nome AS nome_localizacao
        FROM perifericos p
        LEFT JOIN tipo_equipamento t ON p.tipo_equipamento_id = t.id
        LEFT JOIN marca m ON p.marca_id = m.id
        LEFT JOIN modelo mo ON p.modelo_id = mo.id
        LEFT JOIN localizacoes l ON p.localizacao_id = l.id
        WHERE 1
    ";

        $params = [];

        // Filtro por tipo (GET)
        if (!empty($tipo_id) && is_numeric($tipo_id)) {
            $sql .= " AND p.tipo_equipamento_id = ?";
            $params[] = $tipo_id;
        }

        // Filtros de pesquisa (POST)
        $filtros_validos = ['id', 'numero_imobilizado', 'mac_address', 'ip', 'numero_serie', 'localizacao_id'];
        if (in_array($filtro, $filtros_validos) && !empty($termo)) {
            $sql .= " AND p.$filtro LIKE ?";
            $params[] = "%$termo%";
        }

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $resultados = $stmt->fetchAll(PDO::FETCH_ASSOC);

        include __DIR__ . '/../views/perifericos/resultado_pesquisa.php';
    }

    public static function modificarEquipamento($id)
    {
        global $pdo;

        // Obter dados do equipamento
        $stmt = $pdo->prepare("
            SELECT p.*, 
                l.nome AS nome_localizacao, 
                e.nome AS nome_estado,
                m.nome AS nome_marca,
                mo.nome AS nome_modelo,
                te.nome AS nome_tipo
            FROM perifericos p
            LEFT JOIN localizacoes l ON p.localizacao_id = l.id
            LEFT JOIN estados e ON p.estado_id = e.id
            LEFT JOIN marca m ON p.marca_id = m.id
            LEFT JOIN modelo mo ON p.modelo_id = mo.id
            LEFT JOIN tipo_equipamento te ON p.tipo_equipamento_id = te.id
            WHERE p.id = ?
        ");
        $stmt->execute([$id]);
        $equipamento = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$equipamento) {
            echo "<p style='color:red;font-weight:bold;'>❌ Equipamento não encontrado!</p>";
            exit();
        }

        // Verificar se o equipamento é um computador (tipo_equipamento_id = 4)
        $discos = $ram_modulos = [];

        if ((int)$equipamento['tipo_equipamento_id'] === 4) {
            // Buscar discos associados
            $stmt = $pdo->prepare("SELECT * FROM discos WHERE computador_id = ?");
            $stmt->execute([$id]);
            $discos = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Buscar RAMs associadas
            $stmt = $pdo->prepare("SELECT * FROM ram_modulos WHERE computador_id = ?");
            $stmt->execute([$id]);
            $ram_modulos = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }

        // Listas para dropdowns
        $localizacoes = $pdo->query("SELECT id, nome FROM localizacoes ORDER BY nome")->fetchAll(PDO::FETCH_ASSOC);
        $estados = $pdo->query("SELECT id, nome FROM estados ORDER BY nome")->fetchAll(PDO::FETCH_ASSOC);
        $marcas = self::getMarcasPorTipoId($equipamento['tipo_equipamento_id']);
        $modelos = self::getModelosPorTipoId($equipamento['tipo_equipamento_id']);

        // Submissão do formulário
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $stmt = $pdo->prepare("
            UPDATE perifericos SET
                ip = ?,
                mac_address = ?,
                nomenclatura = ?,
                numero_imobilizado = ?,
                marca_id = ?,
                modelo_id = ?,
                numero_serie = ?,
                estado_id = ?,
                localizacao_id = ?,
                observacoes = ?,
                data_aquisicao = ?,
                garantia = ?,
                data_entrega_equip = ?
            WHERE id = ?
        ");

            $stmt->execute([
                $_POST['ip'] ?: null,
                $_POST['mac_address'] ?: null,
                $_POST['nomenclatura'] ?: null,
                $_POST['numero_imobilizado'] ?: null,
                $_POST['marca_id'] ?: null,
                $_POST['modelo_id'] ?: null,
                $_POST['numero_serie'] ?: null,
                $_POST['estado_id'],
                $_POST['localizacao_id'],
                $_POST['observacoes'],
                $_POST['data_aquisicao'] ?: null,
                $_POST['garantia'] ?: null,
                $_POST['data_entrega_equip'] ?: null,
                $id
            ]);
            // Se for computador, atualizar discos e RAM
            if ((int)$equipamento['tipo_equipamento_id'] === 4) {

                // Limpar discos anteriores
                $stmt = $pdo->prepare("DELETE FROM discos WHERE computador_id = ?");
                $stmt->execute([$id]);

                // Inserir novos discos
                for ($i = 1; $i <= 2; $i++) {
                    $tipo = isset($_POST["armazenamento_tipo_$i"]) ? trim($_POST["armazenamento_tipo_$i"]) : '';
                    $capacidade = isset($_POST["armazenamento_capacidade_$i"]) ? trim($_POST["armazenamento_capacidade_$i"]) : '';
                    $interface = isset($_POST["armazenamento_interface_$i"]) ? trim($_POST["armazenamento_interface_$i"]) : '';
                    $obs = isset($_POST["armazenamento_observacoes_$i"]) ? trim($_POST["armazenamento_observacoes_$i"]) : '';

                    if ($tipo || $capacidade || $interface || $obs) {
                        $stmt = $pdo->prepare("INSERT INTO discos (computador_id, tipo, capacidade_gb, interface, observacoes) VALUES (?, ?, ?, ?, ?)");
                        $stmt->execute([$id, $tipo, $capacidade ?: null, $interface, $obs]);
                    }
                }

                // Limpar RAMs anteriores
                $stmt = $pdo->prepare("DELETE FROM ram_modulos WHERE computador_id = ?");
                $stmt->execute([$id]);

                // Inserir novos módulos de RAM
                for ($i = 1; $i <= 2; $i++) {
                    $capacidade = isset($_POST["memoria_capacidade_$i"]) ? trim($_POST["memoria_capacidade_$i"]) : '';
                    $tipo = isset($_POST["memoria_tipo_$i"]) ? trim($_POST["memoria_tipo_$i"]) : '';
                    $velocidade = isset($_POST["memoria_velocidade_$i"]) ? trim($_POST["memoria_velocidade_$i"]) : '';
                    $obs = isset($_POST["memoria_observacoes_$i"]) ? trim($_POST["memoria_observacoes_$i"]) : '';

                    if ($capacidade || $tipo || $velocidade || $obs) {
                        $estado_id = isset($_POST["memoria_estado_id_$i"]) ? $_POST["memoria_estado_id_$i"] : null;
                        $secao_id = isset($_POST["memoria_secao_id_$i"]) ? $_POST["memoria_secao_id_$i"] : null;
                        $localizacao_id = isset($_POST["memoria_localizacao_id_$i"]) ? $_POST["memoria_localizacao_id_$i"] : null;

                        $stmt = $pdo->prepare("INSERT INTO ram_modulos (computador_id, capacidade_gb, tipo, velocidade_mhz, observacoes, estado_id, secao_id, localizacao_id) 
                               VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                        $stmt->execute([$id, $capacidade ?: null, $tipo, $velocidade ?: null, $obs, $estado_id, $secao_id, $localizacao_id]);
                    }
                }
            }


            // Redireciona após guardar
            $redirect = 'listar.php?tipo_equipamento_id=' . $equipamento['tipo_equipamento_id'];
            header("Location: $redirect");
            exit();
        }

        // Aqui carrega tudo o que a view vai precisar:
        $discosStock = $pdo->query("SELECT * FROM discos WHERE estado_id = 2 AND computador_id IS NULL")->fetchAll(PDO::FETCH_ASSOC);
        $ramsStock = $pdo->query("SELECT * FROM ram_modulos WHERE estado_id = 2 AND computador_id IS NULL")->fetchAll(PDO::FETCH_ASSOC);
        $secoes = $pdo->query("SELECT id, nome FROM seccoes ORDER BY nome")->fetchAll(PDO::FETCH_ASSOC);

        // Agora sim, apenas incluir a view:
        include __DIR__ . '/../views/perifericos/modificar_equipamento.php';
    }

    public static function exportarCSV()
    {
        global $pdo;

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=perifericos_exportados.csv');

        $output = fopen('php://output', 'w');

        // Cabeçalho CSV
        fputcsv($output, [
            'ID',
            'IP',
            'MAC Address',
            'Nomenclatura',
            'Nº Imobilizado',
            'Tipo',
            'Marca',
            'Modelo',
            'Nº Série',
            'Data Aquisição',
            'Garantia',
            'Data Entrega Equip.',
            'Estado',
            'Localização',
            'Seção',
            'Computador Associado'
        ], ';', '"');

        try {
            $sql = "
            SELECT 
                p.*, 
                e.nome AS estado, 
                l.nome AS localizacao, 
                s.nome AS secao,
                c.numero_serie AS computador_num_serie
            FROM perifericos p
            LEFT JOIN estados e ON p.estado_id = e.id
            LEFT JOIN localizacoes l ON p.localizacao_id = l.id
            LEFT JOIN seccoes s ON p.secao_id = s.id
            LEFT JOIN computadores c ON p.computador_id = c.id
            ORDER BY p.id DESC
        ";

            $stmt = $pdo->query($sql);
            $registos = $stmt->fetchAll(PDO::FETCH_ASSOC);

            foreach ($registos as $p) {
                fputcsv($output, [
                    $p['id'],
                    $p['ip'],
                    $p['mac_address'],
                    $p['nomenclatura'],
                    $p['numero_imobilizado'],
                    $p['tipo'],
                    $p['marca_id'],
                    $p['modelo_id'],
                    $p['numero_serie'],
                    $p['data_aquisicao'],
                    $p['garantia'],
                    $p['data_entrega_equip'],
                    $p['estado'],
                    $p['localizacao'],
                    $p['secao'],
                    $p['computador_num_serie']
                ], ';', '"');
            }
        } catch (Exception $e) {
            fputcsv($output, ['Erro ao exportar: ' . $e->getMessage()]);
        }

        fclose($output);
        exit();
    }
}
