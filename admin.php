<?php
require_once 'includes/config.php';
$page_title = 'Painel do Administrador';
$active_menu = 'admin';
require 'includes/header.php';
?>

<div class="app-shell">
    <?php require 'includes/sidebar.php'; ?>

    <div class="main-content">
        <div class="topbar">
            <div style="display:flex; align-items:center; gap:10px;">
                <button class="hamburger">☰</button>
                <h1>Painel do Administrador</h1>
            </div>
            <div class="topbar-right">
                <span class="badge badge-primary">Modo Admin</span>
                <div class="avatar" style="background:<?php echo $usuario_logado['avatar_cor']; ?>">
                    <?php echo $usuario_logado['iniciais']; ?>
                </div>
            </div>
        </div>

        <div class="page-body">

            <div class="stat-mini-grid">
                <div class="stat-mini">
                    <strong><?php echo number_format($admin_estatisticas['total_usuarios'], 0, ',', '.'); ?></strong>
                    <span>Usuários cadastrados</span>
                </div>
                <div class="stat-mini">
                    <strong><?php echo number_format($admin_estatisticas['usuarios_ativos_hoje'], 0, ',', '.'); ?></strong>
                    <span>Ativos hoje</span>
                </div>
                <div class="stat-mini">
                    <strong><?php echo $admin_estatisticas['taxa_conclusao']; ?>%</strong>
                    <span>Taxa de conclusão média</span>
                </div>
            </div>

            <div class="admin-grid">
                <div class="admin-card">
                    <div class="a-ico">👥</div>
                    <h3>Gerenciar Usuários</h3>
                    <p>Visualize, edite status e acompanhe os estudantes cadastrados na plataforma.</p>
                    <a href="admin_usuarios.php" class="btn btn-primary btn-block">Abrir</a>
                </div>
                <div class="admin-card">
                    <div class="a-ico">📚</div>
                    <h3>Gerenciar Conteúdos</h3>
                    <p>Crie, edite e publique atividades, quizzes e vídeo-aulas para os estudantes.</p>
                    <a href="admin_conteudos.php" class="btn btn-primary btn-block">Abrir</a>
                </div>
                <div class="admin-card">
                    <div class="a-ico">📊</div>
                    <h3>Relatórios e Estatísticas</h3>
                    <p>Acompanhe métricas de engajamento, XP distribuído e desempenho geral.</p>
                    <a href="admin_relatorios.php" class="btn btn-primary btn-block">Abrir</a>
                </div>
            </div>

        </div>
    </div>
</div>

<?php require 'includes/footer.php'; ?>
