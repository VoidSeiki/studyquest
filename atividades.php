<?php
require_once 'includes/config.php';
$page_title = 'Atividades';
$active_menu = 'atividades';
require 'includes/header.php';

$materias = array_unique(array_column($atividades, 'materia'));
?>

<div class="app-shell">
    <?php require 'includes/sidebar.php'; ?>

    <div class="main-content">
        <div class="topbar">
            <div style="display:flex; align-items:center; gap:10px;">
                <button class="hamburger">☰</button>
                <h1>Atividades de Estudo</h1>
            </div>
            <div class="topbar-right">
                <div class="avatar" style="background:<?php echo $usuario_logado['avatar_cor']; ?>">
                    <?php echo $usuario_logado['iniciais']; ?>
                </div>
            </div>
        </div>

        <div class="page-body">

            <div class="filter-row">
                <button class="chip active" data-filter="todas">Todas</button>
                <?php foreach ($materias as $m): ?>
                    <button class="chip" data-filter="<?php echo htmlspecialchars($m); ?>"><?php echo htmlspecialchars($m); ?></button>
                <?php endforeach; ?>
            </div>

            <div class="activity-grid">
                <?php foreach ($atividades as $a): ?>
                <div class="activity-card" data-materia="<?php echo htmlspecialchars($a['materia']); ?>">
                    <div class="a-top">
                        <div class="a-ico" style="background:<?php echo $a['cor']; ?>22; color:<?php echo $a['cor']; ?>;"><?php echo $a['icone']; ?></div>
                        <?php if ($a['progresso'] >= 100): ?>
                            <span class="badge badge-success">Concluída</span>
                        <?php elseif ($a['progresso'] > 0): ?>
                            <span class="badge badge-warning">Em andamento</span>
                        <?php else: ?>
                            <span class="badge badge-muted">Não iniciada</span>
                        <?php endif; ?>
                    </div>

                    <div>
                        <h3><?php echo htmlspecialchars($a['titulo']); ?></h3>
                        <div class="a-meta">
                            <span>📘 <?php echo htmlspecialchars($a['materia']); ?></span>
                            <span>⏱ <?php echo $a['duracao']; ?></span>
                            <span>📊 <?php echo $a['dificuldade']; ?></span>
                        </div>
                    </div>

                    <?php if ($a['progresso'] > 0 && $a['progresso'] < 100): ?>
                    <div class="progress-track"><div class="progress-fill" style="width:<?php echo $a['progresso']; ?>%"></div></div>
                    <?php endif; ?>

                    <div class="a-footer">
                        <span class="xp-tag">+<?php echo $a['xp']; ?> XP</span>
                        <?php if ($a['progresso'] >= 100): ?>
                            <a href="recompensa.php?atividade=<?php echo $a['id']; ?>" class="btn btn-ghost btn-sm">Revisar</a>
                        <?php else: ?>
                            <a href="recompensa.php?atividade=<?php echo $a['id']; ?>" class="btn btn-primary btn-sm">
                                <?php echo $a['progresso'] > 0 ? 'Continuar' : 'Iniciar'; ?>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

        </div>
    </div>
</div>

<?php require 'includes/footer.php'; ?>
