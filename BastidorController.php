<?php
// controllers/BastidorController.php
require_once '../config/conexao.php';

class BastidorController
{
    public static function adicionar()
    {
        global $pdo;

        $erro = null;

        // Obter estados (se fores usar em views futuras, mesmo não sendo usado aqui diretamente)
        try {
            $stmt = $pdo->query("SELECT id, nome FROM estados ORDER BY nome");
            $estados = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            die("Erro ao obter estados: " . $e->getMessage());
        }
        // Obter marcas do tipo ar condicionado (tipo_equipamento_id = 2)
        try {
            $stmt = $pdo->prepare("SELECT id, nome FROM marca WHERE tipo_equipamento_id = ?");
            $stmt->execute([3]);
            $marcas = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            die("Erro ao obter marcas: " . $e->getMessage());
        }

        // Obter modelos associados a essas marcas
        try {
            $stmt = $pdo->prepare("SELECT modelo.id, modelo.nome, modelo.marca_id 
                               FROM modelo 
                               INNER JOIN marca ON modelo.marca_id = marca.id
                               WHERE marca.tipo_equipamento_id = ?");
            $stmt->execute([3]);
            $modelos = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            die("Erro ao obter modelos: " . $e->getMessage());
        }

        // Inserção
        if ($_SERVER["REQUEST_METHOD"] === "POST") {
            $numero_imobilizado = $_POST['numero_imobilizado'];
            $marca_id = $_POST['marca_id'];
            $modelo_id = $_POST['modelo_id'];
            $unidades = $_POST['unidades'];
            $altura_cm = $_POST['altura_cm'];
            $largura_cm = $_POST['largura_cm'];
            $profundidade_cm = $_POST['profundidade_cm'];
            $observacoes = $_POST['observacoes'];

            // Fixar localização e secção automaticamente
            $localizacao_id = 1;
            $secao_id = 20;

            try {
                $stmt = $pdo->prepare("INSERT INTO bastidor 
                    (numero_imobilizado, marca_id, modelo_id, unidades, altura_cm, largura_cm, profundidade_cm, observacoes, localizacao_id, secao_id)
                    VALUES 
                    (:numero_imobilizado, :marca, :modelo, :unidades, :altura_cm, :largura_cm, :profundidade_cm, :observacoes, :localizacao_id, :secao_id)");

                $stmt->execute([
                    ':numero_imobilizado' => $numero_imobilizado,
                    ':unidades' => $unidades,
                    ':marca_id' => $marca_id,
                    ':modelo_id' => $modelo_id,
                    ':altura_cm' => $altura_cm,
                    ':largura_cm' => $largura_cm,
                    ':profundidade_cm' => $profundidade_cm,
                    ':observacoes' => $observacoes,
                    ':localizacao_id' => $localizacao_id,
                    ':secao_id' => $secao_id
                ]);

                header("Location: ../datacenters/index.php");
                exit();
            } catch (PDOException $e) {
                $erro = "Erro ao inserir Bastidor: " . $e->getMessage();
            }
        }

        include '../views/bastidores/adicionar.php';
    }

    public static function pesquisar()
    {
        global $pdo;

        try {
            $stmt = $pdo->query("
            SELECT b.*, 
                   l.nome AS localizacao, 
                   e.nome AS estado, 
                   s.nome AS secao,
                   m.nome AS nome_marca,
                   mo.nome AS nome_modelo
            FROM bastidores b
            LEFT JOIN localizacoes l ON b.localizacao_id = l.id
            LEFT JOIN estados e ON b.estado_id = e.id
            LEFT JOIN seccoes s ON b.secao_id = s.id
            LEFT JOIN marca m ON b.marca_id = m.id
            LEFT JOIN modelo mo ON b.modelo_id = mo.id
            ORDER BY l.nome, b.marca_id
        ");
            $bastidores = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            die('Erro ao obter Bastidores: ' . $e->getMessage());
        }

        include '../views/bastidores/pesquisar.php';
    }

    public static function modificarBastidor($id)
    {
        global $pdo;

        if (!is_numeric($id)) {
            echo "ID inválido.";
            return;
        }

        //Buscar dados do Bastidor
        $stmt = $pdo->prepare("SELECT * FROM bastidores WHERE id = ?");
        $stmt->execute([$id]);
        $bastidor = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$bastidor) {
            echo "Bastidor não encontrado.";
            return;
        }
        //dropdowns do estados e localizacoes
        $estados = $pdo->query("SELECT id, nome FROM estados ORDER BY nome")->fetchAll(PDO::FETCH_ASSOC);
        $localizacoes = $pdo->query("SELECT id, nome FROM localizacoes ORDER BY nome")->fetchAll(PDO::FETCH_ASSOC);

        // Carregar marcas do tipo "Ar Condicionado" (id 2)
        $marcas = $pdo->query("SELECT id, nome FROM marca WHERE tipo_equipamento_id = 3 ORDER BY nome")->fetchAll(PDO::FETCH_ASSOC);

        // Carregar todos os modelos (serão filtrados no JS por marca)
        $modelos = $pdo->query("SELECT id, nome, marca_id FROM modelo ORDER BY nome")->fetchAll(PDO::FETCH_ASSOC);

        //Processa POST
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $stmt = $pdo->prepare("UPDATE bastidores SET
            numero_imobilizado = ?,
            marca_id = ?,
            modelo_id = ?,
            unidades = ?,
            altura_cm = ?,
            largura_cm = ?,
            profundidade_cm = ?,
            observacoes = ?,
            localizacao_id = ?,
            estado_id = ?
            WHERE id = ?
        ");

            $stmt->execute([
                isset($_POST['numero_imobilizado']) ? $_POST['numero_imobilizado'] : null,
                isset($_POST['marca_id']) ? $_POST['marca_id'] : null,
                isset($_POST['modelo_id']) ? $_POST['modelo_id'] : null,
                isset($_POST['unidades']) ? $_POST['unidades'] : null,
                isset($_POST['altura_cm']) ? $_POST['altura_cm'] : null,
                isset($_POST['largura_cm']) ? $_POST['largura_cm'] : null,
                isset($_POST['profundidade_cm']) ? $_POST['profundidade_cm'] : null,
                isset($_POST['observacoes']) ? $_POST['observacoes'] : null,
                isset($_POST['localizacao_id']) ? $_POST['localizacao_id'] : null,
                isset($_POST['estado_id']) ? $_POST['estado_id'] : null,
                $id
            ]);

            $_SESSION['mensagem_sucesso'] = "✅ Bastidor modificado com sucesso!";
            header("Location: modificar.php?id=$id");
            exit();
        }
        include '../views/bastidores/modificar.php';
    }
}
