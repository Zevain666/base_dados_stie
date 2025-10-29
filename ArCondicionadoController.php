<?php
// controllers/CartaoController.php
require_once '../config/conexao.php';

class ArCondicionadoController
{
    public static function adicionar()
    {
        global $pdo;

        $erro = null;


        // Obter estados
        try {
            $stmt = $pdo->query("SELECT id, nome FROM estados ORDER BY nome");
            $estados = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            die("Erro ao obter estados: " . $e->getMessage());
        }
        // Obter marcas do tipo ar condicionado (tipo_equipamento_id = 2)
        try {
            $stmt = $pdo->prepare("SELECT id, nome FROM marca WHERE tipo_equipamento_id = ?");
            $stmt->execute([2]);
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
            $stmt->execute([2]);
            $modelos = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            die("Erro ao obter modelos: " . $e->getMessage());
        }

        // Inserção
        if ($_SERVER["REQUEST_METHOD"] === "POST") {
            $numero_imobilizado = $_POST['numero_imobilizado'];
            $numero_serie = $_POST['numero_serie'];
            $marca_id = $_POST['marca_id'];
            $modelo_id = $_POST['modelo_id'];
            $potencia_btu = $_POST['potencia_btu'];
            $tipo = $_POST['tipo'];
            $observacoes = $_POST['observacoes'];
            $estado_id = $_POST['estado_id'];

            // Fixar localização e secção automaticamente
            $localizacao_id = 1;
            $secao_id = 20;

            try {
                $stmt = $pdo->prepare("INSERT INTO ar_condicionado 
                (numero_imobilizado, numero_serie, marca_id, modelo_id, potencia_btu, tipo, observacoes, estado_id, localizacao_id, secao_id)
                VALUES 
                (:numero_imobilizado, :numero_serie, :marca_id, :modelo_id, :potencia_btu, :tipo, :observacoes, :estado_id, :localizacao_id, :secao_id)");

                $stmt->execute([
                    ':numero_imobilizado' => $numero_imobilizado,
                    ':numero_serie' => $numero_serie,
                    ':marca_id' => $marca_id,
                    ':modelo_id' => $modelo_id,
                    ':potencia_btu' => $potencia_btu,
                    ':tipo' => $tipo,
                    ':observacoes' => $observacoes,
                    ':estado_id' => $estado_id,
                    ':localizacao_id' => $localizacao_id,
                    ':secao_id' => $secao_id
                ]);

                header("Location: ../datacenters/index.php");
                exit();
            } catch (PDOException $e) {
                $erro = "Erro ao inserir Ar Condicionado: " . $e->getMessage();
            }
        }

        include '../views/ar_condicionados/adicionar.php';
    }

    public static function pesquisar()
    {
        global $pdo;

        try {
            $stmt = $pdo->query("
            SELECT ac.*, 
                   l.nome AS localizacao, 
                   e.nome AS estado, 
                   s.nome AS secao,
                   m.nome AS nome_marca,
                   mo.nome AS nome_modelo
            FROM ar_condicionado ac
            LEFT JOIN localizacoes l ON ac.localizacao_id = l.id
            LEFT JOIN estados e ON ac.estado_id = e.id
            LEFT JOIN seccoes s ON ac.secao_id = s.id
            LEFT JOIN marca m ON ac.marca_id = m.id
            LEFT JOIN modelo mo ON ac.modelo_id = mo.id
            ORDER BY l.nome, m.nome
        ");
            $arCondicionados = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            die('Erro ao obter Ar Condicionados: ' . $e->getMessage());
        }

        include '../views/ar_condicionados/pesquisar.php';
    }

    // função modificarAC($id)
    public static function modificarAC($id)
    {
        global $pdo;

        if (!is_numeric($id)) {
            echo "ID inválido.";
            return;
        }

        //Buscar dados do Ar Condicionado
        $stmt = $pdo->prepare("SELECT * FROM ar_condicionado WHERE id = ?");
        $stmt->execute([$id]);
        $arCondicionado = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$arCondicionado) {
            echo "Ar Condicionado não encontrado.";
            return;
        }
        //Dropdowns do estados e localizacoes
        $estados = $pdo->query("SELECT id, nome FROM estados ORDER BY nome")->fetchAll(PDO::FETCH_ASSOC);
        $localizacoes = $pdo->query("SELECT id, nome FROM localizacoes ORDER BY nome")->fetchAll(PDO::FETCH_ASSOC);

        // Carregar marcas do tipo "Ar Condicionado" (id 2)
        $marcas = $pdo->query("SELECT id, nome FROM marca WHERE tipo_equipamento_id = 2 ORDER BY nome")->fetchAll(PDO::FETCH_ASSOC);

        // Carregar todos os modelos (serão filtrados no JS por marca)
        $modelos = $pdo->query("SELECT id, nome, marca_id FROM modelo ORDER BY nome")->fetchAll(PDO::FETCH_ASSOC);


        //Processar POST
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $stmt = $pdo->prepare("UPDATE ar_condicionado SET
            numero_imobilizado = ?,
            numero_serie = ?,
            marca_id = ?,
            modelo_id = ?,
            potencia_btu = ?,
            tipo = ?,
            observacoes = ?,
            localizacao_id = ?,
            estado_id = ?
            WHERE id = ?
        ");

            $stmt->execute([
                isset($_POST['numero_imobilizado']) ? $_POST['numero_imobilizado'] : null,
                isset($_POST['numero_serie']) ? $_POST['numero_serie'] : null,
                isset($_POST['marca_id']) ? $_POST['marca_id'] : null,
                isset($_POST['modelo_id']) ? $_POST['modelo_id'] : null,
                isset($_POST['potencia_btu']) ? $_POST['potencia_btu'] : null,
                isset($_POST['tipo']) ? $_POST['tipo'] : null,
                isset($_POST['observacoes']) ? $_POST['observacoes'] : null,
                isset($_POST['localizacao_id']) ? $_POST['localizacao_id'] : null,
                isset($_POST['estado_id']) ? $_POST['estado_id'] : null,
                $id
            ]);

            $_SESSION['mensagem_sucesso'] = "✅ Ar Condicionado modificado com sucesso!";
            header("Location: modificar.php?id=$id");
            exit();
        }
        include '../views/ar_condicionados/modificar.php';
    }
}
