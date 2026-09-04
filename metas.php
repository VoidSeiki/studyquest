<?php
require_once 'includes/config.php';
$page_title = 'Metas';
$active_menu = 'metas';
require 'includes/header.php';
?>

<div class="app-shell">
    <?php require 'includes/sidebar.php'; ?>

    <div class="main-content">
        <div class="topbar">
            <div style="display:flex; align-items:center; gap:10px;">
                <button class="hamburger">☰</button>
                <h1>Minhas Metas</h1>
            </div>
            <div class="topbar-right">
                <div class="avatar" style="background:<?php echo $usuario_logado['avatar_cor']; ?>">
                    <?php echo $usuario_logado['iniciais']; ?>
                </div>
            </div>
        </div>

        <div class="page-body">
            <div class="grid-2" style="grid-template-columns: 1fr;">
                <?php foreach ($metas as $m):
                    $pct = min(100, round(($m['atual'] / $m['total']) * 100));
                ?>
                <div class="card card-pad" style="margin-bottom:16px;">
                    <div class="panel-title-row" style="margin-bottom:10px;">
                        <h2 style="font-size:15px;"><?php echo htmlspecialchars($m['titulo']); ?></h2>
                        <span class="badge <?php echo $pct >= 100 ? 'badge-success' : 'badge-primary'; ?>">
                            <?php echo $m['atual']; ?> / <?php echo $m['total']; ?> <?php echo $m['unidade']; ?>
                        </span>
                    </div>
                    <div class="progress-track">
                        <div class="progress-fill <?php echo $pct >= 100 ? 'success' : ''; ?>" style="width:<?php echo $pct; ?>%"></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <div class="cta-banner">
                <div>
                    <h2>Continue progredindo</h2>
                    <p>Cada atividade concluída te aproxima das suas metas da semana.</p>
                </div>
                <a href="atividades.php" class="btn btn-primary">Ver Atividades</a>
            </div>
        </div>
    </div>
</div>

<?php require 'includes/footer.php'; ?>
