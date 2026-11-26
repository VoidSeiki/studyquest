<?php
require_once __DIR__ . '/includes/config.php';

$publico = isset($_GET['public']) && $_GET['public'] === '1';
$page_title = $publico ? 'Ranking Público' : 'Ranking';
$active_menu = 'ranking';

if (!$publico) {
    $usuario_logado = exigir_login();
    $uid = $usuario_logado['id'];
    $topbar_title = 'Ranking';
} else {
    $uid = usuario_logado_id();
    $usuario_logado = null;
}

$ranking = ranking_lista(10, $uid);
$top = [];
$resto = [];
foreach ($ranking as $r) {
    if ($r['fora_do_top']) {
        $resto[] = $r;
    } elseif (count($top) < 3 && $r['pos'] <= 3) {
        $top[] = $r;
    } else {
        $resto[] = $r;
    }
}

function render_ranking_conteudo(array $top, array $resto): void
{
    if (!$top && !$resto) {
        echo '<div class="card card-pad empty-state"><div class="empty-ico">🏆</div><p>O ranking ainda está vazio. Conclua atividades para entrar nele!</p></div>';
        return;
    }
    if ($top) {
        // Ordem visual do pódio: 2º, 1º, 3º
        $ordem = [];
        if (isset($top[1])) { $ordem[] = [$top[1], 'silver', '🥈']; }
        $ordem[] = [$top[0], 'gold', '🥇'];
        if (isset($top[2])) { $ordem[] = [$top[2], 'bronze', '🥉']; }
        echo '<div class="ranking-podium">';
        foreach ($ordem as $item) {
            [$r, $classe, $medalha] = $item;
            echo '<div class="podium-item ' . $classe . '">';
            echo '<div class="p-medal">' . $medalha . '</div>';
            echo '<div class="p-avatar">' . e(mb_substr($r['nome'], 0, 1)) . '</div>';
            echo '<div class="p-block"><div class="p-name">' . e($r['nome']) . '</div>';
            echo '<div class="p-xp">' . fmt_num($r['xp']) . ' XP</div></div>';
            echo '</div>';
        }
        echo '</div>';
    }
    echo '<div class="ranking-list">';
    foreach ($resto as $r) {
        if ($r['fora_do_top']) {
            echo '<div class="ranking-gap">⋯</div>';
        }
        echo '<div class="ranking-row ' . ($r['voce'] ? 'me' : '') . '">';
        echo '<div class="r-pos">#' . (int) $r['pos'] . '</div>';
        echo '<div class="avatar" style="width:34px;height:34px;font-size:12px;">' . e(mb_substr($r['nome'], 0, 1)) . '</div>';
        echo '<div class="r-info"><strong>' . e($r['nome']) . '</strong><span>Nível ' . (int) $r['nivel'] . '</span></div>';
        echo '<div class="r-xp">' . fmt_num($r['xp']) . ' XP</div>';
        echo '</div>';
    }
    echo '</div>';
}

if ($publico):
    require __DIR__ . '/includes/header.php';
    $logado = usuario_atual() !== null;
?>

<div class="container" style="padding-top:24px;">
    <header class="landing-header">
        <a href="index.php" class="brand">
            <span class="logo-dot">🎓</span> StudyQuest
        </a>
        <nav class="landing-nav-actions">
            <?php if ($logado): ?>
                <a href="dashboard.php" class="btn btn-primary">Ir para o Dashboard</a>
            <?php else: ?>
                <a href="login.php?tab=login" class="btn btn-outline">Entrar</a>
                <a href="login.php?tab=cadastro" class="btn btn-primary">Cadastrar</a>
            <?php endif; ?>
        </nav>
    </header>

    <div style="max-width:640px; margin: 20px auto 60px;">
        <h1 style="text-align:center; font-size:26px;">Ranking Público</h1>
        <p style="text-align:center; color:var(--muted); margin-bottom:30px;">
            Confira os estudantes com melhor desempenho no StudyQuest.
        </p>
        <?php render_ranking_conteudo($top, $resto); ?>
        <?php if (!$logado): ?>
        <div style="text-align:center; margin-top:30px;">
            <a href="login.php?tab=cadastro" class="btn btn-primary">Criar minha conta e entrar na disputa</a>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>

<?php else:
    require __DIR__ . '/includes/app_top.php';
?>
            <div style="max-width:640px; margin: 0 auto;">
                <?php render_ranking_conteudo($top, $resto); ?>
                <?php if ($usuario_logado['papel'] === 'admin'): ?>
                    <p class="field-hint" style="text-align:center;margin-top:16px;">Contas administrativas não participam do ranking.</p>
                <?php endif; ?>
            </div>
<?php require __DIR__ . '/includes/app_bottom.php'; ?>
<?php endif; ?>
