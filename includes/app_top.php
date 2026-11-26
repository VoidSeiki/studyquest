<?php
// Abre o layout da área logada.
// Espera: $usuario_logado, $page_title, $active_menu e (opcional) $topbar_title, $topbar_extra (HTML já escapado).
require __DIR__ . '/header.php';
?>
<div class="app-shell">
    <?php require __DIR__ . '/sidebar.php'; ?>

    <div class="main-content">
        <div class="topbar">
            <div style="display:flex; align-items:center; gap:10px;">
                <button class="hamburger" type="button" aria-label="Abrir menu">☰</button>
                <h1><?= e($topbar_title ?? $page_title) ?></h1>
            </div>
            <div class="topbar-right">
                <?= $topbar_extra ?? '' ?>
                <a href="perfil.php" class="avatar" style="background:<?= e($usuario_logado['avatar_cor']) ?>" title="Meu perfil">
                    <?= e($usuario_logado['iniciais']) ?>
                </a>
            </div>
        </div>

        <div class="page-body">
            <?php flash_render(); ?>
