<?php
require_once __DIR__ . '/includes/config.php';
$usuario_logado = exigir_login();
$uid = $usuario_logado['id'];

$tentativaId = get_int('tentativa');
$tentativa = $tentativaId > 0 ? carregar_tentativa($tentativaId, $uid) : null;
if (!$tentativa) {
    pagina_erro(404, 'Tentativa não encontrada', 'Não encontramos esta tentativa de atividade.');
}

// Já finalizada: mostra o resultado (somente leitura, não concede nada).
if ($tentativa['status'] !== 'em_andamento') {
    redirecionar('recompensa.php?tentativa=' . $tentativaId);
}

$url_self = 'realizar.php?tentativa=' . $tentativaId;
$ajax = (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch');

if (metodo_post()) {
    csrf_exigir();
    $acao = post_str('acao');
    $resp = (isset($_POST['resp']) && is_array($_POST['resp'])) ? $_POST['resp'] : [];

    $respondidas = salvar_respostas($tentativa, $resp);

    if ($acao === 'finalizar') {
        $r = finalizar_tentativa($tentativaId, $uid);
        if (isset($r['erro'])) {
            flash('error', 'Não foi possível finalizar a atividade.');
            redirecionar('atividades.php');
        }
        redirecionar('recompensa.php?tentativa=' . $tentativaId);
    }

    if ($ajax) {
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode(['ok' => true, 'respondidas' => $respondidas]);
        exit;
    }

    flash('success', 'Progresso salvo.');
    redirecionar($url_self);
}

$atividade = db_one(
    'SELECT a.*, m.nome AS materia, m.icone, m.cor FROM atividades a JOIN materias m ON m.id = a.materia_id WHERE a.id = ?',
    [(int) $tentativa['atividade_id']]
);
$questoes = questoes_da_atividade((int) $tentativa['atividade_id']);
$respostas = respostas_da_tentativa($tentativaId);
$total = count($questoes);
$respondidas = count($respostas);

$page_title = $atividade['titulo'];
$active_menu = 'atividades';
$topbar_title = 'Realizando atividade';

require __DIR__ . '/includes/app_top.php';
?>

            <div class="breadcrumb"><a href="atividades.php">Atividades</a> / <?= e($atividade['titulo']) ?></div>

            <div class="card card-pad" style="margin-bottom:18px;">
                <div class="panel-title-row" style="margin-bottom:8px;">
                    <h2><?= e($atividade['icone']) ?> <?= e($atividade['titulo']) ?></h2>
                    <span class="badge badge-primary">+<?= (int) $atividade['xp_recompensa'] ?> XP</span>
                </div>
                <?php if ($atividade['descricao'] !== ''): ?>
                    <p style="color:var(--muted); margin:0 0 12px; font-size:14px;"><?= e($atividade['descricao']) ?></p>
                <?php endif; ?>
                <div class="progress-track" style="margin-top:0;"><div class="progress-fill" id="quiz-progress" style="width:<?= $total > 0 ? (int) floor($respondidas * 100 / $total) : 0 ?>%"></div></div>
                <p class="field-hint" style="margin-top:8px;">
                    <span id="quiz-count"><?= (int) $respondidas ?></span> de <?= (int) $total ?> respondidas ·
                    nota mínima <?= (int) $atividade['nota_minima'] ?>% ·
                    <span id="save-status">Suas respostas são salvas automaticamente.</span>
                </p>
            </div>

            <?php if ($atividade['conteudo_texto'] !== null && $atividade['conteudo_texto'] !== ''): ?>
            <div class="card card-pad reading-text" style="margin-bottom:18px;">
                <div class="panel-title-row"><h2>📖 Texto de apoio</h2></div>
                <div><?= nl2br(e($atividade['conteudo_texto'])) ?></div>
            </div>
            <?php endif; ?>

            <?php if ($total === 0): ?>
                <div class="card card-pad empty-state">
                    <div class="empty-ico">🛠️</div>
                    <p>Esta atividade não tem questões no momento.</p>
                    <a href="atividades.php" class="btn btn-primary btn-sm">Voltar</a>
                </div>
            <?php else: ?>
            <form id="form-atividade" method="post" action="<?= e($url_self) ?>">
                <?= csrf_field() ?>

                <?php foreach ($questoes as $i => $q):
                    $qid = (int) $q['id'];
                    $salva = $respostas[$qid] ?? null;
                ?>
                <div class="card card-pad quiz-question" style="margin-bottom:14px;">
                    <div class="q-head"><span class="q-badge"><?= $i + 1 ?></span> <?= e($q['enunciado']) ?></div>

                    <?php if ($q['tipo'] === 'multipla'): ?>
                        <div class="options">
                        <?php foreach ($q['alternativas'] as $alt):
                            $marcada = $salva !== null && $salva['alternativa_id'] !== null && (int) $salva['alternativa_id'] === (int) $alt['id'];
                        ?>
                            <label class="option">
                                <input type="radio" name="resp[<?= $qid ?>]" value="<?= (int) $alt['id'] ?>" <?= $marcada ? 'checked' : '' ?>>
                                <span><?= e($alt['texto']) ?></span>
                            </label>
                        <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="field" style="margin:10px 0 0;">
                            <input type="text" name="resp[<?= $qid ?>]" maxlength="255" placeholder="Digite sua resposta"
                                   value="<?= e($salva !== null ? $salva['resposta_texto'] : '') ?>" autocomplete="off">
                        </div>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>

                <div class="sticky-actions">
                    <button type="submit" name="acao" value="salvar" class="btn btn-ghost">💾 Salvar progresso</button>
                    <button type="submit" name="acao" value="finalizar" class="btn btn-primary"
                            <?= attr_confirmar('Finalizar a atividade? Depois disso não será possível alterar as respostas.') ?>>
                        ✅ Finalizar atividade
                    </button>
                </div>
            </form>
            <?php endif; ?>

<?php require __DIR__ . '/includes/app_bottom.php'; ?>
