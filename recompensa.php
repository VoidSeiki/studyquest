<?php
require_once 'includes/config.php';
$page_title = 'Recompensa';

// Descobre qual atividade "foi concluída" (simulado) para mostrar dados coerentes
$atividade_escolhida = $atividades[0];
if (isset($_GET['atividade'])) {
    foreach ($atividades as $a) {
        if ($a['id'] == (int) $_GET['atividade']) {
            $atividade_escolhida = $a;
            break;
        }
    }
}

require 'includes/header.php';
?>

<div class="reward-wrap">
    <div class="reward-card">
        <div class="reward-trophy">🏆</div>
        <h1>Parabéns!</h1>
        <p class="sub">Você concluiu "<?php echo htmlspecialchars($atividade_escolhida['titulo']); ?>"</p>

        <div class="xp-earned">+<?php echo $atividade_escolhida['xp']; ?> XP</div>

        <div class="reward-badge-unlocked">
            <div class="b-ico">🔥</div>
            <div>
                <strong>Conquista desbloqueada: Sequência de Fogo</strong>
                <span>Você estudou 8 dias seguidos. Continue assim!</span>
            </div>
        </div>

        <div class="reward-actions">
            <a href="dashboard.php" class="btn btn-primary btn-block">Voltar ao Dashboard</a>
            <a href="atividades.php" class="btn btn-ghost btn-block">Continuar Estudando</a>
        </div>
    </div>
</div>

<?php require 'includes/footer.php'; ?>
