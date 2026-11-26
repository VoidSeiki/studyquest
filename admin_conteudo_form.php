<?php
require_once __DIR__ . '/includes/config.php';
$usuario_logado = exigir_admin();

$id = get_int('id');
$editando = $id > 0;
$materias = listar_materias();

if ($editando) {
    $dados = conteudo_carregar($id);
    if (!$dados) {
        pagina_erro(404, 'Conteúdo não encontrado', 'Esta atividade não existe mais.');
    }
} else {
    $dados = conteudo_vazio();
    $dados['questoes'][] = conteudo_questao_vazia();
}
$erros = [];

if (metodo_post()) {
    csrf_exigir();
    $dados = conteudo_normalizar_post($_POST);
    $dados['id'] = $editando ? $id : null;
    $erros = conteudo_validar($dados);

    if (!$erros) {
        $salvoId = conteudo_salvar($editando ? $id : null, $dados, $usuario_logado['id']);
        flash('success', $editando ? 'Atividade atualizada com sucesso.' : 'Atividade criada com sucesso.');
        if (!$dados['publicada']) {
            flash('info', 'A atividade está como rascunho. Publique-a para que os alunos possam fazê-la.');
        }
        redirecionar('admin_conteudos.php');
    }
}

// ---------- Helpers de renderização (mesmo HTML para blocos existentes e para os templates JS) ----------
function render_alt_row($qk, $ak, string $texto, bool $correta): void
{
    ?>
    <div class="alt-row">
        <input type="radio" name="q[<?= e($qk) ?>][correta]" value="<?= e($ak) ?>" <?= $correta ? 'checked' : '' ?> title="Marcar como alternativa correta">
        <input type="text" name="q[<?= e($qk) ?>][alt][<?= e($ak) ?>]" value="<?= e($texto) ?>" maxlength="255" placeholder="Texto da alternativa">
        <button type="button" class="btn btn-ghost btn-sm" data-acao="rem-alt" title="Remover alternativa">✕</button>
    </div>
    <?php
}

function render_questao_bloco($qk, array $q): void
{
    ?>
    <div class="q-block" data-key="<?= e($qk) ?>">
        <?php if (!empty($q['id'])): ?>
            <input type="hidden" name="q[<?= e($qk) ?>][id]" value="<?= (int) $q['id'] ?>">
        <?php endif; ?>
        <div class="q-block-head">
            <strong>Questão <span class="q-num">?</span></strong>
            <button type="button" class="btn btn-ghost btn-sm" data-acao="rem-questao">Remover questão</button>
        </div>

        <div class="field">
            <label>Enunciado</label>
            <textarea name="q[<?= e($qk) ?>][enunciado]" rows="2" maxlength="1000"><?= e($q['enunciado']) ?></textarea>
        </div>

        <div class="field">
            <label>Tipo de questão</label>
            <select name="q[<?= e($qk) ?>][tipo]" class="q-tipo">
                <?php foreach (TIPOS_QUESTAO as $k => $rot): ?>
                    <option value="<?= e($k) ?>" <?= $q['tipo'] === $k ? 'selected' : '' ?>><?= e($rot) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="q-multipla">
            <label class="mini-label">Alternativas (marque a correta)</label>
            <div class="alt-list">
                <?php foreach ($q['alternativas'] as $j => $alt): ?>
                    <?php render_alt_row($qk, $j, $alt['texto'], (bool) $alt['correta']); ?>
                <?php endforeach; ?>
            </div>
            <button type="button" class="btn btn-outline btn-sm" data-acao="add-alt">+ Alternativa</button>
        </div>

        <div class="q-texto">
            <div class="field">
                <label>Respostas aceitas</label>
                <input type="text" name="q[<?= e($qk) ?>][resposta_texto]" value="<?= e($q['resposta_texto']) ?>" maxlength="255" placeholder="Ex.: 3/4  (separe variações com ponto e vírgula)">
                <div class="field-hint">Ignora maiúsculas, acentos e espaços extras; números aceitam vírgula ou ponto.</div>
            </div>
        </div>

        <div class="field" style="margin-bottom:0;">
            <label>Explicação (exibida na revisão)</label>
            <input type="text" name="q[<?= e($qk) ?>][explicacao]" value="<?= e($q['explicacao']) ?>" maxlength="500" placeholder="Opcional">
        </div>
    </div>
    <?php
}

$page_title = $editando ? 'Editar Conteúdo' : 'Novo Conteúdo';
$active_menu = 'admin';
$topbar_title = $page_title;

require __DIR__ . '/includes/app_top.php';
?>

            <div class="breadcrumb"><a href="admin.php">Painel Admin</a> / <a href="admin_conteudos.php">Gerenciar Conteúdos</a> / <?= e($page_title) ?></div>

            <?php if ($erros): ?>
                <div class="alert alert-error" role="alert">
                    <strong>Não foi possível salvar:</strong>
                    <ul class="error-list">
                        <?php foreach ($erros as $er): ?><li><?= e($er) ?></li><?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="post" action="admin_conteudo_form.php<?= $editando ? '?id=' . (int) $id : '' ?>" novalidate>
                <?= csrf_field() ?>

                <div class="card card-pad" style="margin-bottom:18px;">
                    <div class="panel-title-row"><h2>Dados da atividade</h2></div>

                    <div class="field">
                        <label for="titulo">Título</label>
                        <input type="text" id="titulo" name="titulo" maxlength="150" value="<?= e($dados['titulo']) ?>" required>
                    </div>

                    <div class="form-grid">
                        <div class="field">
                            <label for="materia_id">Matéria</label>
                            <select id="materia_id" name="materia_id">
                                <option value="0">Selecione…</option>
                                <?php foreach ($materias as $m): ?>
                                    <option value="<?= (int) $m['id'] ?>" <?= (int) $dados['materia_id'] === (int) $m['id'] ? 'selected' : '' ?>><?= e($m['nome']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="field">
                            <label for="tipo">Tipo</label>
                            <select id="tipo" name="tipo">
                                <?php foreach (TIPOS_ATIVIDADE as $k => $rot): ?>
                                    <option value="<?= e($k) ?>" <?= $dados['tipo'] === $k ? 'selected' : '' ?>><?= e($rot) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="field">
                            <label for="dificuldade">Dificuldade</label>
                            <select id="dificuldade" name="dificuldade">
                                <?php foreach (DIFICULDADES as $k => $rot): ?>
                                    <option value="<?= e($k) ?>" <?= $dados['dificuldade'] === $k ? 'selected' : '' ?>><?= e($rot) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="form-grid">
                        <div class="field">
                            <label for="duracao_min">Duração estimada (min)</label>
                            <input type="number" id="duracao_min" name="duracao_min" min="1" max="240" value="<?= (int) $dados['duracao_min'] ?>">
                        </div>
                        <div class="field">
                            <label for="xp_recompensa">XP de recompensa</label>
                            <input type="number" id="xp_recompensa" name="xp_recompensa" min="0" max="2000" value="<?= (int) $dados['xp_recompensa'] ?>">
                        </div>
                        <div class="field">
                            <label for="nota_minima">Nota mínima (%)</label>
                            <input type="number" id="nota_minima" name="nota_minima" min="0" max="100" value="<?= (int) $dados['nota_minima'] ?>">
                        </div>
                    </div>

                    <div class="field">
                        <label for="descricao">Descrição curta</label>
                        <textarea id="descricao" name="descricao" rows="2" maxlength="500"><?= e($dados['descricao']) ?></textarea>
                    </div>
                    <div class="field">
                        <label for="conteudo_texto">Texto de apoio (opcional, usado em atividades de leitura)</label>
                        <textarea id="conteudo_texto" name="conteudo_texto" rows="5" maxlength="20000"><?= e($dados['conteudo_texto']) ?></textarea>
                    </div>

                    <label class="check-line">
                        <input type="checkbox" name="publicada" value="1" <?= $dados['publicada'] ? 'checked' : '' ?>>
                        Publicar (visível para os alunos; exige ao menos 1 questão)
                    </label>
                </div>

                <div class="card card-pad" style="margin-bottom:18px;">
                    <div class="panel-title-row">
                        <h2>Questões</h2>
                        <button type="button" class="btn btn-outline btn-sm" id="btn-add-questao">+ Adicionar questão</button>
                    </div>
                    <div id="q-container">
                        <?php foreach ($dados['questoes'] as $i => $q): ?>
                            <?php render_questao_bloco($i, $q); ?>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="sticky-actions">
                    <a href="admin_conteudos.php" class="btn btn-ghost">Cancelar</a>
                    <button type="submit" class="btn btn-primary">💾 Salvar atividade</button>
                </div>
            </form>

            <template id="tpl-questao">
                <?php render_questao_bloco('__Q__', ['id' => null, 'enunciado' => '', 'tipo' => 'multipla', 'resposta_texto' => '', 'explicacao' => '', 'alternativas' => []]); ?>
            </template>
            <template id="tpl-alternativa">
                <?php render_alt_row('__Q__', '__A__', '', false); ?>
            </template>

<?php require __DIR__ . '/includes/app_bottom.php'; ?>
