<?php
require_once __DIR__ . '/includes/config.php';
$usuario_logado = exigir_login();

$page_title = 'Atividades';
$active_menu = 'atividades';
$topbar_title = 'Atividades de Estudo';

$atividades = listar_atividades_usuario($usuario_logado['id']);
$materias = array_values(array_unique(array_column($atividades, 'materia')));

require __DIR__ . '/includes/app_top.php';
?>

            <?php if (!$atividades): ?>
                <div class="card card-pad empty-state">
                    <div class="empty-ico">📭</div>
                    <p>Nenhuma atividade publicada no momento.</p>
                </div>
            <?php else: ?>
            <div class="filter-row">
                <button type="button" class="chip active" data-filter="todas">Todas</button>
                <?php foreach ($materias as $m): ?>
                    <button type="button" class="chip" data-filter="<?= e($m) ?>"><?= e($m) ?></button>
                <?php endforeach; ?>
            </div>

            <div class="activity-grid">
                <?php foreach ($atividades as $a): ?>
                <div class="activity-card" data-materia="<?= e($a['materia']) ?>">
                    <div class="a-top">
                        <div class="a-ico" style="background:<?= e($a['cor']) ?>22; color:<?= e($a['cor']) ?>;"><?= e($a['icone']) ?></div>
                        <?php if ($a['aprovada']): ?>
                            <span class="badge badge-success">Concluída<?= $a['melhor'] !== null ? ' · ' . (int) $a['melhor'] . '%' : '' ?></span>
                        <?php elseif ($a['tentativa_andamento'] !== null): ?>
                            <span class="badge badge-warning">Em andamento</span>
                        <?php else: ?>
                            <span class="badge badge-muted">Não iniciada</span>
                        <?php endif; ?>
                    </div>

                    <div>
                        <h3><?= e($a['titulo']) ?></h3>
                        <div class="a-meta">
                            <span>📘 <?= e($a['materia']) ?></span>
                            <span>🧩 <?= e($a['tipo']) ?></span>
                            <span>⏱ <?= e($a['duracao']) ?></span>
                            <span>📊 <?= e($a['dificuldade']) ?></span>
                            <span>❓ <?= (int) $a['n_questoes'] ?> questões</span>
                        </div>
                    </div>

                    <?php if ($a['tentativa_andamento'] !== null): ?>
                    <div class="progress-track"><div class="progress-fill" style="width:<?= (int) $a['progresso'] ?>%"></div></div>
                    <?php endif; ?>

                    <div class="a-footer">
                        <span class="xp-tag"><?= $a['aprovada'] ? 'XP já recebido' : '+' . (int) $a['xp'] . ' XP' ?></span>
                        <?php if ($a['tentativa_andamento'] !== null): ?>
                            <a href="realizar.php?tentativa=<?= (int) $a['tentativa_andamento'] ?>" class="btn btn-primary btn-sm">Continuar</a>
                        <?php elseif ($a['aprovada']): ?>
                            <a href="atividade.php?id=<?= (int) $a['id'] ?>" class="btn btn-ghost btn-sm">Revisar</a>
                        <?php else: ?>
                            <a href="atividade.php?id=<?= (int) $a['id'] ?>" class="btn btn-primary btn-sm">Iniciar</a>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

<?php require __DIR__ . '/includes/app_bottom.php'; ?>
