<?php
require_once 'includes/config.php';
$page_title = 'Ranking';
$active_menu = 'ranking';
$publico = isset($_GET['public']) && $_GET['public'] == '1';

require 'includes/header.php';

$top3 = array_slice($ranking, 0, 3);
$resto = array_slice($ranking, 3);

function render_ranking_conteudo($ranking, $top3, $resto) {
?>
    <div class="ranking-podium">
        <div class="podium-item silver">
            <div class="p-medal">🥈</div>
            <div class="p-avatar"><?php echo mb_substr($top3[1]['nome'], 0, 1); ?></div>
            <div class="p-block">
                <div class="p-name"><?php echo htmlspecialchars($top3[1]['nome']); ?></div>
                <div class="p-xp"><?php echo number_format($top3[1]['xp'], 0, ',', '.'); ?> XP</div>
            </div>
        </div>
        <div class="podium-item gold">
            <div class="p-medal">🥇</div>
            <div class="p-avatar"><?php echo mb_substr($top3[0]['nome'], 0, 1); ?></div>
            <div class="p-block">
                <div class="p-name"><?php echo htmlspecialchars($top3[0]['nome']); ?></div>
                <div class="p-xp"><?php echo number_format($top3[0]['xp'], 0, ',', '.'); ?> XP</div>
            </div>
        </div>
        <div class="podium-item bronze">
            <div class="p-medal">🥉</div>
            <div class="p-avatar"><?php echo mb_substr($top3[2]['nome'], 0, 1); ?></div>
            <div class="p-block">
                <div class="p-name"><?php echo htmlspecialchars($top3[2]['nome']); ?></div>
                <div class="p-xp"><?php echo number_format($top3[2]['xp'], 0, ',', '.'); ?> XP</div>
            </div>
        </div>
    </div>

    <div class="ranking-list">
        <?php foreach ($resto as $r): ?>
        <div class="ranking-row <?php echo $r['voce'] ? 'me' : ''; ?>">
            <div class="r-pos">#<?php echo $r['pos']; ?></div>
            <div class="avatar" style="width:34px;height:34px;font-size:12px;">
                <?php echo mb_substr($r['nome'], 0, 1); ?>
            </div>
            <div class="r-info">
                <strong><?php echo htmlspecialchars($r['nome']); ?><?php echo $r['voce'] ? ' (você)' : ''; ?></strong>
                <span>Nível <?php echo $r['nivel']; ?></span>
            </div>
            <div class="r-xp"><?php echo number_format($r['xp'], 0, ',', '.'); ?> XP</div>
        </div>
        <?php endforeach; ?>
    </div>
<?php
}

if ($publico): ?>

<div class="container" style="padding-top:24px;">
    <header class="landing-header">
        <a href="index.php" class="brand">
            <span class="logo-dot">🎓</span> StudyQuest
        </a>
        <nav class="landing-nav-actions">
            <a href="login.php?tab=login" class="btn btn-outline">Entrar</a>
            <a href="login.php?tab=cadastro" class="btn btn-primary">Cadastrar</a>
        </nav>
    </header>

    <div style="max-width:640px; margin: 20px auto 60px;">
        <h1 style="text-align:center; font-size:26px;">Ranking Público</h1>
        <p style="text-align:center; color:var(--muted); margin-bottom:30px;">
            Confira os estudantes com melhor desempenho no StudyQuest.
        </p>
        <?php render_ranking_conteudo($ranking, $top3, $resto); ?>
        <div style="text-align:center; margin-top:30px;">
            <a href="login.php?tab=cadastro" class="btn btn-primary">Criar minha conta e entrar na disputa</a>
        </div>
    </div>
</div>

<?php else: ?>

<div class="app-shell">
    <?php require 'includes/sidebar.php'; ?>

    <div class="main-content">
        <div class="topbar">
            <div style="display:flex; align-items:center; gap:10px;">
                <button class="hamburger">☰</button>
                <h1>Ranking</h1>
            </div>
            <div class="topbar-right">
                <div class="avatar" style="background:<?php echo $usuario_logado['avatar_cor']; ?>">
                    <?php echo $usuario_logado['iniciais']; ?>
                </div>
            </div>
        </div>

        <div class="page-body">
            <div style="max-width:640px; margin: 0 auto;">
                <?php render_ranking_conteudo($ranking, $top3, $resto); ?>
            </div>
        </div>
    </div>
</div>

<?php endif; ?>

<?php require 'includes/footer.php'; ?>
