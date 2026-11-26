<?php
require_once __DIR__ . '/includes/config.php';
$usuario_logado = exigir_admin();
$meu_id = $usuario_logado['id'];

$id = get_int('id');
$editando = $id > 0;
$existente = $editando ? admin_buscar_usuario($id) : null;
if ($editando && !$existente) {
    pagina_erro(404, 'Usuário não encontrado', 'Este usuário não existe mais.');
}
$sou_eu = $editando && $id === $meu_id;

$dados = $existente
    ? ['nome' => $existente['nome'], 'email' => $existente['email'], 'serie' => $existente['serie'], 'papel' => $existente['papel'], 'status' => $existente['status'], 'senha' => '']
    : ['nome' => '', 'email' => '', 'serie' => '9º ano', 'papel' => 'aluno', 'status' => 'ativo', 'senha' => ''];
$erros = [];

if (metodo_post()) {
    csrf_exigir();
    $dados = admin_usuario_dados_post();

    // Um admin não pode se rebaixar nem se desativar por aqui.
    if ($sou_eu) {
        $dados['papel'] = $existente['papel'];
        $dados['status'] = $existente['status'];
    }

    $erros = admin_usuario_validar($dados, $editando ? $id : null);

    if (!$erros) {
        if ($editando) {
            admin_usuario_atualizar($id, $dados);
            flash('success', 'Usuário atualizado com sucesso.');
        } else {
            try {
                $novo = usuario_criar($dados['nome'], $dados['email'], $dados['senha'], $dados['serie'], $dados['papel'], $dados['status']);
                flash('success', 'Usuário criado com sucesso.');
            } catch (PDOException $ex) {
                if ($ex->getCode() !== '23000') {
                    throw $ex;
                }
                $erros['email'] = 'Já existe uma conta com este e-mail.';
            }
        }
        if (!$erros) {
            redirecionar('admin_usuarios.php');
        }
    }
}

$page_title = $editando ? 'Editar Usuário' : 'Novo Usuário';
$active_menu = 'admin';
$topbar_title = $page_title;

require __DIR__ . '/includes/app_top.php';
?>

            <div class="breadcrumb"><a href="admin.php">Painel Admin</a> / <a href="admin_usuarios.php">Gerenciar Usuários</a> / <?= e($page_title) ?></div>

            <div class="card card-pad" style="max-width:640px;">
                <?php if ($erros): ?>
                    <div class="alert alert-error" role="alert">Corrija os campos destacados e tente novamente.</div>
                <?php endif; ?>
                <?php if ($sou_eu): ?>
                    <div class="alert alert-info">Esta é a sua conta: papel e status não podem ser alterados aqui.</div>
                <?php endif; ?>

                <form method="post" action="admin_usuario_form.php<?= $editando ? '?id=' . (int) $id : '' ?>" novalidate>
                    <?= csrf_field() ?>

                    <div class="field <?= isset($erros['nome']) ? 'has-error' : '' ?>">
                        <label for="nome">Nome completo</label>
                        <input type="text" id="nome" name="nome" maxlength="100" value="<?= e($dados['nome']) ?>" required>
                        <?php if (isset($erros['nome'])): ?><div class="field-error"><?= e($erros['nome']) ?></div><?php endif; ?>
                    </div>
                    <div class="field <?= isset($erros['email']) ? 'has-error' : '' ?>">
                        <label for="email">E-mail</label>
                        <input type="email" id="email" name="email" maxlength="160" value="<?= e($dados['email']) ?>" required>
                        <?php if (isset($erros['email'])): ?><div class="field-error"><?= e($erros['email']) ?></div><?php endif; ?>
                    </div>
                    <div class="field <?= isset($erros['senha']) ? 'has-error' : '' ?>">
                        <label for="senha"><?= $editando ? 'Nova senha (deixe em branco para manter)' : 'Senha' ?></label>
                        <input type="password" id="senha" name="senha" autocomplete="new-password" <?= $editando ? '' : 'required' ?>>
                        <div class="field-hint">Mínimo de 8 caracteres, com letras e números.</div>
                        <?php if (isset($erros['senha'])): ?><div class="field-error"><?= e($erros['senha']) ?></div><?php endif; ?>
                    </div>
                    <div class="field <?= isset($erros['serie']) ? 'has-error' : '' ?>">
                        <label for="serie">Série / Ano escolar</label>
                        <select id="serie" name="serie">
                            <?php foreach (SERIES_ESCOLARES as $s): ?>
                                <option value="<?= e($s) ?>" <?= $dados['serie'] === $s ? 'selected' : '' ?>><?= e($s) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (isset($erros['serie'])): ?><div class="field-error"><?= e($erros['serie']) ?></div><?php endif; ?>
                    </div>
                    <div class="form-grid">
                        <div class="field <?= isset($erros['papel']) ? 'has-error' : '' ?>">
                            <label for="papel">Papel</label>
                            <select id="papel" name="papel" <?= $sou_eu ? 'disabled' : '' ?>>
                                <?php foreach (PAPEIS as $k => $rot): ?>
                                    <option value="<?= e($k) ?>" <?= $dados['papel'] === $k ? 'selected' : '' ?>><?= e($rot) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (isset($erros['papel'])): ?><div class="field-error"><?= e($erros['papel']) ?></div><?php endif; ?>
                        </div>
                        <div class="field <?= isset($erros['status']) ? 'has-error' : '' ?>">
                            <label for="status">Status</label>
                            <select id="status" name="status" <?= $sou_eu ? 'disabled' : '' ?>>
                                <?php foreach (STATUS_USUARIO as $k => $rot): ?>
                                    <option value="<?= e($k) ?>" <?= $dados['status'] === $k ? 'selected' : '' ?>><?= e($rot) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (isset($erros['status'])): ?><div class="field-error"><?= e($erros['status']) ?></div><?php endif; ?>
                        </div>
                    </div>

                    <?php if ($existente): ?>
                        <p class="field-hint" style="margin-bottom:18px;">
                            Nível <?= (int) $existente['nivel'] ?> · <?= fmt_num($existente['xp_total']) ?> XP ·
                            cadastro em <?= fmt_data($existente['criado_em']) ?> · último login: <?= fmt_data($existente['ultimo_login']) ?>
                        </p>
                    <?php endif; ?>

                    <button type="submit" class="btn btn-primary"><?= $editando ? 'Salvar alterações' : 'Criar usuário' ?></button>
                    <a href="admin_usuarios.php" class="btn btn-ghost">Cancelar</a>
                </form>
            </div>

<?php require __DIR__ . '/includes/app_bottom.php'; ?>
