<?php
require_once __DIR__ . '/includes/config.php';
$usuario_logado = exigir_admin();

// ---- Ações (POST + CSRF) ----
if (metodo_post()) {
    csrf_exigir();
    $acao = post_str('acao');
    $id = post_int('id');
    $existe = $id > 0 ? db_one('SELECT id, titulo FROM atividades WHERE id = ?', [$id]) : null;

    if (!$existe) {
        flash('error', 'Atividade não encontrada.');
    } elseif ($acao === 'publicar' || $acao === 'despublicar') {
        $erro = conteudo_alterar_publicacao($id, $acao === 'publicar');
        if ($erro !== null) {
            flash('error', $erro);
        } else {
            flash('success', $acao === 'publicar' ? 'Atividade publicada.' : 'Atividade despublicada (voltou para rascunho).');
        }
    } elseif ($acao === 'remover') {
        conteudo_remover($id);
        flash('success', 'Atividade "' . $existe['titulo'] . '" removida.');
    } else {
        flash('error', 'Ação inválida.');
    }
    redirecionar('admin_conteudos.php');
}

$busca = get_str('q');
$f_materia = get_int('m');
$f_situacao = get_str('s');
$conteudos = conteudo_lista_admin($busca, $f_materia, $f_situacao);
$materias = listar_materias();

$page_title = 'Gerenciar Conteúdos';
$active_menu = 'admin';
$topbar_title = 'Gerenciar Conteúdos';

require __DIR__ . '/includes/app_top.php';
?>

            <div class="breadcrumb"><a href="admin.php">Painel Admin</a> / Gerenciar Conteúdos</div>

            <div class="panel-title-row">
                <h2 style="font-size:18px;">Conteúdos da plataforma (<?= count($conteudos) ?>)</h2>
                <a href="admin_conteudo_form.php" class="btn btn-primary btn-sm">+ Novo conteúdo</a>
            </div>

            <form method="get" action="admin_conteudos.php" class="toolbar">
                <input type="search" name="q" value="<?= e($busca) ?>" placeholder="Buscar por título" maxlength="100">
                <select name="m">
                    <option value="0">Todas as matérias</option>
                    <?php foreach ($materias as $m): ?>
                        <option value="<?= (int) $m['id'] ?>" <?= $f_materia === (int) $m['id'] ? 'selected' : '' ?>><?= e($m['nome']) ?></option>
                    <?php endforeach; ?>
                </select>
                <select name="s">
                    <option value="">Todas as situações</option>
                    <option value="publicada" <?= $f_situacao === 'publicada' ? 'selected' : '' ?>>Publicadas</option>
                    <option value="rascunho" <?= $f_situacao === 'rascunho' ? 'selected' : '' ?>>Rascunhos</option>
                </select>
                <button type="submit" class="btn btn-ghost btn-sm">Filtrar</button>
            </form>

            <div class="card table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>#</th><th>Título</th><th>Matéria</th><th>Tipo</th><th>Questões</th><th>XP</th><th>Tentativas</th><th>Status</th><th>Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!$conteudos): ?>
                            <tr><td colspan="9" style="text-align:center;color:var(--muted);">Nenhum conteúdo encontrado.</td></tr>
                        <?php endif; ?>
                        <?php foreach ($conteudos as $c): $pub = (int) $c['publicada'] === 1; ?>
                        <tr>
                            <td>#<?= (int) $c['id'] ?></td>
                            <td><?= e($c['titulo']) ?></td>
                            <td><?= e($c['materia']) ?></td>
                            <td><?= e(TIPOS_ATIVIDADE[$c['tipo']] ?? $c['tipo']) ?></td>
                            <td><?= (int) $c['n_questoes'] ?></td>
                            <td><?= (int) $c['xp_recompensa'] ?></td>
                            <td><?= (int) $c['n_tentativas'] ?></td>
                            <td><span class="badge <?= $pub ? 'badge-success' : 'badge-muted' ?>"><?= $pub ? 'Publicado' : 'Rascunho' ?></span></td>
                            <td>
                                <div class="table-actions">
                                    <a href="admin_conteudo_form.php?id=<?= (int) $c['id'] ?>" class="btn btn-ghost btn-sm">Editar</a>
                                    <form method="post" action="admin_conteudos.php" class="inline-form">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                                        <?php if ($pub): ?>
                                            <button type="submit" name="acao" value="despublicar" class="btn btn-ghost btn-sm">Despublicar</button>
                                        <?php else: ?>
                                            <button type="submit" name="acao" value="publicar" class="btn btn-success btn-sm">Publicar</button>
                                        <?php endif; ?>
                                        <button type="submit" name="acao" value="remover" class="btn btn-danger btn-sm"
                                            <?= attr_confirmar('Remover a atividade "' . $c['titulo'] . '"? Questões e tentativas dos alunos serão apagadas (o XP já ganho é mantido).') ?>>Remover</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

<?php require __DIR__ . '/includes/app_bottom.php'; ?>
