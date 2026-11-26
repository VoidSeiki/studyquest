<?php
require_once __DIR__ . '/includes/config.php';
$usuario_logado = exigir_login();
$uid = $usuario_logado['id'];

// Esta página é SOMENTE LEITURA: atualizar, repetir a requisição ou abrir a URL
// de novo apenas exibe o resultado já gravado; nenhum XP é concedido aqui.
$tentativaId = get_int('tentativa');
$r = $tentativaId > 0 ? resultado_tentativa($tentativaId, $uid) : null;
if (!$r) {
    pagina_erro(404, 'Resultado não encontrado', 'Não encontramos este resultado.');
}
if ($r['status'] === 'em_andamento') {
    redirecionar('realizar.php?tentativa=' . $tentativaId);
}

$aprovada = $r['status'] === 'concluida';
$xp = (int) $r['xp_concedido'];
$subiu = $r['nivel_antes'] !== null && $r['nivel_depois'] !== null && (int) $r['nivel_depois'] > (int) $r['nivel_antes'];
$prog = $usuario_logado; // estado atual do usuário (nível, barra de XP, sequência)

$page_title = $aprovada ? 'Recompensa' : 'Resultado';
require __DIR__ . '/includes/header.php';
?>

<div class="reward-wrap">
    <div class="reward-card reward-wide">
        <?php flash_render(); ?>
        <div class="reward-trophy" style="<?= $aprovada ? '' : 'background:linear-gradient(135deg,#94a3b8,#cbd5e1);box-shadow:none;' ?>"><?= $aprovada ? '🏆' : '💪' ?></div>
        <h1><?= $aprovada ? 'Parabéns!' : 'Quase lá!' ?></h1>
        <p class="sub">
            <?= $aprovada ? 'Você foi aprovado em' : 'Você não atingiu a nota mínima em' ?>
            "<?= e($r['titulo']) ?>"
        </p>

        <?php if ($xp > 0): ?>
            <div class="xp-earned">+<?= $xp ?> XP</div>
        <?php else: ?>
            <div class="xp-earned" style="font-size:22px;color:var(--muted);">
                <?= $aprovada ? 'Nenhum XP novo (você já recebeu o XP desta atividade)' : 'Sem XP desta vez' ?>
            </div>
        <?php endif; ?>

        <div class="result-stats">
            <div><strong><?= (int) $r['acertos'] ?>/<?= (int) $r['total_questoes'] ?></strong><span>Acertos</span></div>
            <div><strong><?= (int) $r['percentual'] ?>%</strong><span>Nota (mín. <?= (int) $r['nota_minima'] ?>%)</span></div>
            <div><strong><?= e(fmt_duracao($r['tempo_segundos'])) ?></strong><span>Tempo</span></div>
        </div>

        <?php if ($subiu): ?>
            <div class="reward-badge-unlocked" style="background:#fef3c7;">
                <div class="b-ico">🚀</div>
                <div>
                    <strong>Você subiu para o Nível <?= (int) $r['nivel_depois'] ?>!</strong>
                    <span>Continue assim para chegar ao próximo nível.</span>
                </div>
            </div>
        <?php endif; ?>

        <?php foreach ($r['conquistas'] as $c): ?>
            <div class="reward-badge-unlocked">
                <div class="b-ico"><?= e($c['icone']) ?></div>
                <div>
                    <strong>Conquista desbloqueada: <?= e($c['nome']) ?></strong>
                    <span><?= e($c['descricao']) ?></span>
                </div>
            </div>
        <?php endforeach; ?>

        <div style="text-align:left; margin:6px 0 22px;">
            <div style="display:flex; justify-content:space-between; font-size:13px; margin-bottom:6px;">
                <strong>Nível <?= (int) $prog['nivel'] ?></strong>
                <span style="color:var(--muted);"><?= fmt_num($prog['xp_atual']) ?> / <?= fmt_num($prog['xp_proximo']) ?> XP · 🔥 <?= (int) $prog['sequencia'] ?> dia(s)</span>
            </div>
            <div class="progress-track" style="margin-top:0;"><div class="progress-fill accent" style="width:<?= (int) $prog['xp_pct'] ?>%"></div></div>
        </div>

        <div class="reward-actions">
            <a href="dashboard.php" class="btn btn-primary btn-block">Voltar ao Dashboard</a>
            <a href="atividades.php" class="btn btn-ghost btn-block">Continuar Estudando</a>
            <?php if (!$aprovada): ?>
                <form method="post" action="atividade.php">
                    <?= csrf_field() ?>
                    <input type="hidden" name="atividade_id" value="<?= (int) $r['atividade_id'] ?>">
                    <button type="submit" class="btn btn-outline btn-block">Tentar novamente</button>
                </form>
            <?php endif; ?>
        </div>

        <h2 style="text-align:left;font-size:17px;margin:30px 0 12px;">Revisão das respostas</h2>
        <div class="review-list">
            <?php foreach ($r['revisao'] as $i => $item): ?>
            <div class="review-item <?= $item['acertou'] ? 'ok' : 'erro' ?>">
                <div class="review-q"><?= $item['acertou'] ? '✅' : '❌' ?> <strong><?= $i + 1 ?>.</strong> <?= e($item['enunciado']) ?></div>
                <div class="review-a">
                    Sua resposta: <strong><?= $item['sua'] !== null && $item['sua'] !== '' ? e($item['sua']) : '(sem resposta)' ?></strong>
                    <?php if (!$item['acertou']): ?>
                        · Correta: <strong><?= e($item['gabarito']) ?></strong>
                    <?php endif; ?>
                </div>
                <?php if (!empty($item['explicacao'])): ?>
                    <div class="review-e">💡 <?= e($item['explicacao']) ?></div>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
