<?php
if (!isset($active_menu)) {
    $active_menu = '';
}
?>
<div class="sidebar-overlay"></div>
<aside class="sidebar">
    <div class="brand">
        <span class="logo-dot">🎓</span>
        StudyQuest
    </div>

    <div class="sidebar-section-title">Menu</div>
    <a href="dashboard.php" class="menu-item <?php echo $active_menu === 'inicio' ? 'active' : ''; ?>">
        <span class="ico">🏠</span> Início
    </a>
    <a href="atividades.php" class="menu-item <?php echo $active_menu === 'atividades' ? 'active' : ''; ?>">
        <span class="ico">📚</span> Atividades
    </a>
    <a href="metas.php" class="menu-item <?php echo $active_menu === 'metas' ? 'active' : ''; ?>">
        <span class="ico">🎯</span> Metas
    </a>
    <a href="ranking.php" class="menu-item <?php echo $active_menu === 'ranking' ? 'active' : ''; ?>">
        <span class="ico">🏆</span> Ranking
    </a>
    <a href="perfil.php" class="menu-item <?php echo $active_menu === 'perfil' ? 'active' : ''; ?>">
        <span class="ico">👤</span> Perfil
    </a>

    <div class="sidebar-section-title">Administração</div>
    <a href="admin.php" class="menu-item <?php echo $active_menu === 'admin' ? 'active' : ''; ?>">
        <span class="ico">⚙️</span> Painel Admin
    </a>

    <div class="sidebar-section-title">Conta</div>
    <a href="index.php" class="menu-item">
        <span class="ico">🚪</span> Sair
    </a>

    <div class="sidebar-user">
        <div class="avatar" style="background:<?php echo $usuario_logado['avatar_cor']; ?>">
            <?php echo $usuario_logado['iniciais']; ?>
        </div>
        <div>
            <div class="u-name"><?php echo htmlspecialchars($usuario_logado['nome']); ?></div>
            <div class="u-role">Nível <?php echo $usuario_logado['nivel']; ?></div>
        </div>
    </div>
</aside>
