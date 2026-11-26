<?php
require_once __DIR__ . '/includes/config.php';
$usuario_logado = exigir_login();
$uid = $usuario_logado['id'];

$erros_perfil = [];
$erros_senha = [];
$form = [
    'nome'  => $usuario_logado['nome'],
    'serie' => $usuario_logado['serie'],
    'cor'   => $usuario_logado['avatar_cor'],
];

if (metodo_post()) {
    csrf_exigir();
    $acao = post_str('acao');

    if ($acao === 'perfil') {
        $form['nome'] = post_str('nome');
        $form['serie'] = post_str('serie');
        $form['cor'] = post_str('cor');

        if (($e1 = validar_nome($form['nome'])) !== null) {
            $erros_perfil['nome'] = $e1;
        }
        if (($e1 = validar_serie($form['serie'])) !== null) {
            $erros_perfil['serie'] = $e1;
        }
        if (!in_array($form['cor'], CORES_AVATAR, true)) {
            $erros_perfil['cor'] = 'Escolha uma das cores disponíveis.';
        }
        if (!$erros_perfil) {
            usuario_atualizar_perfil($uid, $form['nome'], $form['serie'], $form['cor']);
            flash('success', 'Perfil atualizado com sucesso.');
            redirecionar('perfil.php');
        }
    } elseif ($acao === 'senha') {
        $atual = isset($_POST['senha_atual']) && is_string($_POST['senha_atual']) ? $_POST['senha_atual'] : '';
        $nova = isset($_POST['senha_nova']) && is_string($_POST['senha_nova']) ? $_POST['senha_nova'] : '';
        $conf = isset($_POST['senha_conf']) && is_string($_POST['senha_conf']) ? $_POST['senha_conf'] : '';

        $hashAtual = (string) db_val('SELECT senha_hash FROM usuarios WHERE id = ?', [$uid]);
        if ($atual === '' || !password_verify($atual, $hashAtual)) {
            $erros_senha['senha_atual'] = 'A senha atual está incorreta.';
        }
        if (($e1 = validar_senha_valor($nova)) !== null) {
            $erros_senha['senha_nova'] = $e1;
        } elseif ($nova !== $conf) {
            $erros_senha['senha_conf'] = 'A confirmação não confere com a nova senha.';
        }
        if (!$erros_senha) {
            usuario_definir_senha($uid, $nova);
            session_regenerate_id(true);
            flash('success', 'Senha alterada com sucesso.');
            redirecionar('perfil.php');
        }
    }
}

$page_title = 'Editar Perfil';
$active_menu = 'perfil';
$topbar_title = 'Editar Perfil';

require __DIR__ . '/includes/app_top.php';
?>

            <div class="breadcrumb"><a href="perfil.php">Perfil</a> / Editar</div>

            <div class="grid-2" style="grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));">
                <div class="card card-pad">
                    <div class="panel-title-row"><h2>Dados do perfil</h2></div>
                    <form method="post" action="perfil_editar.php" novalidate>
                        <?= csrf_field() ?>
                        <input type="hidden" name="acao" value="perfil">
                        <div class="field <?= isset($erros_perfil['nome']) ? 'has-error' : '' ?>">
                            <label for="nome">Nome completo</label>
                            <input type="text" id="nome" name="nome" maxlength="100" value="<?= e($form['nome']) ?>" required>
                            <?php if (isset($erros_perfil['nome'])): ?><div class="field-error"><?= e($erros_perfil['nome']) ?></div><?php endif; ?>
                        </div>
                        <div class="field">
                            <label for="email">E-mail</label>
                            <input type="email" id="email" value="<?= e($usuario_logado['email']) ?>" disabled>
                            <div class="field-hint">O e-mail de login não pode ser alterado aqui.</div>
                        </div>
                        <div class="field <?= isset($erros_perfil['serie']) ? 'has-error' : '' ?>">
                            <label for="serie">Série / Ano escolar</label>
                            <select id="serie" name="serie">
                                <?php foreach (SERIES_ESCOLARES as $s): ?>
                                    <option value="<?= e($s) ?>" <?= $form['serie'] === $s ? 'selected' : '' ?>><?= e($s) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (isset($erros_perfil['serie'])): ?><div class="field-error"><?= e($erros_perfil['serie']) ?></div><?php endif; ?>
                        </div>
                        <div class="field <?= isset($erros_perfil['cor']) ? 'has-error' : '' ?>">
                            <label>Cor do avatar</label>
                            <div class="color-picker">
                                <?php foreach (CORES_AVATAR as $cor): ?>
                                    <label class="color-opt" style="background:<?= e($cor) ?>">
                                        <input type="radio" name="cor" value="<?= e($cor) ?>" <?= $form['cor'] === $cor ? 'checked' : '' ?>>
                                        <span>✓</span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                            <?php if (isset($erros_perfil['cor'])): ?><div class="field-error"><?= e($erros_perfil['cor']) ?></div><?php endif; ?>
                        </div>
                        <button type="submit" class="btn btn-primary">Salvar alterações</button>
                        <a href="perfil.php" class="btn btn-ghost">Cancelar</a>
                    </form>
                </div>

                <div class="card card-pad">
                    <div class="panel-title-row"><h2>Alterar senha</h2></div>
                    <form method="post" action="perfil_editar.php" novalidate>
                        <?= csrf_field() ?>
                        <input type="hidden" name="acao" value="senha">
                        <div class="field <?= isset($erros_senha['senha_atual']) ? 'has-error' : '' ?>">
                            <label for="senha_atual">Senha atual</label>
                            <input type="password" id="senha_atual" name="senha_atual" autocomplete="current-password" required>
                            <?php if (isset($erros_senha['senha_atual'])): ?><div class="field-error"><?= e($erros_senha['senha_atual']) ?></div><?php endif; ?>
                        </div>
                        <div class="field <?= isset($erros_senha['senha_nova']) ? 'has-error' : '' ?>">
                            <label for="senha_nova">Nova senha</label>
                            <input type="password" id="senha_nova" name="senha_nova" autocomplete="new-password" required>
                            <div class="field-hint">Mínimo de 8 caracteres, com letras e números.</div>
                            <?php if (isset($erros_senha['senha_nova'])): ?><div class="field-error"><?= e($erros_senha['senha_nova']) ?></div><?php endif; ?>
                        </div>
                        <div class="field <?= isset($erros_senha['senha_conf']) ? 'has-error' : '' ?>">
                            <label for="senha_conf">Confirmar nova senha</label>
                            <input type="password" id="senha_conf" name="senha_conf" autocomplete="new-password" required>
                            <?php if (isset($erros_senha['senha_conf'])): ?><div class="field-error"><?= e($erros_senha['senha_conf']) ?></div><?php endif; ?>
                        </div>
                        <button type="submit" class="btn btn-primary">Alterar senha</button>
                    </form>
                </div>
            </div>

<?php require __DIR__ . '/includes/app_bottom.php'; ?>
