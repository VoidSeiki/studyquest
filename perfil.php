<?php
require_once 'includes/config.php';
$page_title = 'Perfil';
$active_menu = 'perfil';
require 'includes/header.php';
?>

<div class="app-shell">
    <?php require 'includes/sidebar.php'; ?>

    <div class="main-content">
        <div class="topbar">
            <div style="display:flex; align-items:center; gap:10px;">
                <button class="hamburger">☰</button>
                <h1>Perfil do Usuário</h1>
            </div>
            <div class="topbar-right">
                <div class="avatar" style="background:<?php echo $usuario_logado['avatar_cor']; ?>">
                    <?php echo $usuario_logado['iniciais']; ?>
                </div>
            </div>
        </div>

        <div class="page-body">

            <div class="profile-header">
                <div class="avatar"><?php echo $usuario_logado['iniciais']; ?></div>
                <div>
                    <h2><?php echo htmlspecialchars($usuario_logado['nome']); ?></h2>
                    <p><?php echo htmlspecialchars($usuario_logado['email']); ?> · <?php echo htmlspecialchars($usuario_logado['curso']); ?></p>
                    <div class="profile-stats-row">
                        <div><strong>Nível <?php echo $usuario_logado['nivel']; ?></strong><span>Nível atual</span></div>
                        <div><strong><?php echo number_format($usuario_logado['xp_total'], 0, ',', '.'); ?></strong><span>XP total</span></div>
                        <div><strong><?php echo $usuario_logado['conquistas']; ?></strong><span>Conquistas</span></div>
                        <div><strong><?php echo $usuario_logado['sequencia']; ?> dias</strong><span>Sequência</span></div>
                    </div>
                </div>
            </div>

            <div class="grid-2">
                <div>
                    <div class="card card-pad" style="margin-bottom:18px;">
                        <div class="panel-title-row">
                            <h2>Conquistas</h2>
                        </div>
                        <div class="badges-grid">
                            <?php foreach ($conquistas_lista as $c): ?>
                            <div class="badge-card">
                                <div class="bc-ico"><?php echo $c['icone']; ?></div>
                                <strong><?php echo htmlspecialchars($c['nome']); ?></strong>
                                <span><?php echo htmlspecialchars($c['desc']); ?></span>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <div>
                    <div class="card card-pad" style="margin-bottom:18px;">
                        <div class="panel-title-row">
                            <h2>Informações</h2>
                        </div>
                        <div class="info-list">
                            <div class="info-row"><span>Nome</span><span><?php echo htmlspecialchars($usuario_logado['nome']); ?></span></div>
                            <div class="info-row"><span>E-mail</span><span><?php echo htmlspecialchars($usuario_logado['email']); ?></span></div>
                            <div class="info-row"><span>Série</span><span><?php echo htmlspecialchars($usuario_logado['curso']); ?></span></div>
                            <div class="info-row"><span>Membro desde</span><span><?php echo $usuario_logado['membro_desde']; ?></span></div>
                            <div class="info-row"><span>XP total</span><span><?php echo number_format($usuario_logado['xp_total'], 0, ',', '.'); ?></span></div>
                            <div class="info-row"><span>Conquistas</span><span><?php echo $usuario_logado['conquistas']; ?></span></div>
                        </div>
                    </div>
                    <a href="#" class="btn btn-outline btn-block">Editar Perfil</a>
                </div>
            </div>

        </div>
    </div>
</div>

<?php require 'includes/footer.php'; ?>
