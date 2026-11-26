<?php
require_once __DIR__ . '/includes/config.php';
$usuario_logado = exigir_login();
$uid = $usuario_logado['id'];

// ---- POST: iniciar (ou retomar) tentativa. Iniciar NUNCA concede XP. ----
if (metodo_post()) {
    csrf_exigir();
    $atividadeId = post_int('atividade_id');
    $tentativaId = iniciar_tentativa($uid, $atividadeId);
    if ($tentativaId === null) {
        flash('error', 'Esta atividade não está disponível.');
        redirecionar('atividades.php');
    }
    redirecionar('realizar.php?tentativa=' . $tentativaId);
}

$id = get_int('id');
$atividade = $id > 0 ? atividade_publicada($id) : null;
if (!$atividade) {
    pagina_erro(404, 'Atividade não encontrada', 'Esta atividade não existe ou não está publicada.');
}

$historico = historico_atividade_usuario($uid, $id, 5);
$andamento = db_val(
    "SELECT id FROM tentativas WHERE usuario_id = ? AND atividade_id = ? AND status = 'em_andamento' ORDER BY id DESC LIMIT 1",
    [$uid, $id]
);
$ja_ganhou_xp = (int) db_val(
    "SELECT COUNT(*) FROM xp_eventos WHERE usuario_id = ? AND atividade_id = ? AND motivo = 'conclusao'",
    [$uid, $id]
) > 0;

$page_title = $atividade['titulo'];
$active_menu = 'atividades';
$topbar_title = 'Atividade';

require __DIR__ . '/includes/app_top.php';
?>

            <div class="breadcrumb"><a href="atividades.php">Atividades</a> / <?= e($atividade['titulo']) ?></div>

            <div class="grid-2">
                <div class="card card-pad">
                    <div style="display:flex; gap:16px; align-items:flex-start; margin-bottom:16px;">
                        <div class="a-ico" style="width:56px;height:56px;border-radius:14px;display:flex;align-items:center;justify-content:center;font-size:26px;background:<?= e($atividade['cor']) ?>22;color:<?= e($atividade['cor']) ?>;"><?= e($atividade['icone']) ?></div>
                        <div>
                            <h2 style="margin:0 0 6px;"><?= e($atividade['titulo']) ?></h2>
                            <div class="a-meta">
                                <span>📘 <?= e($atividade['materia']) ?></span>
                                <span>🧩 <?= e(TIPOS_ATIVIDADE[$atividade['tipo']] ?? '') ?></span>
                                <span>📊 <?= e(DIFICULDADES[$atividade['dificuldade']] ?? '') ?></span>
                            </div>
                        </div>
                    </div>

                    <?php if ($atividade['descricao'] !== ''): ?>
                        <p style="color:var(--muted); line-height:1.6;"><?= e($atividade['descricao']) ?></p>
                    <?php endif; ?>

                    <div class="info-list" style="margin:16px 0 22px;">
                        <div class="info-row"><span>Questões</span><span><?= (int) $atividade['n_questoes'] ?></span></div>
                        <div class="info-row"><span>Duração estimada</span><span><?= (int) $atividade['duracao_min'] ?> min</span></div>
                        <div class="info-row"><span>Nota mínima para aprovação</span><span><?= (int) $atividade['nota_minima'] ?>%</span></div>
                        <div class="info-row"><span>Recompensa</span><span><?= $ja_ganhou_xp ? 'XP já recebido (treino)' : '+' . (int) $atividade['xp_recompensa'] . ' XP' ?></span></div>
                    </div>

                    <form method="post" action="atividade.php">
                        <?= csrf_field() ?>
                        <input type="hidden" name="atividade_id" value="<?= (int) $atividade['id'] ?>">
                        <button type="submit" class="btn btn-primary">
                            <?= $andamento ? 'Continuar atividade' : ($ja_ganhou_xp ? 'Refazer (sem XP)' : 'Iniciar atividade') ?>
                        </button>
                        <a href="atividades.php" class="btn btn-ghost">Voltar</a>
                    </form>
                </div>

                <div class="card card-pad">
                    <div class="panel-title-row"><h2>Suas tentativas</h2></div>
                    <?php if (!$historico): ?>
                        <p style="color:var(--muted); font-size:14px;">Você ainda não finalizou esta atividade.</p>
                    <?php endif; ?>
                    <?php foreach ($historico as $h): ?>
                        <a href="recompensa.php?tentativa=<?= (int) $h['id'] ?>" class="mini-activity">
                            <div class="m-info">
                                <strong><?= (int) $h['percentual'] ?>% (<?= (int) $h['acertos'] ?>/<?= (int) $h['total_questoes'] ?>)</strong>
                                <span><?= fmt_data($h['finalizada_em']) ?><?= (int) $h['xp_concedido'] > 0 ? ' · +' . (int) $h['xp_concedido'] . ' XP' : '' ?></span>
                            </div>
                            <span class="badge <?= $h['status'] === 'concluida' ? 'badge-success' : 'badge-warning' ?>"><?= $h['status'] === 'concluida' ? 'Aprovada' : 'Não aprovada' ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>

<?php require __DIR__ . '/includes/app_bottom.php'; ?>
