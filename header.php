<div class="header">
    <div class="logo-area">
        <img src="/app/gestao_stie/assets/img/stie_lx.png" alt="Logotipo">
        <span>Gestão STIE</span>
    </div>

    <div class="utilizador-area">
        <!-- Botão de modo escuro/claro -->
        <button type="button" class="toggle-mode" onclick="alternarTema()">🌓</button>

        <!-- Nome do utilizador com dropdown -->
        <div class="utilizador-nome-wrapper">
            <span class="utilizador-nome"><?= htmlspecialchars($_SESSION['nome']); ?></span>
            <div class="utilizador-dropdown">
                <a href="/app/gestao_stie/views/utilizadores/editar_perfil.php">Editar Perfil</a>
                <?php if (!empty($_SESSION['superadmin']) && $_SESSION['superadmin'] == 1): ?>
                    <a href="/app/gestao_stie/views/utilizadores/gestao_utilizadores.php">Gestão de Utilizadores</a>
                <?php endif; ?>
            </div>
        </div>


        <!-- Botão Terminar Sessão -->
        <a class="terminar-btn" href="../logout.php">Terminar Sessão</a>
    </div>
</div>

<!-- Script do modo escuro/claro -->
<script src="../assets/js/tema.js"></script>