<?php
/**
 * Autenticação e autorização.
 *
 * - Sessões PHP com cookie HttpOnly + SameSite=Lax (Secure quando HTTPS).
 * - Senhas com password_hash()/password_verify().
 * - Regeneração do ID de sessão no login.
 * - Cada requisição recarrega o usuário do banco: se a conta for desativada
 *   ou removida por um admin, o acesso cai imediatamente.
 */

const SESSAO_OCIOSA_MAX = 7200;          // 2 horas sem atividade
const SESSAO_LEMBRAR_MAX = 2592000;      // 30 dias (opção "Lembrar de mim")
const LOGIN_MAX_FALHAS = 5;              // falhas por e-mail na janela
const LOGIN_MAX_FALHAS_IP = 20;          // falhas por IP na janela
const LOGIN_JANELA_MIN = 15;
// Hash de uma senha qualquer, usado para igualar o tempo de resposta quando o e-mail não existe.
const HASH_FALSO = '$2y$10$YHUaq2yKDSbYbIUNVZ9Q3OfvPstoBS2yZ4Jz1XOF3F8SPSyw.HsEm';

function sessao_iniciar(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    $pasta = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_trans_sid', '0');
    // O tempo ocioso é controlado abaixo; aqui só evitamos que o coletor de lixo apague antes.
    ini_set('session.gc_maxlifetime', (string) SESSAO_LEMBRAR_MAX);

    session_name('SQSESSID');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => $pasta === '' ? '/' : $pasta . '/',
        'secure'   => $https,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();

    $limite = !empty($_SESSION['lembrar']) ? SESSAO_LEMBRAR_MAX : SESSAO_OCIOSA_MAX;
    if (isset($_SESSION['ultima_atividade']) && (time() - (int) $_SESSION['ultima_atividade']) > $limite) {
        $_SESSION = [];
        session_regenerate_id(true);
    }
    $_SESSION['ultima_atividade'] = time();
}

function usuario_logado_id(): ?int
{
    return isset($_SESSION['usuario_id']) ? (int) $_SESSION['usuario_id'] : null;
}

/** Usuário da sessão (linha da tabela usuarios) ou null. Só retorna contas ativas. */
function usuario_atual(): ?array
{
    static $cache = false;
    if ($cache !== false) {
        return $cache;
    }

    $id = usuario_logado_id();
    if (!$id) {
        $cache = null;
        return null;
    }

    $u = db_one('SELECT * FROM usuarios WHERE id = ?', [$id]);
    if (!$u || $u['status'] !== 'ativo') {
        unset($_SESSION['usuario_id']);
        session_regenerate_id(true);
        flash('warning', 'Sua sessão foi encerrada. Entre novamente.');
        $cache = null;
        return null;
    }

    $cache = $u;
    return $u;
}

/** Exige usuário autenticado. Retorna o array $usuario_logado usado pelos templates. */
function exigir_login(): array
{
    $u = usuario_atual();
    if (!$u) {
        redirecionar('login.php');
    }
    return montar_usuario_logado($u);
}

/** Exige usuário autenticado E administrador. */
function exigir_admin(): array
{
    $u = usuario_atual();
    if (!$u) {
        redirecionar('login.php');
    }
    if ($u['papel'] !== 'admin') {
        pagina_erro(403, 'Acesso restrito', 'Esta área é exclusiva para administradores.');
    }
    return montar_usuario_logado($u);
}

function ip_cliente(): string
{
    // Não confiamos em cabeçalhos X-Forwarded-For (podem ser forjados).
    return substr((string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'), 0, 45);
}

function login_bloqueado(string $email): bool
{
    $desde = date('Y-m-d H:i:s', time() - LOGIN_JANELA_MIN * 60);
    $porEmail = (int) db_val('SELECT COUNT(*) FROM login_falhas WHERE email = ? AND criado_em >= ?', [$email, $desde]);
    $porIp = (int) db_val('SELECT COUNT(*) FROM login_falhas WHERE ip = ? AND criado_em >= ?', [ip_cliente(), $desde]);
    return $porEmail >= LOGIN_MAX_FALHAS || $porIp >= LOGIN_MAX_FALHAS_IP;
}

function login_registrar_falha(string $email): void
{
    db_exec('INSERT INTO login_falhas (email, ip, criado_em) VALUES (?, ?, ?)', [mb_substr($email, 0, 160), ip_cliente(), date('Y-m-d H:i:s')]);
    // Limpeza de registros antigos
    db_exec('DELETE FROM login_falhas WHERE criado_em < ?', [date('Y-m-d H:i:s', time() - 86400)]);
}

/**
 * Valida credenciais. Retorna ['ok' => bool, 'erro' => ?string, 'usuario' => ?array].
 * A mensagem de erro é genérica para não revelar se o e-mail existe.
 */
function auth_tentar_login(string $email, string $senha): array
{
    $email = mb_strtolower(trim($email));

    if (login_bloqueado($email)) {
        return ['ok' => false, 'erro' => 'Muitas tentativas de login. Aguarde alguns minutos e tente novamente.', 'usuario' => null];
    }

    $u = db_one('SELECT * FROM usuarios WHERE email = ?', [$email]);
    $hash = $u ? $u['senha_hash'] : HASH_FALSO;
    $confere = password_verify($senha, $hash);

    if (!$u || !$confere) {
        login_registrar_falha($email);
        return ['ok' => false, 'erro' => 'E-mail ou senha incorretos.', 'usuario' => null];
    }

    if ($u['status'] !== 'ativo') {
        $msg = $u['status'] === 'pendente'
            ? 'Sua conta ainda está pendente de aprovação.'
            : 'Esta conta está inativa. Fale com um administrador.';
        return ['ok' => false, 'erro' => $msg, 'usuario' => null];
    }

    if (password_needs_rehash($u['senha_hash'], PASSWORD_DEFAULT)) {
        db_exec('UPDATE usuarios SET senha_hash = ? WHERE id = ?', [password_hash($senha, PASSWORD_DEFAULT), (int) $u['id']]);
    }
    db_exec('DELETE FROM login_falhas WHERE email = ?', [$email]);

    return ['ok' => true, 'erro' => null, 'usuario' => $u];
}

/** Abre a sessão do usuário (regenera o ID para evitar fixação de sessão). */
function auth_entrar(array $u, bool $lembrar = false): void
{
    session_regenerate_id(true);
    unset($_SESSION['csrf']);
    $_SESSION['usuario_id'] = (int) $u['id'];
    $_SESSION['lembrar'] = $lembrar ? 1 : 0;
    $_SESSION['ultima_atividade'] = time();

    if ($lembrar) {
        $p = session_get_cookie_params();
        setcookie(session_name(), session_id(), [
            'expires'  => time() + SESSAO_LEMBRAR_MAX,
            'path'     => $p['path'],
            'secure'   => $p['secure'],
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    db_exec('UPDATE usuarios SET ultimo_login = ? WHERE id = ?', [date('Y-m-d H:i:s'), (int) $u['id']]);
}

/** Encerra a sessão por completo (logout). */
function auth_sair(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires'  => time() - 42000,
            'path'     => $p['path'],
            'domain'   => $p['domain'],
            'secure'   => $p['secure'],
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }
    session_destroy();
}
