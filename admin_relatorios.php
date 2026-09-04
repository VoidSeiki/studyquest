<?php
require_once 'includes/config.php';
$page_title = 'Relatórios e Estatísticas';
$active_menu = 'admin';
require 'includes/header.php';
?>

<div class="app-shell">
    <?php require 'includes/sidebar.php'; ?>

    <div class="main-content">
        <div class="topbar">
            <div style="display:flex; align-items:center; gap:10px;">
                <button class="hamburger">☰</button>
                <h1>Relatórios e Estatísticas</h1>
            </div>
            <div class="topbar-right">
                <div class="avatar" style="background:<?php echo $usuario_logado['avatar_cor']; ?>">
                    <?php echo $usuario_logado['iniciais']; ?>
                </div>
            </div>
        </div>

        <div class="page-body">
            <div class="breadcrumb"><a href="admin.php">Painel Admin</a> / Relatórios e Estatísticas</div>

            <div class="stat-grid">
                <div class="stat-card">
                    <p class="stat-value"><?php echo number_format($admin_estatisticas['total_usuarios'], 0, ',', '.'); ?></p>
                    <p class="stat-label">Usuários cadastrados</p>
                </div>
                <div class="stat-card">
                    <p class="stat-value"><?php echo number_format($admin_estatisticas['atividades_concluidas_mes'], 0, ',', '.'); ?></p>
                    <p class="stat-label">Atividades concluídas / mês</p>
                </div>
                <div class="stat-card">
                    <p class="stat-value"><?php echo number_format($admin_estatisticas['xp_distribuido_mes'], 0, ',', '.'); ?></p>
                    <p class="stat-label">XP distribuído / mês</p>
                </div>
                <div class="stat-card">
                    <p class="stat-value"><?php echo $admin_estatisticas['taxa_conclusao']; ?>%</p>
                    <p class="stat-label">Taxa média de conclusão</p>
                </div>
            </div>

            <div class="card card-pad">
                <div class="panel-title-row">
                    <h2>Matéria mais estudada</h2>
                </div>
                <p style="color:var(--muted); margin-bottom:18px;">
                    <strong style="color:var(--text);"><?php echo $admin_estatisticas['materia_mais_estudada']; ?></strong>
                    concentra o maior número de atividades concluídas neste mês.
                </p>

                <?php
                $materias_stats = [
                    ['nome' => 'Matemática', 'pct' => 82],
                    ['nome' => 'Português', 'pct' => 68],
                    ['nome' => 'História', 'pct' => 54],
                    ['nome' => 'Ciências', 'pct' => 47],
                    ['nome' => 'Inglês', 'pct' => 39],
                ];
                foreach ($materias_stats as $ms): ?>
                <div style="margin-bottom:14px;">
                    <div style="display:flex; justify-content:space-between; font-size:13px; margin-bottom:6px;">
                        <span><?php echo $ms['nome']; ?></span>
                        <span style="color:var(--muted);"><?php echo $ms['pct']; ?>%</span>
                    </div>
                    <div class="progress-track"><div class="progress-fill" style="width:<?php echo $ms['pct']; ?>%"></div></div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<?php require 'includes/footer.php'; ?>
