<?php
require_once __DIR__ . '/includes/config.php';
$usuario_logado = exigir_admin();
$meu_id = $usuario_logado['id'];

// ---- Ações (POST + CSRF) ----
if (metodo_post()) {
    csrf_exigir();
    $acao = post_str('acao');
    $alvo_id = post_int('id');
    $alvo = $alvo_id > 0 ? admin_buscar_usuario($alvo_id) : null;

    if (!$alvo) {
        flash('error', 'Usuário não encontrado.');
    } elseif ($alvo_id === $meu_id && in_array($acao, ['ativar', 'desativar', 'remover'], true)) {
        flash('error', 'Você não pode alterar o status nem remover a sua própria conta por aqui.');
    } elseif ($acao === 'ativar') {
        admin_usuario_alterar_status($alvo_id, 'ativo');
        flash('success', 'Conta de ' . $alvo['nome'] . ' ativada.');
    } elseif ($acao === 'desativar') {
        admin_usuario_alterar_status($alvo_id, 'inativo');
        flash('success', 'Conta de ' . $alvo['nome'] . ' desativada. Ela não poderá mais entrar.');
    } elseif ($acao === 'remover') {
        admin_usuario_remover($alvo_id);
        flash('success', 'Conta de ' . $alvo['nome'] . ' removida definitivamente.');
    } else {
        flash('error', 'Ação inválida.');
    }

    $volta = 'admin_usuarios.php';
    $q = post_str('q');
    $st = post_str('st');
    $params = [];
    if ($q !== '') { $params['q'] = $q; }
    if ($st !== '') { $params['st'] = $st; }
    if ($params) { $volta .= '?' . http_build_query($params); }
    redirecionar($volta);
}

$busca = get_str('q');
$filtro_status = get_str('st');
$usuarios = admin_listar_usuarios($busca, $filtro_status);

$page_title = 'Gerenciar Usuários';
$active_menu = 'admin';
$topbar_title = 'Gerenciar Usuários';

require __DIR__ . '/includes/app_top.php';
?>

            <div class="breadcrumb"><a href="admin.php">Painel Admin</a> / Gerenciar Usuários</div>

            <div class="panel-title-row">
                <h2 style="font-size:18px;">Usuários cadastrados (<?= count($usuarios) ?>)</h2>
                <a href="admin_usuario_form.php" class="btn btn-primary btn-sm">+ Novo usuário</a>
            </div>

            <form method="get" action="admin_usuarios.php" class="toolbar">
                <input type="search" name="q" value="<?= e($busca) ?>" placeholder="Buscar por nome ou e-mail" maxlength="100">
                <select name="st">
                    <option value="">Todos os status</option>
                    <?php foreach (STATUS_USUARIO as $k => $rot): ?>
                        <option value="<?= e($k) ?>" <?= $filtro_status === $k ? 'selected' : '' ?>><?= e($rot) ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="btn btn-ghost btn-sm">Filtrar</button>
            </form>

            <div class="card table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>#</th><th>Nome</th><th>E-mail</th><th>Papel</th><th>Nível / XP</th><th>Status</th><th>Cadastro</th><th>Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!$usuarios): ?>
                            <tr><td colspan="8" style="text-align:center;color:var(--muted);">Nenhum usuário encontrado.</td></tr>
                        <?php endif; ?>
                        <?php foreach ($usuarios as $u): $sou_eu = ((int) $u['id'] === $meu_id); ?>
                        <tr>
                            <td>#<?= (int) $u['id'] ?></td>
                            <td><?= e($u['nome']) ?><?= $sou_eu ? ' <span class="badge badge-muted">você</span>' : '' ?></td>
                            <td><?= e($u['email']) ?></td>
                            <td><span class="badge <?= $u['papel'] === 'admin' ? 'badge-primary' : 'badge-muted' ?>"><?= e(PAPEIS[$u['papel']] ?? $u['papel']) ?></span></td>
                            <td>Nível <?= (int) $u['nivel'] ?> · <?= fmt_num($u['xp_total']) ?> XP</td>
                            <td><span class="badge <?= classe_badge_status_usuario($u['status']) ?>"><?= e(STATUS_USUARIO[$u['status']] ?? $u['status']) ?></span></td>
                            <td><?= fmt_data($u['criado_em'], false) ?></td>
                            <td>
                                <div class="table-actions">
                                    <a href="admin_usuario_form.php?id=<?= (int) $u['id'] ?>" class="btn btn-ghost btn-sm">Editar</a>
                                    <?php if (!$sou_eu): ?>
                                    <form method="post" action="admin_usuarios.php" class="inline-form">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                                        <input type="hidden" name="q" value="<?= e($busca) ?>">
                                        <input type="hidden" name="st" value="<?= e($filtro_status) ?>">
                                        <?php if ($u['status'] === 'ativo'): ?>
                                            <button type="submit" name="acao" value="desativar" class="btn btn-ghost btn-sm"
                                                <?= attr_confirmar('Desativar a conta de ' . $u['nome'] . '?') ?>>Desativar</button>
                                        <?php else: ?>
                                            <button type="submit" name="acao" value="ativar" class="btn btn-success btn-sm">Ativar</button>
                                        <?php endif; ?>
                                        <button type="submit" name="acao" value="remover" class="btn btn-danger btn-sm"
                                            <?= attr_confirmar('Remover DEFINITIVAMENTE a conta de ' . $u['nome'] . '? Todo o histórico dela será apagado.') ?>>Remover</button>
                                    </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

<?php require __DIR__ . '/includes/app_bottom.php'; ?>
