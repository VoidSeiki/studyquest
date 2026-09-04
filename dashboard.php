<?php
require_once 'includes/config.php';
$page_title = 'Dashboard';
$active_menu = 'inicio';
require 'includes/header.php';

$pct_xp = round(($usuario_logado['xp_atual'] / $usuario_logado['xp_proximo']) * 100);
$pct_meta = round(($usuario_logado['meta_diaria'] / $usuario_logado['meta_objetivo']) * 100);
?>

<div class="app-shell">
    <?php require 'includes/sidebar.php'; ?>

    <div class="main-content">
        <div class="topbar">
            <div style="display:flex; align-items:center; gap:10px;">
                <button class="hamburger">☰</button>
                <h1>Olá, <?php echo explode(' ', $usuario_logado['nome'])[0]; ?> 👋</h1>
            </div>
            <div class="topbar-right">
                <span class="badge badge-warning">🔥 <?php echo $usuario_logado['sequencia']; ?> dias</span>
                <div class="avatar" style="background:<?php echo $usuario_logado['avatar_cor']; ?>">
                    <?php echo $usuario_logado['iniciais']; ?>
                </div>
            </div>
        </div>

        <div class="page-body">

            <div class="cta-banner">
                <div>
                    <h2>Continue sua jornada de hoje</h2>
                    <p>Você já estudou <?php echo $usuario_logado['meta_diaria']; ?> de <?php echo $usuario_logado['meta_objetivo']; ?> minutos. Faltam só mais um pouco!</p>
                </div>
                <a href="atividades.php" class="btn btn-primary">Continuar Estudando</a>
            </div>

            <div class="stat-grid">
                <div class="stat-card">
                    <div class="stat-top">
                        <div class="stat-icon" style="background:var(--primary-light); color:var(--primary);">⭐</div>
                    </div>
                    <p class="stat-value">Nível <?php echo $usuario_logado['nivel']; ?></p>
                    <p class="stat-label"><?php echo number_format($usuario_logado['xp_atual'], 0, ',', '.'); ?> / <?php echo number_format($usuario_logado['xp_proximo'], 0, ',', '.'); ?> XP</p>
                    <div class="progress-track"><div class="progress-fill" style="width:<?php echo $pct_xp; ?>%"></div></div>
                </div>

                <div class="stat-card">
                    <div class="stat-top">
                        <div class="stat-icon" style="background:#fef3c7; color:#b45309;">🔥</div>
                    </div>
                    <p class="stat-value"><?php echo $usuario_logado['sequencia']; ?> dias</p>
                    <p class="stat-label">Sequência atual de estudos</p>
                </div>

                <div class="stat-card">
                    <div class="stat-top">
                        <div class="stat-icon" style="background:#dcfce7; color:#15803d;">🎯</div>
                    </div>
                    <p class="stat-value"><?php echo $usuario_logado['meta_diaria']; ?> / <?php echo $usuario_logado['meta_objetivo']; ?> min</p>
                    <p class="stat-label">Meta diária</p>
                    <div class="progress-track"><div class="progress-fill accent" style="width:<?php echo $pct_meta; ?>%"></div></div>
                </div>

                <div class="stat-card">
                    <div class="stat-top">
                        <div class="stat-icon" style="background:#e0f2fe; color:#0369a1;">🏆</div>
                    </div>
                    <p class="stat-value"><?php echo $usuario_logado['conquistas']; ?></p>
                    <p class="stat-label">Conquistas desbloqueadas</p>
                </div>
            </div>

            <div class="grid-2">
                <div class="card card-pad">
                    <div class="panel-title-row">
                        <h2>Atividades recentes</h2>
                        <a href="atividades.php" class="link-more">Ver todas →</a>
                    </div>

                    <?php foreach (array_slice($atividades, 0, 4) as $a): ?>
                    <div class="mini-activity">
                        <div class="m-ico" style="background:<?php echo $a['cor']; ?>22; color:<?php echo $a['cor']; ?>;"><?php echo $a['icone']; ?></div>
                        <div class="m-info">
                            <strong><?php echo htmlspecialchars($a['titulo']); ?></strong>
                            <span><?php echo htmlspecialchars($a['materia']); ?> · <?php echo $a['duracao']; ?> · +<?php echo $a['xp']; ?> XP</span>
                        </div>
                        <?php if ($a['progresso'] >= 100): ?>
                            <span class="badge badge-success">Concluída</span>
                        <?php elseif ($a['progresso'] > 0): ?>
                            <span class="badge badge-warning">Em andamento</span>
                        <?php else: ?>
                            <a href="atividades.php" class="btn btn-outline btn-sm">Iniciar</a>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                </div>

                <div class="card card-pad">
                    <div class="panel-title-row">
                        <h2>Ranking</h2>
                        <a href="ranking.php" class="link-more">Ver mais →</a>
                    </div>
                    <?php foreach (array_slice($ranking, 0, 5) as $r): ?>
                    <div class="ranking-row <?php echo $r['voce'] ? 'me' : ''; ?>" style="margin-bottom:8px;">
                        <div class="r-pos">#<?php echo $r['pos']; ?></div>
                        <div class="r-info">
                            <strong><?php echo htmlspecialchars($r['nome']); ?></strong>
                            <span>Nível <?php echo $r['nivel']; ?></span>
                        </div>
                        <div class="r-xp"><?php echo number_format($r['xp'], 0, ',', '.'); ?> XP</div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

        </div>
    </div>
</div>

<?php require 'includes/footer.php'; ?>
