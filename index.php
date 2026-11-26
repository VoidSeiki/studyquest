<?php
require_once __DIR__ . '/includes/config.php';
$page_title = 'Início';
$stats = estatisticas_publicas();
$logado = usuario_atual() !== null;
require __DIR__ . '/includes/header.php';
?>

<div class="container">
    <header class="landing-header">
        <div class="brand">
            <span class="logo-dot">🎓</span>
            StudyQuest
        </div>
        <nav class="landing-nav-actions">
            <?php if ($logado): ?>
                <a href="dashboard.php" class="btn btn-primary">Ir para o Dashboard</a>
            <?php else: ?>
                <a href="login.php?tab=login" class="btn btn-outline">Entrar</a>
                <a href="login.php?tab=cadastro" class="btn btn-primary">Cadastrar</a>
            <?php endif; ?>
        </nav>
    </header>

    <?php flash_render(); ?>

    <section class="hero">
        <div>
            <h1>Transforme seus <span>estudos</span> em conquistas</h1>
            <p>
                O StudyQuest usa gamificação para deixar sua rotina de estudos mais
                divertida: ganhe XP, suba de nível, mantenha sequências e dispute o
                ranking com seus colegas — tudo enquanto aprende de verdade.
            </p>
            <div class="hero-actions">
                <?php if ($logado): ?>
                    <a href="atividades.php" class="btn btn-primary">Continuar Estudando</a>
                <?php else: ?>
                    <a href="login.php?tab=cadastro" class="btn btn-primary">Cadastrar</a>
                    <a href="login.php?tab=login" class="btn btn-ghost">Entrar</a>
                <?php endif; ?>
            </div>
        </div>

        <div class="hero-visual">
            <div class="mock-card">
                🎓 <strong><?= fmt_num($stats['alunos']) ?></strong> estudantes na plataforma
            </div>
            <div class="mock-card">
                📚 <strong><?= fmt_num($stats['atividades']) ?></strong> atividades disponíveis ·
                <strong><?= fmt_num($stats['concluidas']) ?></strong> conclusões
            </div>
            <div class="mock-card">
                <?php if ($stats['lider']): ?>
                    🏆 Líder do ranking: <strong><?= e($stats['lider']['nome']) ?></strong> — <?= fmt_num($stats['lider']['xp']) ?> XP
                <?php else: ?>
                    🏆 O ranking está esperando por você!
                <?php endif; ?>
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
            <p>Metas diárias e semanais, sequência de estudos e níveis para você ver sua evolução em tempo real.</p>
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
        StudyQuest &copy; <?= date('Y') ?> — Plataforma de estudos gamificada.
    </footer>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
