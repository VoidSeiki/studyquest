<?php
require_once __DIR__ . '/includes/config.php';
$usuario_logado = exigir_login();
$uid = $usuario_logado['id'];

$page_title = 'Perfil';
$active_menu = 'perfil';
$topbar_title = 'Perfil do Usuário';

$conquistas_lista = conquistas_do_usuario($uid);
$recentes = historico_usuario($uid, 5);
$tempo_total = segundos_estudo_total($uid);
$concluidas = (int) db_val("SELECT COUNT(DISTINCT atividade_id) FROM tentativas WHERE usuario_id = ? AND status = 'concluida'", [$uid]);

require __DIR__ . '/includes/app_top.php';
?>

            <div class="profile-header">
                <div class="avatar" style="background:rgba(255,255,255,.25);"><?= e($usuario_logado['iniciais']) ?></div>
                <div>
                    <h2><?= e($usuario_logado['nome']) ?></h2>
                    <p><?= e($usuario_logado['email']) ?> · <?= e($usuario_logado['curso']) ?><?= $usuario_logado['papel'] === 'admin' ? ' · Administrador' : '' ?></p>
                    <div class="profile-stats-row">
                        <div><strong>Nível <?= (int) $usuario_logado['nivel'] ?></strong><span>Nível atual</span></div>
                        <div><strong><?= fmt_num($usuario_logado['xp_total']) ?></strong><span>XP total</span></div>
                        <div><strong><?= (int) $usuario_logado['conquistas'] ?></strong><span>Conquistas</span></div>
                        <div><strong><?= (int) $usuario_logado['sequencia'] ?> dias</strong><span>Sequência</span></div>
                    </div>
                </div>
            </div>

            <div class="grid-2">
                <div>
                    <div class="card card-pad" style="margin-bottom:18px;">
                        <div class="panel-title-row">
                            <h2>Conquistas</h2>
                            <span class="badge badge-primary"><?= (int) $usuario_logado['conquistas'] ?> / <?= count($conquistas_lista) ?></span>
                        </div>
                        <div class="badges-grid">
                            <?php foreach ($conquistas_lista as $c): ?>
                            <div class="badge-card <?= $c['desbloqueada'] ? '' : 'locked' ?>" title="<?= $c['desbloqueada'] ? 'Desbloqueada em ' . e(fmt_data($c['em'], false)) : 'Ainda bloqueada' ?>">
                                <div class="bc-ico"><?= $c['desbloqueada'] ? e($c['icone']) : '🔒' ?></div>
                                <strong><?= e($c['nome']) ?></strong>
                                <span><?= e($c['desc']) ?></span>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="card card-pad" style="margin-bottom:18px;">
                        <div class="panel-title-row">
                            <h2>Últimas atividades</h2>
                            <a href="historico.php" class="link-more">Ver histórico →</a>
                        </div>
                        <?php if (!$recentes): ?>
                            <p style="color:var(--muted); font-size:14px;">Nenhuma atividade finalizada ainda.</p>
                        <?php endif; ?>
                        <?php foreach ($recentes as $h): ?>
                        <a href="recompensa.php?tentativa=<?= (int) $h['id'] ?>" class="mini-activity">
                            <div class="m-ico" style="background:<?= e($h['cor']) ?>22; color:<?= e($h['cor']) ?>;"><?= e($h['icone']) ?></div>
                            <div class="m-info">
                                <strong><?= e($h['titulo']) ?></strong>
                                <span><?= (int) $h['percentual'] ?>% · <?= fmt_data($h['finalizada_em']) ?></span>
                            </div>
                            <span class="badge <?= $h['status'] === 'concluida' ? 'badge-success' : 'badge-warning' ?>"><?= $h['status'] === 'concluida' ? 'Aprovada' : 'Não aprovada' ?></span>
                        </a>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div>
                    <div class="card card-pad" style="margin-bottom:18px;">
                        <div class="panel-title-row">
                            <h2>Informações</h2>
                        </div>
                        <div class="info-list">
                            <div class="info-row"><span>Nome</span><span><?= e($usuario_logado['nome']) ?></span></div>
                            <div class="info-row"><span>E-mail</span><span><?= e($usuario_logado['email']) ?></span></div>
                            <div class="info-row"><span>Série</span><span><?= e($usuario_logado['curso']) ?></span></div>
                            <div class="info-row"><span>Membro desde</span><span><?= e($usuario_logado['membro_desde']) ?></span></div>
                            <div class="info-row"><span>XP total</span><span><?= fmt_num($usuario_logado['xp_total']) ?></span></div>
                            <div class="info-row"><span>Atividades concluídas</span><span><?= (int) $concluidas ?></span></div>
                            <div class="info-row"><span>Tempo de estudo</span><span><?= e(fmt_duracao($tempo_total)) ?></span></div>
                            <div class="info-row"><span>Maior sequência</span><span><?= (int) $usuario_logado['maior_sequencia'] ?> dias</span></div>
                        </div>
                    </div>
                    <a href="perfil_editar.php" class="btn btn-outline btn-block">Editar Perfil</a>
                </div>
            </div>

<?php require __DIR__ . '/includes/app_bottom.php'; ?>
