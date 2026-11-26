<?php
// Espera $usuario_logado e $active_menu definidos pela página
if (!isset($active_menu)) {
    $active_menu = '';
}
$eh_admin = isset($usuario_logado['papel']) && $usuario_logado['papel'] === 'admin';
?>
<div class="sidebar-overlay"></div>
<aside class="sidebar">
    <div class="brand">
        <span class="logo-dot">🎓</span>
        StudyQuest
    </div>

    <div class="sidebar-section-title">Menu</div>
    <a href="dashboard.php" class="menu-item <?= $active_menu === 'inicio' ? 'active' : '' ?>">
        <span class="ico">🏠</span> Início
    </a>
    <a href="atividades.php" class="menu-item <?= $active_menu === 'atividades' ? 'active' : '' ?>">
        <span class="ico">📚</span> Atividades
    </a>
    <a href="metas.php" class="menu-item <?= $active_menu === 'metas' ? 'active' : '' ?>">
        <span class="ico">🎯</span> Metas
    </a>
    <a href="historico.php" class="menu-item <?= $active_menu === 'historico' ? 'active' : '' ?>">
        <span class="ico">🕘</span> Histórico
    </a>
    <a href="ranking.php" class="menu-item <?= $active_menu === 'ranking' ? 'active' : '' ?>">
        <span class="ico">🏆</span> Ranking
    </a>
    <a href="perfil.php" class="menu-item <?= $active_menu === 'perfil' ? 'active' : '' ?>">
        <span class="ico">👤</span> Perfil
    </a>

    <?php if ($eh_admin): ?>
    <div class="sidebar-section-title">Administração</div>
    <a href="admin.php" class="menu-item <?= $active_menu === 'admin' ? 'active' : '' ?>">
        <span class="ico">⚙️</span> Painel Admin
    </a>
    <?php endif; ?>

    <div class="sidebar-section-title">Conta</div>
    <form method="post" action="logout.php">
        <?= csrf_field() ?>
        <button type="submit" class="menu-item"><span class="ico">🚪</span> Sair</button>
    </form>

    <a href="perfil.php" class="sidebar-user">
        <div class="avatar" style="background:<?= e($usuario_logado['avatar_cor']) ?>">
            <?= e($usuario_logado['iniciais']) ?>
        </div>
        <div>
            <div class="u-name"><?= e($usuario_logado['nome']) ?></div>
            <div class="u-role">Nível <?= (int) $usuario_logado['nivel'] ?><?= $eh_admin ? ' · Admin' : '' ?></div>
        </div>
    </a>
</aside>
