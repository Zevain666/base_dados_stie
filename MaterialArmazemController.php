<?php
// controllers/CartaoController.php
require_once '../config/conexao.php';

class MaterialArmazemController
{
    public static function adicionar()
    {
        global $pdo;

        $erro = '';
        $success = false;


        if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['categoria_id'], $_POST['tipo_artigo_id'], $_POST['estado_id'])) {
            if (!empty($_POST['tipo_artigo_id'])) {
                $stmt = $pdo->prepare("INSERT INTO materiais (
            numero_imobilizado, categoria_id, tipo_artigo_id, marca, modelo, numero_serie, quantidade,
            unidade, data_entrega_equip, data_aquisicao, garantia, data_registo,
            observacoes, localizacao_id, secao_id, estado_id
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

                $stmt->execute([
                    $_POST['numero_imobilizado'],
                    $_POST['categoria_id'],
                    $_POST['tipo_artigo_id'],
                    $_POST['marca'],
                    $_POST['modelo'],
                    $_POST['numero_serie'],
                    $_POST['quantidade'],
                    $_POST['unidade'],
                    $_POST['data_entrega_equip'],
                    $_POST['data_aquisicao'],
                    $_POST['garantia'],
                    date('Y-m-d'),
                    $_POST['observacoes'],
                    1, // localizacao_id
                    20, // secao_id
                    $_POST['estado_id']
                ]);

                $_SESSION['mensagem_sucesso'] = "✅ Material adicionado com sucesso!";
                header("Location: index.php");
                exit();
            }
        }

        // Carregar dropdowns
        $categorias = $pdo->query("SELECT id, nome FROM categorias_material ORDER BY nome")->fetchAll(PDO::FETCH_ASSOC);
        $tipos_artigo = $pdo->query("SELECT id, nome FROM tipos_artigo_material ORDER BY nome")->fetchAll(PDO::FETCH_ASSOC);
        $localizacoes = $pdo->query("SELECT id, nome FROM localizacoes ORDER BY nome")->fetchAll(PDO::FETCH_ASSOC);
        $seccoes = $pdo->query("SELECT id, nome FROM seccoes ORDER BY nome")->fetchAll(PDO::FETCH_ASSOC);
        $estados = $pdo->query("SELECT id, nome FROM estados ORDER BY nome")->fetchAll(PDO::FETCH_ASSOC);

        //Carregar dados do próximo ID
        $nextId = self::getNextId();

        // Mostra o formulário
        include '../views/materiais/adicionar.php';
    }

    public static function getNextId()
    {
        global $pdo;
        $status = $pdo->query("SHOW TABLE STATUS LIKE 'materiais'")->fetch(PDO::FETCH_ASSOC);
        return $status ? $status['Auto_increment'] : null;
    }

    public static function pesquisar()
    {
        global $pdo;

        $categorias = $pdo->query("SELECT id, nome FROM categorias_material ORDER BY nome")->fetchAll(PDO::FETCH_ASSOC);

        $categoriaSelecionada = isset($_GET['categoria_id']) ? $_GET['categoria_id'] : '';

        $materiais = [];

        if ($categoriaSelecionada) {
            $stmt = $pdo->prepare("
        SELECT m.*, c.nome AS categoria_nome, t.nome AS tipo_nome
        FROM materiais m
        JOIN categorias_material c ON m.categoria_id = c.id
        JOIN tipos_artigo_material t ON m.tipo_artigo_id = t.id
        WHERE m.categoria_id = ?
        ORDER BY m.id DESC
    ");
            $stmt->execute([$categoriaSelecionada]);
            $materiais = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }

        include '../views/materiais/pesquisar.php';
    }

    public static function modificar($id)
    {
        global $pdo;

        if (!is_numeric($id)) {
            echo "ID inválido.";
            return;
        }

        //Buscar dados do material
        $stmt = $pdo->prepare("SELECT * FROM materiais WHERE id = ?");
        $stmt->execute([$id]);
        $material = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$material) {
            echo "Material não encontrado.";
            return;
        }
        //Dropdowns do categorias e tipo de artigos e estados
        $categorias = $pdo->query("SELECT id, nome FROM categorias_material ORDER BY nome")->fetchAll(PDO::FETCH_ASSOC);
        $tipos_artigo = $pdo->query("SELECT id, nome FROM tipos_artigo_material ORDER BY nome")->fetchAll(PDO::FETCH_ASSOC);
        $estados = $pdo->query("SELECT id, nome FROM estados ORDER BY nome")->fetchAll(PDO::FETCH_ASSOC);

        //Processar o POST
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $stmt = $pdo->prepare("UPDATE materiais SET
            numero_imobilizado = ?, categoria_id = ?, tipo_artigo_id = ?, marca = ?, modelo = ?,
            numero_serie = ?, quantidade = ?, unidade = ?, data_entrega_equip = ?, data_aquisicao = ?,
            garantia = ?, observacoes = ?, estado_id = ?
            WHERE id = ?");

            $stmt->execute([
                $_POST['numero_imobilizado'],
                $_POST['categoria_id'],
                $_POST['tipo_artigo_id'],
                $_POST['marca'],
                $_POST['modelo'],
                $_POST['numero_serie'],
                $_POST['quantidade'],
                $_POST['unidade'],
                $_POST['data_entrega_equip'],
                $_POST['data_aquisicao'],
                $_POST['garantia'],
                $_POST['observacoes'],
                $_POST['estado_id'],
                $id
            ]);

            $_SESSION['mensagem_sucesso'] = "✅ Material modificado com sucesso!";
            header("Location: index.php");
            exit();
        }
        //Incluir a view
        include '../views/materiais/modificar.php';
    }
    public static function exportarCSV()
    {
        global $pdo;
        //Cabeçalhos CSV
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=materiais.csv');

        $output = fopen('php://output', 'w');

        //Cabeçalho da tabela
        fputcsv($output, ['ID', 'Número Imobilizado', 'Categoria', 'Tipo de Artigo', 'Marca', 'Modelo', 'Número de Série', 'Quantidade', 'Unidade', 'Data de Entrega', 'Data de Aquisição', 'Garantia', 'Observações', 'Localização', 'Seção', 'Estado'], ';', '"');

        try {
            //Obter todos os materiais
            $stmt = $pdo->query("SELECT m.*, c.nome AS categoria_nome, t.nome AS tipo_nome, e.nome AS estado_nome
        FROM materiais m
        JOIN categorias_material c ON m.categoria_id = c.id
        JOIN tipos_artigo_material t ON m.tipo_artigo_id = t.id
        JOIN estados e ON m.estado_id = e.id
        ORDER BY m.id DESC");

            $materiais = $stmt->fetchAll(PDO::FETCH_ASSOC);
            foreach ($materiais as $mat) {
                $id = $mat['id'];

                //Categorias associadas
                $categorias = $pdo->query("SELECT id, nome FROM categorias_material ORDER BY nome")->fetchAll(PDO::FETCH_ASSOC);
                $categorias_str = implode(', ', array_map(function ($cat) use ($mat) {
                    return $cat['id'] == $mat['categoria_id'] ? $cat['nome'] : '';
                }, $categorias));

                //Tipo de artigos associados
                $tipos_artigo = $pdo->query("SELECT id, nome FROM tipos_artigo_material ORDER BY nome")->fetchAll(PDO::FETCH_ASSOC);
                $tipos_artigo_str = implode(', ', array_map(function ($tipo) use ($mat) {
                    return $tipo['id'] == $mat['tipo_artigo_id'] ? $tipo['nome'] : '';
                }, $tipos_artigo));

                //Linha CSV
                fputcsv($output, [
                    $mat['id'],
                    $mat['numero_imobilizado'],
                    $categorias_str,
                    $tipos_artigo_str,
                    $mat['marca'],
                    $mat['modelo'],
                    $mat['numero_serie'],
                    $mat['quantidade'],
                    $mat['unidade'],
                    $mat['data_entrega_equip'],
                    $mat['data_aquisicao'],
                    $mat['garantia'],
                    $mat['observacoes'],
                    $mat['localizacao_id'],
                    $mat['secao_id'],
                    $mat['estado_nome']
                ], ';', '"');
            }
            fclose($output);
            exit();
        } catch (PDOException $e) {
            echo "Erro ao exportar para CSV: " . $e->getMessage();
        }
    }
}
