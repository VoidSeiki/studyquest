<?php
require_once __DIR__ . '/includes/config.php';

// Quem já está logado vai direto ao dashboard
if (usuario_atual()) {
    redirecionar('dashboard.php');
}

$page_title = 'Login e Cadastro';
$tab = (isset($_GET['tab']) && $_GET['tab'] === 'cadastro') ? 'cadastro' : 'login';

$erro_login = null;
$erros_cad = [];
$old = ['login_email' => '', 'nome' => '', 'email' => '', 'serie' => '9º ano'];

if (metodo_post()) {
    csrf_exigir();
    $acao = post_str('acao');

    if ($acao === 'login') {
        $tab = 'login';
        $email = mb_strtolower(post_str('email'));
        $senha = isset($_POST['senha']) && is_string($_POST['senha']) ? $_POST['senha'] : '';
        $old['login_email'] = $email;

        if ($email === '' || $senha === '') {
            $erro_login = 'Informe e-mail e senha.';
        } else {
            $r = auth_tentar_login($email, $senha);
            if ($r['ok']) {
                auth_entrar($r['usuario'], !empty($_POST['lembrar']));
                redirecionar('dashboard.php');
            }
            $erro_login = $r['erro'];
        }
    } elseif ($acao === 'cadastro') {
        $tab = 'cadastro';
        // Atenção: o papel NUNCA é lido do formulário. Cadastro público = aluno.
        $nome = post_str('nome');
        $email = mb_strtolower(post_str('email'));
        $senha = isset($_POST['senha']) && is_string($_POST['senha']) ? $_POST['senha'] : '';
        $senha2 = isset($_POST['senha2']) && is_string($_POST['senha2']) ? $_POST['senha2'] : '';
        $serie = post_str('serie');
        $old['nome'] = $nome;
        $old['email'] = $email;
        $old['serie'] = $serie;

        if (($e = validar_nome($nome)) !== null) {
            $erros_cad['nome'] = $e;
        }
        if (($e = validar_email_valor($email)) !== null) {
            $erros_cad['email'] = $e;
        } elseif (email_existe($email)) {
            $erros_cad['email'] = 'Já existe uma conta com este e-mail.';
        }
        if (($e = validar_senha_valor($senha)) !== null) {
            $erros_cad['senha'] = $e;
        } elseif ($senha !== $senha2) {
            $erros_cad['senha2'] = 'As senhas não conferem.';
        }
        if (($e = validar_serie($serie)) !== null) {
            $erros_cad['serie'] = $e;
        }

        if (!$erros_cad) {
            try {
                $novoId = usuario_criar($nome, $email, $senha, $serie);
            } catch (PDOException $ex) {
                if ($ex->getCode() === '23000') { // corrida: e-mail criado entre a checagem e o INSERT
                    $erros_cad['email'] = 'Já existe uma conta com este e-mail.';
                    $novoId = 0;
                } else {
                    throw $ex;
                }
            }
            if (!$erros_cad) {
                $u = db_one('SELECT * FROM usuarios WHERE id = ?', [$novoId]);
                auth_entrar($u, false);
                flash('success', 'Conta criada com sucesso! Bem-vindo(a) ao StudyQuest.');
                redirecionar('dashboard.php');
            }
        }
    }
}

$stats = estatisticas_publicas();
$taxa = 0;
require __DIR__ . '/includes/header.php';
?>

<div class="auth-wrap">
    <div class="auth-side">
        <div class="brand" style="color:#fff;">
            <span class="logo-dot" style="background:rgba(255,255,255,.2);">🎓</span>
            StudyQuest
        </div>
        <h2>Sua jornada de estudos começa aqui</h2>
        <p>
            Entre na sua conta para continuar de onde parou, ou cadastre-se
            gratuitamente e comece a ganhar XP hoje mesmo.
        </p>
        <div class="stat-row">
            <div><strong><?= fmt_num($stats['alunos']) ?></strong><span>Estudantes</span></div>
            <div><strong><?= fmt_num($stats['atividades']) ?></strong><span>Atividades</span></div>
            <div><strong><?= fmt_num($stats['concluidas']) ?></strong><span>Conclusões</span></div>
        </div>
    </div>

    <div class="auth-form-wrap">
        <div class="auth-box">
            <a href="index.php" class="brand" style="text-decoration:none;">
                <span class="logo-dot">🎓</span> StudyQuest
            </a>

            <?php flash_render(); ?>

            <div class="tabs">
                <button type="button" class="tab-btn <?= $tab === 'login' ? 'active' : '' ?>" data-tab="painel-login">Entrar</button>
                <button type="button" class="tab-btn <?= $tab === 'cadastro' ? 'active' : '' ?>" data-tab="painel-cadastro">Cadastrar</button>
            </div>

            <!-- Painel de Login -->
            <div id="painel-login" class="tab-panel <?= $tab === 'login' ? 'active' : '' ?>">
                <?php if ($erro_login): ?>
                    <div class="alert alert-error" role="alert"><?= e($erro_login) ?></div>
                <?php endif; ?>
                <form id="form-login" action="login.php" method="post" novalidate>
                    <?= csrf_field() ?>
                    <input type="hidden" name="acao" value="login">
                    <div class="field">
                        <label for="login-email">E-mail</label>
                        <input type="email" id="login-email" name="email" placeholder="seuemail@exemplo.com" value="<?= e($old['login_email']) ?>" autocomplete="email" required>
                    </div>
                    <div class="field">
                        <label for="login-senha">Senha</label>
                        <input type="password" id="login-senha" name="senha" placeholder="••••••••" autocomplete="current-password" required>
                    </div>
                    <div class="form-extra-row">
                        <label><input type="checkbox" name="lembrar" value="1"> Lembrar de mim</label>
                        <span style="font-size:12px;">Esqueceu a senha? Peça a um administrador.</span>
                    </div>
                    <button type="submit" class="btn btn-primary btn-block">Entrar</button>
                </form>

                <div class="auth-divider">ou</div>
                <a href="ranking.php?public=1" class="btn btn-ghost btn-block">Ver Ranking Público</a>
            </div>

            <!-- Painel de Cadastro -->
            <div id="painel-cadastro" class="tab-panel <?= $tab === 'cadastro' ? 'active' : '' ?>">
                <?php if ($erros_cad): ?>
                    <div class="alert alert-error" role="alert">Corrija os campos destacados e tente novamente.</div>
                <?php endif; ?>
                <form action="login.php" method="post" novalidate>
                    <?= csrf_field() ?>
                    <input type="hidden" name="acao" value="cadastro">
                    <div class="field <?= isset($erros_cad['nome']) ? 'has-error' : '' ?>">
                        <label for="cad-nome">Nome completo</label>
                        <input type="text" id="cad-nome" name="nome" placeholder="Como você se chama?" value="<?= e($old['nome']) ?>" maxlength="100" autocomplete="name" required>
                        <?php if (isset($erros_cad['nome'])): ?><div class="field-error"><?= e($erros_cad['nome']) ?></div><?php endif; ?>
                    </div>
                    <div class="field <?= isset($erros_cad['email']) ? 'has-error' : '' ?>">
                        <label for="cad-email">E-mail</label>
                        <input type="email" id="cad-email" name="email" placeholder="seuemail@exemplo.com" value="<?= e($old['email']) ?>" maxlength="160" autocomplete="email" required>
                        <?php if (isset($erros_cad['email'])): ?><div class="field-error"><?= e($erros_cad['email']) ?></div><?php endif; ?>
                    </div>
                    <div class="field <?= isset($erros_cad['senha']) ? 'has-error' : '' ?>">
                        <label for="cad-senha">Senha</label>
                        <input type="password" id="cad-senha" name="senha" placeholder="Crie uma senha" autocomplete="new-password" required>
                        <div class="field-hint">Mínimo de 8 caracteres, com letras e números.</div>
                        <?php if (isset($erros_cad['senha'])): ?><div class="field-error"><?= e($erros_cad['senha']) ?></div><?php endif; ?>
                    </div>
                    <div class="field <?= isset($erros_cad['senha2']) ? 'has-error' : '' ?>">
                        <label for="cad-senha2">Confirmar senha</label>
                        <input type="password" id="cad-senha2" name="senha2" placeholder="Repita a senha" autocomplete="new-password" required>
                        <?php if (isset($erros_cad['senha2'])): ?><div class="field-error"><?= e($erros_cad['senha2']) ?></div><?php endif; ?>
                    </div>
                    <div class="field <?= isset($erros_cad['serie']) ? 'has-error' : '' ?>">
                        <label for="cad-serie">Série / Ano escolar</label>
                        <select id="cad-serie" name="serie">
                            <?php foreach (SERIES_ESCOLARES as $s): ?>
                                <option value="<?= e($s) ?>" <?= $old['serie'] === $s ? 'selected' : '' ?>><?= e($s) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (isset($erros_cad['serie'])): ?><div class="field-error"><?= e($erros_cad['serie']) ?></div><?php endif; ?>
                    </div>
                    <button type="submit" class="btn btn-primary btn-block">Criar conta</button>
                </form>
            </div>

        </div>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
