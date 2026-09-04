<?php
require_once 'includes/config.php';
$page_title = 'Login e Cadastro';

$tab_inicial = (isset($_GET['tab']) && $_GET['tab'] === 'cadastro') ? 'cadastro' : 'login';

require 'includes/header.php';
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
            <div><strong>1.284</strong><span>Estudantes ativos</span></div>
            <div><strong>9.870</strong><span>Atividades/mês</span></div>
            <div><strong>78%</strong><span>Taxa de conclusão</span></div>
        </div>
    </div>

    <div class="auth-form-wrap">
        <div class="auth-box">
            <a href="index.php" class="brand" style="text-decoration:none;">
                <span class="logo-dot">🎓</span> StudyQuest
            </a>

            <div class="tabs">
                <button class="tab-btn <?php echo $tab_inicial === 'login' ? 'active' : ''; ?>" data-tab="painel-login">Entrar</button>
                <button class="tab-btn <?php echo $tab_inicial === 'cadastro' ? 'active' : ''; ?>" data-tab="painel-cadastro">Cadastrar</button>
            </div>

            <!-- Painel de Login -->
            <div id="painel-login" class="tab-panel <?php echo $tab_inicial === 'login' ? 'active' : ''; ?>">
                <form id="form-login" action="dashboard.php" method="get">
                    <div class="field">
                        <label for="login-email">E-mail</label>
                        <input type="email" id="login-email" name="email" placeholder="seuemail@exemplo.com">
                        <div class="field-error">Informe um e-mail para continuar (simulação).</div>
                    </div>
                    <div class="field">
                        <label for="login-senha">Senha</label>
                        <input type="password" id="login-senha" name="senha" placeholder="••••••••">
                        <div class="field-error">Informe uma senha para continuar (simulação).</div>
                    </div>
                    <div class="form-extra-row">
                        <label><input type="checkbox"> Lembrar de mim</label>
                        <a href="#">Esqueci minha senha</a>
                    </div>
                    <button type="submit" class="btn btn-primary btn-block">Entrar</button>
                </form>

                <div class="auth-divider">ou</div>
                <a href="ranking.php?public=1" class="btn btn-ghost btn-block">Ver Ranking Público</a>
            </div>

            <!-- Painel de Cadastro -->
            <div id="painel-cadastro" class="tab-panel <?php echo $tab_inicial === 'cadastro' ? 'active' : ''; ?>">
                <form action="dashboard.php" method="get">
                    <div class="field">
                        <label for="cad-nome">Nome completo</label>
                        <input type="text" id="cad-nome" name="nome" placeholder="Como você se chama?">
                    </div>
                    <div class="field">
                        <label for="cad-email">E-mail</label>
                        <input type="email" id="cad-email" name="email" placeholder="seuemail@exemplo.com">
                    </div>
                    <div class="field">
                        <label for="cad-senha">Senha</label>
                        <input type="password" id="cad-senha" name="senha" placeholder="Crie uma senha">
                        <div class="field-hint">Mínimo de 8 caracteres (verificação simulada).</div>
                    </div>
                    <div class="field">
                        <label for="cad-serie">Série / Ano escolar</label>
                        <select id="cad-serie" name="serie">
                            <option>7º ano</option>
                            <option>8º ano</option>
                            <option selected>9º ano</option>
                            <option>1ª série do Ensino Médio</option>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-primary btn-block">Criar conta</button>
                </form>
            </div>

        </div>
    </div>
</div>

<?php require 'includes/footer.php'; ?>
