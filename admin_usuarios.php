<?php
require_once 'includes/config.php';
$page_title = 'Gerenciar Usuários';
$active_menu = 'admin';
require 'includes/header.php';
?>

<div class="app-shell">
    <?php require 'includes/sidebar.php'; ?>

    <div class="main-content">
        <div class="topbar">
            <div style="display:flex; align-items:center; gap:10px;">
                <button class="hamburger">☰</button>
                <h1>Gerenciar Usuários</h1>
            </div>
            <div class="topbar-right">
                <div class="avatar" style="background:<?php echo $usuario_logado['avatar_cor']; ?>">
                    <?php echo $usuario_logado['iniciais']; ?>
                </div>
            </div>
        </div>

        <div class="page-body">
            <div class="breadcrumb"><a href="admin.php">Painel Admin</a> / Gerenciar Usuários</div>

            <div class="panel-title-row">
                <h2 style="font-size:18px;">Usuários cadastrados</h2>
                <button class="btn btn-primary btn-sm">+ Novo usuário</button>
            </div>

            <div class="card table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Nome</th>
                            <th>E-mail</th>
                            <th>Nível</th>
                            <th>Status</th>
                            <th>Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($admin_usuarios as $u): ?>
                        <tr>
                            <td>#<?php echo $u['id']; ?></td>
                            <td><?php echo htmlspecialchars($u['nome']); ?></td>
                            <td><?php echo htmlspecialchars($u['email']); ?></td>
                            <td>Nível <?php echo $u['nivel']; ?></td>
                            <td>
                                <?php
                                $cls = 'badge-muted';
                                if ($u['status'] === 'Ativo') $cls = 'badge-success';
                                if ($u['status'] === 'Pendente') $cls = 'badge-warning';
                                if ($u['status'] === 'Inativo') $cls = 'badge-danger';
                                ?>
                                <span class="badge <?php echo $cls; ?>"><?php echo $u['status']; ?></span>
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
