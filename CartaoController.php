<?php
// controllers/CartaoController.php
require_once '../config/conexao.php';

class CartaoController
{
    public static function adicionarCartao()
    {
        global $pdo;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $stmt = $pdo->prepare("INSERT INTO cartoes (numero, pin, puk, operadora, tipo, estado_id, observacoes)
                       VALUES (?, ?, ?, ?, ?, ?, ?)");

            $stmt->execute([
                $_POST['numero'],
                $_POST['pin'] ?: null,
                $_POST['puk'] ?: null,
                $_POST['operadora'],
                $_POST['tipo'],
                $_POST['estado_id'],
                $_POST['observacoes']
            ]);

            header('Location: index.php');
            exit();
        }

        // Obter dados auxiliares
        $nextId = $pdo->query("SHOW TABLE STATUS LIKE 'radios'")->fetch(PDO::FETCH_ASSOC)['Auto_increment'];
        $estados = $pdo->query("SELECT id, nome FROM estados ORDER BY nome")->fetchAll(PDO::FETCH_ASSOC);

        // Incluir a view
        include '../views/cartoes/adicionar_cartao.php';
    }
    public static function pesquisarCartao()
    {
        global $pdo;
        $resultados = [];
        $erro = '';
        $termo = '';
        $tipo = 'numero';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $termo = trim($_POST['termo']);
            $tipo = $_POST['tipo'];

            if ($tipo === 'numero') {
                $stmt = $pdo->prepare("SELECT * FROM cartoes WHERE numero = ?");
                $stmt->execute([$termo]);
                $cartao = $stmt->fetch();

                if ($cartao) {
                    header("Location: modificar.php?id=" . $cartao['id']);
                    exit();
                } else {
                    $erro = "Cartão não encontrado com esse número.";
                }
            } elseif ($tipo === 'localizacao') {
                $stmt = $pdo->prepare("
                    SELECT DISTINCT c.* FROM cartoes c
                    LEFT JOIN cartoes_telemoveis ct ON ct.id_cartao = c.id AND (ct.data_desassociacao IS NULL OR ct.data_desassociacao = '')
                    LEFT JOIN telemoveis t ON ct.id_telemovel = t.id
                    LEFT JOIN localizacoes lt ON t.localizacao_id = lt.id

                    LEFT JOIN cartoes_computador cc ON cc.cartao_id = c.id AND (cc.data_desassociacao IS NULL OR cc.data_desassociacao = '')
                    LEFT JOIN computadores p ON cc.computador_id = p.id
                    LEFT JOIN localizacoes lp ON p.localizacao_id = lp.id

                    WHERE lt.nome LIKE :termo OR lp.nome LIKE :termo
                ");
                $stmt->execute(['termo' => "%$termo%"]);
                $resultados = $stmt->fetchAll();

                if (!$resultados) {
                    $erro = "Nenhum cartão encontrado para essa localização.";
                }
            } elseif ($tipo === 'id') {
                if (is_numeric($termo)) {
                    $stmt = $pdo->prepare("SELECT * FROM cartoes WHERE id = ?");
                    $stmt->execute([$termo]);
                    $cartao = $stmt->fetch();

                    if ($cartao) {
                        header("Location: modificar.php?id=" . $cartao['id']);
                        exit();
                    } else {
                        $erro = "Cartão não encontrado com esse ID.";
                    }
                } else {
                    $erro = "O ID deve ser um número.";
                }
            }
        }

        // No final, chama a view passando as variáveis
        include '../views/cartoes/pesquisar_cartao.php';
    }

    public static function modificarCartao($id)
    {
        global $pdo;

        // Obter o rádio atual
        $stmt = $pdo->prepare("SELECT * FROM cartoes WHERE id = ?");
        $stmt->execute([$id]);
        $cartao = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$cartao) {
            echo "Cartão não encontrado.";
            exit();
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $stmt = $pdo->prepare("UPDATE cartoes SET
            numero = ?, pin = ?, puk = ?, operadora = ?, tipo = ?, estado_id = ?, observacoes = ? 
            WHERE id = ?");

            $stmt->execute([
                $_POST['numero'],
                $_POST['pin'],
                $_POST['puk'],
                $_POST['operadora'],
                $_POST['tipo'],
                $_POST['estado_id'] ?: null,
                $_POST['observacoes'],
                $id
            ]);

            $_SESSION['mensagem_sucesso'] = "✅ Cartão modificado com sucesso!";
            header("Location: modificar.php?id=$id");
            exit();
        }
        // Obter dados auxiliares
        $estados = $pdo->query("SELECT id, nome FROM estados ORDER BY nome")->fetchAll(PDO::FETCH_ASSOC);
        // Incluir a view
        include '../views/cartoes/modificar_cartao.php';
    }
    public static function listarCartoes()
    {
        global $pdo;

        $tipoSelecionado = isset($_GET['tipo']) ? $_GET['tipo'] : 'Todos';

        try {
            $stmt = $pdo->query("SELECT * FROM cartoes ORDER BY numero ASC");
            $cartoes = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            die("<h3 style='color:red;'>Erro: " . $e->getMessage() . "</h3>");
        }

        // Determinar localização atual
        foreach ($cartoes as $key => &$cartao) {
            $cartao['localizacao'] = '—';

            // Telemóvel
            $stmt = $pdo->prepare("SELECT l.nome AS localizacao FROM cartoes_telemoveis ct
        JOIN telemoveis t ON ct.id_telemovel = t.id
        JOIN localizacoes l ON t.localizacao_id = l.id
        WHERE ct.id_cartao = ? AND (ct.data_desassociacao IS NULL OR ct.data_desassociacao = '')
        ORDER BY ct.data_associacao DESC LIMIT 1");
            $stmt->execute([$cartao['id']]);
            $res = $stmt->fetch();
            if ($res) {
                $cartao['localizacao'] = $res['localizacao'];
            } else {
                // Computador
                $stmt = $pdo->prepare("SELECT l.nome AS localizacao FROM cartoes_computador cc
            JOIN computadores c ON cc.computador_id = c.id
            JOIN localizacoes l ON c.localizacao_id = l.id
            WHERE cc.cartao_id = ? AND (cc.data_desassociacao IS NULL OR cc.data_desassociacao = '')
            ORDER BY cc.data_associacao DESC LIMIT 1");
                $stmt->execute([$cartao['id']]);
                $res = $stmt->fetch();
                if ($res) {
                    $cartao['localizacao'] = $res['localizacao'];
                }
            }

            // Aplicar filtro por tipo
            if ($tipoSelecionado !== 'Todos' && $cartao['tipo'] !== $tipoSelecionado) {
                unset($cartoes[$key]);
            }
        }

        // Chama a view UMA vez, com o array filtrado
        include __DIR__ . '/../views/cartoes/listar_cartao.php';
    }

    public static function exportarCSV()
    {
        global $pdo;

        $estadoSelecionado = isset($_GET['estado']) ? $_GET['estado'] : 'Ativo';

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=cartoes_exportados.csv');

        $output = fopen('php://output', 'w');

        // Cabeçalho
        fputcsv($output, ['Número', 'PIN', 'PUK', 'Operadora', 'Tipo', 'Localização']);

        // Obter filtro de tipo
        $tipoSelecionado = isset($_GET['tipo']) ? $_GET['tipo'] : 'Todos';

        try {
            $stmt = $pdo->query("SELECT * FROM cartoes ORDER BY numero ASC");
            $cartoes = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            fputcsv($output, ['Erro ao obter dados: ' . $e->getMessage()]);
            fclose($output);
            exit();
        }

        // Processar localização
        foreach ($cartoes as $cartao) {
            // Aplicar filtro
            if ($tipoSelecionado !== 'Todos' && $cartao['tipo'] !== $tipoSelecionado) {
                continue;
            }

            $localizacao = '—';

            // Verificar associação a telemóvel
            $stmt = $pdo->prepare("SELECT l.nome FROM cartoes_telemoveis ct
        JOIN telemoveis t ON ct.id_telemovel = t.id
        JOIN localizacoes l ON t.localizacao_id = l.id
        WHERE ct.id_cartao = ? AND (ct.data_desassociacao IS NULL OR ct.data_desassociacao = '')
        ORDER BY ct.data_associacao DESC LIMIT 1");
            $stmt->execute([$cartao['id']]);
            $res = $stmt->fetch();
            if ($res) {
                $localizacao = $res['nome'];
            } else {
                // Verificar associação a computador
                $stmt = $pdo->prepare("SELECT l.nome FROM cartoes_computador cc
            JOIN computadores c ON cc.computador_id = c.id
            JOIN localizacoes l ON c.localizacao_id = l.id
            WHERE cc.cartao_id = ? AND (cc.data_desassociacao IS NULL OR cc.data_desassociacao = '')
            ORDER BY cc.data_associacao DESC LIMIT 1");
                $stmt->execute([$cartao['id']]);
                $res = $stmt->fetch();
                if ($res) {
                    $localizacao = $res['nome'];
                }
            }

            fputcsv($output, [
                $cartao['numero'],
                $cartao['pin'],
                $cartao['puk'],
                $cartao['operadora'],
                $cartao['tipo'],
                $localizacao
            ], ';', '"');
        }

        fclose($output);
        exit();
    }
}
