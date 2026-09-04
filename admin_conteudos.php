<?php
require_once 'includes/config.php';
$page_title = 'Gerenciar Conteúdos';
$active_menu = 'admin';
require 'includes/header.php';
?>

<div class="app-shell">
    <?php require 'includes/sidebar.php'; ?>

    <div class="main-content">
        <div class="topbar">
            <div style="display:flex; align-items:center; gap:10px;">
                <button class="hamburger">☰</button>
                <h1>Gerenciar Conteúdos</h1>
            </div>
            <div class="topbar-right">
                <div class="avatar" style="background:<?php echo $usuario_logado['avatar_cor']; ?>">
                    <?php echo $usuario_logado['iniciais']; ?>
                </div>
            </div>
        </div>

        <div class="page-body">
            <div class="breadcrumb"><a href="admin.php">Painel Admin</a> / Gerenciar Conteúdos</div>

            <div class="panel-title-row">
                <h2 style="font-size:18px;">Conteúdos da plataforma</h2>
                <button class="btn btn-primary btn-sm">+ Novo conteúdo</button>
            </div>

            <div class="card table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Título</th>
                            <th>Matéria</th>
                            <th>Tipo</th>
                            <th>Status</th>
                            <th>Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($admin_conteudos as $c): ?>
                        <tr>
                            <td>#<?php echo $c['id']; ?></td>
                            <td><?php echo htmlspecialchars($c['titulo']); ?></td>
                            <td><?php echo htmlspecialchars($c['materia']); ?></td>
                            <td><?php echo htmlspecialchars($c['tipo']); ?></td>
                            <td>
                                <?php
                                $cls = 'badge-muted';
                                if ($c['status'] === 'Publicado') $cls = 'badge-success';
                                if ($c['status'] === 'Em revisão') $cls = 'badge-warning';
                                if ($c['status'] === 'Rascunho') $cls = 'badge-muted';
                                ?>
                                <span class="badge <?php echo $cls; ?>"><?php echo $c['status']; ?></span>
                            </td>
                            <td>
                                <button class="btn btn-ghost btn-sm">Editar</button>
                                <button class="btn btn-ghost btn-sm">Remover</button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require 'includes/footer.php'; ?>
