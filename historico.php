<?php
require_once __DIR__ . '/includes/config.php';
$usuario_logado = exigir_login();
$uid = $usuario_logado['id'];

$page_title = 'Histórico';
$active_menu = 'historico';
$topbar_title = 'Histórico de Atividades';

$historico = historico_usuario($uid, 200);
$total_xp = 0;
$aprovadas = 0;
foreach ($historico as $h) {
    $total_xp += (int) $h['xp_concedido'];
    if ($h['status'] === 'concluida') {
        $aprovadas++;
    }
}
$tempo_total = segundos_estudo_total($uid);

require __DIR__ . '/includes/app_top.php';
?>

            <div class="stat-mini-grid">
                <div class="stat-mini"><strong><?= count($historico) ?></strong><span>Tentativas finalizadas</span></div>
                <div class="stat-mini"><strong><?= (int) $aprovadas ?></strong><span>Aprovações</span></div>
                <div class="stat-mini"><strong><?= e(fmt_duracao($tempo_total)) ?></strong><span>Tempo total de estudo</span></div>
            </div>

            <?php if (!$historico): ?>
                <div class="card card-pad empty-state">
                    <div class="empty-ico">🕘</div>
                    <p>Seu histórico aparecerá aqui depois da primeira atividade.</p>
                    <a href="atividades.php" class="btn btn-primary btn-sm">Ver atividades</a>
                </div>
            <?php else: ?>
            <div class="card table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Data</th><th>Atividade</th><th>Matéria</th><th>Nota</th><th>Tempo</th><th>XP</th><th>Resultado</th><th></th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($historico as $h): ?>
                        <tr>
                            <td><?= fmt_data($h['finalizada_em']) ?></td>
                            <td><?= e($h['titulo']) ?></td>
                            <td><?= e($h['icone']) ?> <?= e($h['materia']) ?></td>
                            <td><?= (int) $h['percentual'] ?>% (<?= (int) $h['acertos'] ?>/<?= (int) $h['total_questoes'] ?>)</td>
                            <td><?= e(fmt_duracao($h['tempo_segundos'])) ?></td>
                            <td><?= (int) $h['xp_concedido'] > 0 ? '+' . (int) $h['xp_concedido'] : '—' ?></td>
                            <td><span class="badge <?= $h['status'] === 'concluida' ? 'badge-success' : 'badge-warning' ?>"><?= $h['status'] === 'concluida' ? 'Aprovada' : 'Não aprovada' ?></span></td>
                            <td><a class="link-more" href="recompensa.php?tentativa=<?= (int) $h['id'] ?>">Detalhes</a></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>

<?php require __DIR__ . '/includes/app_bottom.php'; ?>
