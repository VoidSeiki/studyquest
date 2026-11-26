<?php
require_once __DIR__ . '/includes/config.php';
$usuario_logado = exigir_admin();

$page_title = 'Painel do Administrador';
$active_menu = 'admin';
$topbar_title = 'Painel do Administrador';
$topbar_extra = '<span class="badge badge-primary">Modo Admin</span>';

$admin_estatisticas = estatisticas_admin();
$n_rascunhos = $admin_estatisticas['atividades_total'] - $admin_estatisticas['atividades_publicadas'];

require __DIR__ . '/includes/app_top.php';
?>

            <div class="stat-mini-grid">
                <div class="stat-mini">
                    <strong><?= fmt_num($admin_estatisticas['total_usuarios']) ?></strong>
                    <span>Alunos cadastrados</span>
                </div>
                <div class="stat-mini">
                    <strong><?= fmt_num($admin_estatisticas['ativos_hoje']) ?></strong>
                    <span>Estudaram hoje</span>
                </div>
                <div class="stat-mini">
                    <strong><?= (int) $admin_estatisticas['taxa_conclusao'] ?>%</strong>
                    <span>Taxa de aprovação nas atividades</span>
                </div>
            </div>

            <div class="admin-grid">
                <div class="admin-card">
                    <div class="a-ico">👥</div>
                    <h3>Gerenciar Usuários</h3>
                    <p>Cadastre, edite, ative/desative e remova contas de alunos e administradores.</p>
                    <a href="admin_usuarios.php" class="btn btn-primary btn-block">Abrir</a>
                </div>
                <div class="admin-card">
                    <div class="a-ico">📚</div>
                    <h3>Gerenciar Conteúdos</h3>
                    <p>Crie e edite atividades com questões e respostas. <?= (int) $admin_estatisticas['atividades_publicadas'] ?> publicada(s), <?= (int) $n_rascunhos ?> rascunho(s).</p>
                    <a href="admin_conteudos.php" class="btn btn-primary btn-block">Abrir</a>
                </div>
                <div class="admin-card">
                    <div class="a-ico">📊</div>
                    <h3>Relatórios e Estatísticas</h3>
                    <p>Métricas reais de engajamento, XP distribuído e desempenho por matéria.</p>
                    <a href="admin_relatorios.php" class="btn btn-primary btn-block">Abrir</a>
                </div>
            </div>

<?php require __DIR__ . '/includes/app_bottom.php'; ?>
