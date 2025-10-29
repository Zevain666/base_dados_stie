<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Apenas se $pdo ainda não estiver definido (opcional):
// if (!isset($pdo)) {
//     require_once dirname(__DIR__) . '/config/conexao.php';
// }

if (!isset($_SESSION['utilizador'])) {
    header("Location: ../index.php");
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM utilizadores WHERE utilizador = ?");
$stmt->execute([$_SESSION['utilizador']]);
$utilizador = $stmt->fetch();

if (!$utilizador) {
    $mensagem = "❌ Utilizador não encontrado.";
    header("Location: ../views/utilizadores/editar_perfil.php?mensagem=" . urlencode($mensagem));
    exit;
}


// Processar o formulário
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $novo_nome = trim($_POST['nome']);
    $nova_password = isset($_POST['nova_password']) ? $_POST['nova_password'] : '';
    $confirmar_password = isset($_POST['confirmar_password']) ? $_POST['confirmar_password'] : '';

    // Atualizar nome
    if (!empty($novo_nome) && $novo_nome !== $utilizador['nome']) {
        $stmt = $pdo->prepare("UPDATE utilizadores SET nome = ? WHERE utilizador = ?");
        $stmt->execute([$novo_nome, $_SESSION['utilizador']]);
        $_SESSION['nome'] = $novo_nome;
    }

    // Atualizar password (se fornecida e coincidente)
    if (!empty($nova_password)) {
        if ($nova_password === $confirmar_password) {
            $hash = password_hash($nova_password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE utilizadores SET senha_hash = ? WHERE utilizador = ?");
            $stmt->execute([$hash, $_SESSION['utilizador']]);
            $mensagem = "✅ Perfil atualizado com nova palavra-passe.";
        } else {
            $mensagem = "⚠️ As palavras-passe não coincidem.";
            header("Location: ../views/utilizadores/editar_perfil.php?mensagem=" . urlencode($mensagem));
            exit;
        }
    }

    if (empty($mensagem)) {
        $mensagem = "✅ Perfil atualizado com sucesso.";
    }

    header("Location: editar_perfil.php?mensagem=" . urlencode($mensagem));
    exit;
}

// ⛔️ Não coloques mais nenhum redirecionamento abaixo disto.
