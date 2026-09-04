<?php
require_once 'includes/config.php';
$page_title = 'Início';
require 'includes/header.php';
?>

<div class="container">
    <header class="landing-header">
        <div class="brand">
            <span class="logo-dot">🎓</span>
            StudyQuest
        </div>
        <nav class="landing-nav-actions">
            <a href="login.php?tab=login" class="btn btn-outline">Entrar</a>
            <a href="login.php?tab=cadastro" class="btn btn-primary">Cadastrar</a>
        </nav>
    </header>

    <section class="hero">
        <div>
            <h1>Transforme seus <span>estudos</span> em conquistas</h1>
            <p>
                O StudyQuest usa gamificação para deixar sua rotina de estudos mais
                divertida: ganhe XP, suba de nível, mantenha sequências e dispute o
                ranking com seus colegas — tudo enquanto aprende de verdade.
            </p>
            <div class="hero-actions">
                <a href="login.php?tab=cadastro" class="btn btn-primary">Cadastrar</a>
                <a href="login.php?tab=login" class="btn btn-ghost">Entrar</a>
            </div>
        </div>

        <div class="hero-visual">
            <div class="mock-card">
                <strong>Nível 12</strong>
                <div class="xp-bar-track"><div class="xp-bar-fill" style="width:82%"></div></div>
                <small>2.450 / 3.000 XP</small>
            </div>
            <div class="mock-card">
                🔥 Sequência de 8 dias estudando
            </div>
            <div class="mock-card">
                🏆 #3 no ranking geral — 4.800 XP
            </div>
        </div>
    </section>

    <section class="features">
        <div class="feature-card">
            <div class="icon">🎮</div>
            <h3>Aprenda jogando</h3>
            <p>Atividades de matemática, português, história e mais, com pontos de experiência a cada conquista.</p>
        </div>
        <div class="feature-card">
            <div class="icon">📈</div>
            <h3>Acompanhe seu progresso</h3>
            <p>Metas diárias, sequência de estudos e níveis para você ver sua evolução em tempo real.</p>
        </div>
        <div class="feature-card">
            <div class="icon">🏅</div>
            <h3>Dispute o ranking</h3>
            <p>Compare seu desempenho com outros estudantes e desbloqueie conquistas exclusivas.</p>
        </div>
    </section>

    <div class="card card-pad" style="text-align:center; margin-bottom:60px;">
        <h2 style="margin-top:0;">Curioso sobre o ranking?</h2>
        <p style="color:var(--muted); margin-bottom:18px;">Veja como os estudantes estão se saindo, sem precisar criar uma conta.</p>
        <a href="ranking.php?public=1" class="btn btn-outline">Ver Ranking Público</a>
    </div>

    <footer class="landing-footer">
        StudyQuest &copy; <?php echo date('Y'); ?> — Protótipo de interface, dados fictícios para fins de demonstração.
    </footer>
</div>

<?php require 'includes/footer.php'; ?>
