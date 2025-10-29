<?php
// controllers/UtilizadorController.php
session_start();
require_once __DIR__ . '/../config/conexao.php';

// Proteção de acesso
if (!isset($_SESSION['utilizador']) || $_SESSION['superadmin'] != 1) {
    header('Location: ../index.php');
    exit;
}

// Eliminar utilizador
if (isset($_GET['eliminar'])) {
    $id = (int) $_GET['eliminar'];

    // Impedir que o próprio se apague
    if ($_SESSION['utilizador'] == obterUtilizadorPorId($id)) {
        $mensagem = "❌ Não pode apagar o próprio utilizador.";
    } else {
        $stmt = $pdo->prepare("DELETE FROM utilizadores WHERE id = ?");
        $stmt->execute([$id]);
        $mensagem = "✅ Utilizador eliminado com sucesso.";
    }

    header("Location: ../views/utilizadores/gestao_utilizadores.php?mensagem=" . urlencode($mensagem));
    exit;
}

// Atualizar utilizador existente
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id']) && $_POST['id'] !== '') {
    $id = (int) $_POST['id'];
    $nome = trim($_POST['nome']);
    $utilizador = trim($_POST['utilizador']);
    $password = $_POST['password'];
    $tipo = trim($_POST['tipo']);
    $superadmin = isset($_POST['superadmin']) ? 1 : 0;
    $ativo = isset($_POST['ativo']) ? 1 : 0;

    // Verificar se já existe utilizador com esse nome
    $stmt = $pdo->prepare("SELECT id FROM utilizadores WHERE utilizador = ? AND id != ?");
    $stmt->execute([$utilizador, $id]);
    if ($stmt->fetch()) {
        $mensagem = "❌ Já existe outro utilizador com esse nome.";
        header("Location: ../views/utilizadores/editar_utilizador.php?id=$id&mensagem=" . urlencode($mensagem));
        exit;
    }

    // Atualizar dados
    if (!empty($password)) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("UPDATE utilizadores SET nome = ?, utilizador = ?, senha_hash = ?, tipo = ?, superadmin = ?, ativo = ? WHERE id = ?");
        $stmt->execute([$nome, $utilizador, $hash, $tipo, $superadmin, $ativo, $id]);
    } else {
        $stmt = $pdo->prepare("UPDATE utilizadores SET nome = ?, utilizador = ?, tipo = ?, superadmin = ?, ativo = ? WHERE id = ?");
        $stmt->execute([$nome, $utilizador, $tipo, $superadmin, $ativo, $id]);
    }

    $mensagem = "✅ Utilizador atualizado com sucesso.";
    header("Location: ../views/utilizadores/editar_utilizador.php?id=$id&mensagem=" . urlencode($mensagem));
    exit;
}

// Inserir novo utilizador
if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($_POST['id'])) {
    $nome = trim($_POST['nome']);
    $utilizador = trim($_POST['utilizador']);
    $password = $_POST['password'];
    $tipo = trim($_POST['tipo']);
    $superadmin = isset($_POST['superadmin']) ? intval($_POST['superadmin']) : 0;


    // Verificar se já existe utilizador com esse nome
    $stmt = $pdo->prepare("SELECT id FROM utilizadores WHERE utilizador = ?");
    $stmt->execute([$utilizador]);
    if ($stmt->fetch()) {
        $mensagem = "❌ Já existe um utilizador com esse nome.";
        header("Location: ../views/utilizadores/novo_utilizador.php?mensagem=" . urlencode($mensagem));
        exit;
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);

    $stmt = $pdo->prepare("INSERT INTO utilizadores (nome, utilizador, senha_hash, tipo, superadmin, ativo) VALUES (?, ?, ?, ?, ?, 1)");
    $stmt->execute([$nome, $utilizador, $hash, $tipo, $superadmin]);

    $mensagem = "✅ Utilizador criado com sucesso.";
    header("Location: ../views/utilizadores/gestao_utilizadores.php?mensagem=" . urlencode($mensagem));
    exit;
}

// Se chegar aqui, redireciona por segurança
header("Location: ../views/utilizadores/gestao_utilizadores.php");
exit;


// Função auxiliar
function obterUtilizadorPorId($id)
{
    global $pdo;
    $stmt = $pdo->prepare("SELECT utilizador FROM utilizadores WHERE id = ?");
    $stmt->execute([$id]);
    $u = $stmt->fetch();
    return $u ? $u['utilizador'] : null;
}
