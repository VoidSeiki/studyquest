<?php
require_once __DIR__ . '/includes/config.php';
$usuario_logado = exigir_login();
$uid = $usuario_logado['id'];

$page_title = 'Dashboard';
$active_menu = 'inicio';
$primeiro_nome = explode(' ', $usuario_logado['nome'])[0];
$topbar_title = 'Olá, ' . $primeiro_nome . ' 👋';
$topbar_extra = '<span class="badge badge-warning">🔥 ' . (int) $usuario_logado['sequencia'] . ' dias</span>';

$pct_xp = $usuario_logado['xp_pct'];
$pct_meta = (int) min(100, floor($usuario_logado['meta_diaria_seg'] * 100 / max(1, $usuario_logado['meta_objetivo'] * 60)));

$recentes = array_slice(historico_usuario($uid, 4), 0, 4);
$ranking = ranking_lista(5, $uid);
$metas = metas_do_usuario($uid);
$semana = estudo_ultimos_dias($uid, 7);
$max_min = 1;
foreach ($semana as $d) {
    $max_min = max($max_min, $d['minutos']);
}
$tempo_total = segundos_estudo_total($uid);
$total_concluidas = (int) db_val("SELECT COUNT(DISTINCT atividade_id) FROM tentativas WHERE usuario_id = ? AND status = 'concluida'", [$uid]);

$andamento = tentativa_em_andamento_usuario($uid);
$sugerida = $andamento ? null : proxima_atividade_sugerida($uid);
if ($andamento) {
    $cta_texto = 'Você tem uma atividade em andamento: ' . $andamento['titulo'];
    $cta_link = 'realizar.php?tentativa=' . (int) $andamento['id'];
    $cta_botao = 'Continuar Estudando';
} elseif ($sugerida) {
    $cta_texto = 'Que tal começar "' . $sugerida['titulo'] . '"?';
    $cta_link = 'atividade.php?id=' . (int) $sugerida['id'];
    $cta_botao = 'Começar Atividade';
} else {
    $cta_texto = 'Você concluiu todas as atividades disponíveis. Revise quando quiser!';
    $cta_link = 'atividades.php';
    $cta_botao = 'Ver Atividades';
}

require __DIR__ . '/includes/app_top.php';
?>

            <div class="cta-banner">
                <div>
                    <h2>Continue sua jornada de hoje</h2>
                    <p>
                        Hoje você estudou <?= (int) $usuario_logado['meta_diaria'] ?> de <?= (int) $usuario_logado['meta_objetivo'] ?> minutos.
                        <?= e($cta_texto) ?>
                    </p>
                </div>
                <a href="<?= e($cta_link) ?>" class="btn btn-primary"><?= e($cta_botao) ?></a>
            </div>

            <div class="stat-grid">
                <div class="stat-card">
                    <div class="stat-top">
                        <div class="stat-icon" style="background:var(--primary-light); color:var(--primary);">⭐</div>
                    </div>
                    <p class="stat-value">Nível <?= (int) $usuario_logado['nivel'] ?></p>
                    <p class="stat-label"><?= fmt_num($usuario_logado['xp_atual']) ?> / <?= fmt_num($usuario_logado['xp_proximo']) ?> XP · <?= fmt_num($usuario_logado['xp_total']) ?> XP no total</p>
                    <div class="progress-track"><div class="progress-fill" style="width:<?= (int) $pct_xp ?>%"></div></div>
                </div>

                <div class="stat-card">
                    <div class="stat-top">
                        <div class="stat-icon" style="background:#fef3c7; color:#b45309;">🔥</div>
                    </div>
                    <p class="stat-value"><?= (int) $usuario_logado['sequencia'] ?> dias</p>
                    <p class="stat-label">Sequência atual (recorde: <?= (int) $usuario_logado['maior_sequencia'] ?>)</p>
                </div>

                <div class="stat-card">
                    <div class="stat-top">
                        <div class="stat-icon" style="background:#dcfce7; color:#15803d;">🎯</div>
                    </div>
                    <p class="stat-value"><?= (int) $usuario_logado['meta_diaria'] ?> / <?= (int) $usuario_logado['meta_objetivo'] ?> min</p>
                    <p class="stat-label">Meta diária</p>
                    <div class="progress-track"><div class="progress-fill accent" style="width:<?= (int) $pct_meta ?>%"></div></div>
                </div>

                <div class="stat-card">
                    <div class="stat-top">
                        <div class="stat-icon" style="background:#e0f2fe; color:#0369a1;">🏆</div>
                    </div>
                    <p class="stat-value"><?= (int) $usuario_logado['conquistas'] ?></p>
                    <p class="stat-label">Conquistas desbloqueadas</p>
                </div>
            </div>

            <div class="grid-2">
                <div class="card card-pad">
                    <div class="panel-title-row">
                        <h2>Atividades recentes</h2>
                        <a href="historico.php" class="link-more">Ver histórico →</a>
                    </div>

                    <?php if (!$recentes): ?>
                        <div class="empty-state">
                            <div class="empty-ico">📚</div>
                            <p>Você ainda não concluiu nenhuma atividade.</p>
                            <a href="atividades.php" class="btn btn-primary btn-sm">Ver atividades</a>
                        </div>
                    <?php endif; ?>

                    <?php foreach ($recentes as $a): ?>
                    <a href="recompensa.php?tentativa=<?= (int) $a['id'] ?>" class="mini-activity">
                        <div class="m-ico" style="background:<?= e($a['cor']) ?>22; color:<?= e($a['cor']) ?>;"><?= e($a['icone']) ?></div>
                        <div class="m-info">
                            <strong><?= e($a['titulo']) ?></strong>
                            <span><?= e($a['materia']) ?> · <?= (int) $a['percentual'] ?>% · <?= fmt_data($a['finalizada_em']) ?><?= (int) $a['xp_concedido'] > 0 ? ' · +' . (int) $a['xp_concedido'] . ' XP' : '' ?></span>
                        </div>
                        <?php if ($a['status'] === 'concluida'): ?>
                            <span class="badge badge-success">Aprovada</span>
                        <?php else: ?>
                            <span class="badge badge-warning">Não aprovada</span>
                        <?php endif; ?>
                    </a>
                    <?php endforeach; ?>
                </div>

                <div class="card card-pad">
                    <div class="panel-title-row">
                        <h2>Ranking</h2>
                        <a href="ranking.php" class="link-more">Ver mais →</a>
                    </div>
                    <?php if (!$ranking): ?>
                        <p style="color:var(--muted); font-size:14px;">Ainda não há alunos no ranking.</p>
                    <?php endif; ?>
                    <?php foreach ($ranking as $r): ?>
                    <div class="ranking-row <?= $r['voce'] ? 'me' : '' ?>" style="margin-bottom:8px;">
                        <div class="r-pos">#<?= (int) $r['pos'] ?></div>
                        <div class="r-info">
                            <strong><?= e($r['nome']) ?></strong>
                            <span>Nível <?= (int) $r['nivel'] ?></span>
                        </div>
                        <div class="r-xp"><?= fmt_num($r['xp']) ?> XP</div>
                    </div>
                    <?php endforeach; ?>
                    <?php if ($usuario_logado['papel'] === 'admin'): ?>
                        <p class="field-hint">Contas administrativas não participam do ranking.</p>
                    <?php endif; ?>
                </div>
            </div>

            <div class="grid-2" style="margin-top:18px;">
                <div class="card card-pad">
                    <div class="panel-title-row">
                        <h2>Tempo de estudo (7 dias)</h2>
                        <span class="badge badge-primary">Total: <?= e(fmt_duracao($tempo_total)) ?></span>
                    </div>
                    <div class="chart-bars" aria-label="Minutos estudados por dia">
                        <?php foreach ($semana as $d):
                            $h = $d['minutos'] > 0 ? max(6, (int) round($d['minutos'] * 100 / $max_min)) : 3;
                        ?>
                        <div class="bar-col" title="<?= (int) $d['minutos'] ?> min em <?= e(fmt_data($d['data'], false)) ?>">
                            <span class="bar-val"><?= (int) $d['minutos'] ?></span>
                            <div class="bar" style="height:<?= (int) $h ?>%"></div>
                            <span class="bar-label"><?= e($d['rotulo']) ?></span>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <p class="field-hint" style="margin-top:12px;">
                        <?= (int) $total_concluidas ?> atividade(s) concluída(s) com aprovação · valores em minutos.
                    </p>
                </div>

                <div class="card card-pad">
                    <div class="panel-title-row">
                        <h2>Metas</h2>
                        <a href="metas.php" class="link-more">Ajustar →</a>
                    </div>
                    <?php foreach ($metas as $m): ?>
                    <div style="margin-bottom:14px;">
                        <div style="display:flex; justify-content:space-between; font-size:13px; margin-bottom:6px; gap:8px;">
                            <span><?= e($m['titulo']) ?></span>
                            <span style="color:var(--muted); white-space:nowrap;"><?= (int) $m['atual'] ?>/<?= (int) $m['total'] ?> <?= e($m['unidade']) ?></span>
                        </div>
                        <div class="progress-track" style="margin-top:0;"><div class="progress-fill <?= $m['concluida'] ? 'success' : '' ?>" style="width:<?= (int) $m['pct'] ?>%"></div></div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

<?php require __DIR__ . '/includes/app_bottom.php'; ?>
