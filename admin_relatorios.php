<?php
require_once __DIR__ . '/includes/config.php';
$usuario_logado = exigir_admin();

$page_title = 'Relatórios e Estatísticas';
$active_menu = 'admin';
$topbar_title = 'Relatórios e Estatísticas';

$admin_estatisticas = estatisticas_admin();
$max_tent = 1;
foreach ($admin_estatisticas['por_materia'] as $m) {
    $max_tent = max($max_tent, (int) $m['tentativas']);
}

require __DIR__ . '/includes/app_top.php';
?>

            <div class="breadcrumb"><a href="admin.php">Painel Admin</a> / Relatórios e Estatísticas</div>

            <div class="stat-grid">
                <div class="stat-card">
                    <p class="stat-value"><?= fmt_num($admin_estatisticas['total_usuarios']) ?></p>
                    <p class="stat-label">Alunos cadastrados (<?= fmt_num($admin_estatisticas['usuarios_ativos']) ?> ativos)</p>
                </div>
                <div class="stat-card">
                    <p class="stat-value"><?= fmt_num($admin_estatisticas['ativos_hoje']) ?></p>
                    <p class="stat-label">Estudaram hoje · <?= fmt_num($admin_estatisticas['ativos_7d']) ?> em 7 dias · <?= fmt_num($admin_estatisticas['ativos_30d']) ?> em 30 dias</p>
                </div>
                <div class="stat-card">
                    <p class="stat-value"><?= fmt_num($admin_estatisticas['aprovacoes']) ?></p>
                    <p class="stat-label">Atividades concluídas (<?= fmt_num($admin_estatisticas['concluidas_mes']) ?> neste mês)</p>
                </div>
                <div class="stat-card">
                    <p class="stat-value"><?= fmt_num($admin_estatisticas['xp_total']) ?></p>
                    <p class="stat-label">XP distribuído (<?= fmt_num($admin_estatisticas['xp_mes']) ?> neste mês)</p>
                </div>
            </div>

            <div class="stat-mini-grid">
                <div class="stat-mini"><strong><?= (int) $admin_estatisticas['taxa_conclusao'] ?>%</strong><span>Taxa de aprovação (<?= fmt_num($admin_estatisticas['tentativas_total']) ?> tentativas)</span></div>
                <div class="stat-mini"><strong><?= (int) $admin_estatisticas['media_nota'] ?>%</strong><span>Nota média</span></div>
                <div class="stat-mini"><strong><?= e($admin_estatisticas['materia_mais_estudada']) ?></strong><span>Matéria mais estudada · <?= fmt_num($admin_estatisticas['novos_30d']) ?> novos usuários em 30 dias</span></div>
            </div>

            <div class="card card-pad" style="margin-bottom:18px;">
                <div class="panel-title-row"><h2>Desempenho por matéria</h2></div>
                <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr><th>Matéria</th><th>Atividades publicadas</th><th>Tentativas</th><th>Nota média</th><th>Aprovações</th><th>XP distribuído</th><th style="min-width:140px;">Volume</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($admin_estatisticas['por_materia'] as $m):
                        $pct = (int) round($m['tentativas'] * 100 / $max_tent);
                    ?>
                        <tr>
                            <td><?= e($m['icone']) ?> <?= e($m['nome']) ?></td>
                            <td><?= (int) $m['atividades'] ?></td>
                            <td><?= (int) $m['tentativas'] ?></td>
                            <td><?= (int) $m['media'] ?>%</td>
                            <td><?= (int) $m['aprovadas'] ?></td>
                            <td><?= fmt_num($m['xp']) ?></td>
                            <td><div class="progress-track" style="margin-top:0;"><div class="progress-fill" style="width:<?= $pct ?>%;background:<?= e($m['cor']) ?>"></div></div></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                </div>
            </div>

            <div class="card card-pad">
                <div class="panel-title-row"><h2>Atividades mais realizadas</h2></div>
                <div class="table-wrap">
                <table class="data-table">
                    <thead><tr><th>Atividade</th><th>Matéria</th><th>Tentativas</th><th>Nota média</th></tr></thead>
                    <tbody>
                    <?php foreach ($admin_estatisticas['top_atividades'] as $t): ?>
                        <tr>
                            <td><?= e($t['titulo']) ?></td>
                            <td><?= e($t['materia']) ?></td>
                            <td><?= (int) $t['tentativas'] ?></td>
                            <td><?= (int) $t['media'] ?>%</td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                </div>
            </div>

<?php require __DIR__ . '/includes/app_bottom.php'; ?>
