<?php
require_once __DIR__ . '/includes/config.php';
$usuario_logado = exigir_login();
$uid = $usuario_logado['id'];

garantir_metas_padrao($uid);

if (metodo_post()) {
    csrf_exigir();
    $erros = [];
    $novos = [];
    foreach (TIPOS_META as $tipo => $def) {
        $v = post_int('meta_' . $tipo, -1);
        if ($v < $def['min'] || $v > $def['max']) {
            $erros[] = 'Meta "' . $def['periodo'] . ' (' . $def['unidade'] . ')": informe um valor entre ' . $def['min'] . ' e ' . $def['max'] . '.';
        } else {
            $novos[$tipo] = $v;
        }
    }
    if ($erros) {
        foreach ($erros as $e1) {
            flash('error', $e1);
        }
    } else {
        db_transacao(function () use ($uid, $novos) {
            foreach ($novos as $tipo => $valor) {
                db_exec('UPDATE metas SET alvo = ? WHERE usuario_id = ? AND tipo = ?', [$valor, $uid, $tipo]);
            }
        });
        flash('success', 'Metas atualizadas!');
    }
    redirecionar('metas.php');
}

$page_title = 'Metas';
$active_menu = 'metas';
$topbar_title = 'Minhas Metas';
$metas = metas_do_usuario($uid);

require __DIR__ . '/includes/app_top.php';
?>

            <div class="grid-2" style="grid-template-columns: 1fr;">
                <?php foreach ($metas as $m): ?>
                <div class="card card-pad" style="margin-bottom:16px;">
                    <div class="panel-title-row" style="margin-bottom:10px;">
                        <h2 style="font-size:15px;"><?= e($m['titulo']) ?> <span class="badge badge-muted"><?= e($m['periodo']) ?></span></h2>
                        <span class="badge <?= $m['concluida'] ? 'badge-success' : 'badge-primary' ?>">
                            <?= (int) $m['atual'] ?> / <?= (int) $m['total'] ?> <?= e($m['unidade']) ?>
                        </span>
                    </div>
                    <div class="progress-track">
                        <div class="progress-fill <?= $m['concluida'] ? 'success' : '' ?>" style="width:<?= (int) $m['pct'] ?>%"></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <div class="card card-pad" style="margin-bottom:18px;">
                <div class="panel-title-row"><h2>Ajustar metas</h2></div>
                <form method="post" action="metas.php" class="form-grid">
                    <?= csrf_field() ?>
                    <?php foreach ($metas as $m): $def = TIPOS_META[$m['tipo']]; ?>
                    <div class="field">
                        <label for="meta_<?= e($m['tipo']) ?>"><?= e($def['periodo']) ?>: <?= e(str_replace('%d', '…', $def['rotulo'])) ?></label>
                        <input type="number" id="meta_<?= e($m['tipo']) ?>" name="meta_<?= e($m['tipo']) ?>"
                               min="<?= (int) $def['min'] ?>" max="<?= (int) $def['max'] ?>" value="<?= (int) $m['total'] ?>" required>
                        <div class="field-hint">Entre <?= (int) $def['min'] ?> e <?= (int) $def['max'] ?> (<?= e($def['unidade']) ?>).</div>
                    </div>
                    <?php endforeach; ?>
                    <div class="form-actions"><button type="submit" class="btn btn-primary">Salvar metas</button></div>
                </form>
            </div>

            <div class="cta-banner">
                <div>
                    <h2>Continue progredindo</h2>
                    <p>Cada atividade concluída te aproxima das suas metas da semana.</p>
                </div>
                <a href="atividades.php" class="btn btn-primary">Ver Atividades</a>
            </div>

<?php require __DIR__ . '/includes/app_bottom.php'; ?>
