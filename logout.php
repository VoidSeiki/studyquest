<?php
require_once __DIR__ . '/includes/config.php';

// Logout só por POST + CSRF (evita que um link/imagem externa deslogue o usuário).
if (!metodo_post()) {
    redirecionar('index.php');
}
csrf_exigir();

auth_sair();
sessao_iniciar();
flash('success', 'Você saiu da sua conta. Até logo!');
redirecionar('login.php');
