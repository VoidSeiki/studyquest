<?php
/**
 * Funções utilitárias do StudyQuest.
 */

// ---------------------------------------------------------------------
// Constantes de domínio
// ---------------------------------------------------------------------
const SERIES_ESCOLARES = [
    '6º ano', '7º ano', '8º ano', '9º ano',
    '1ª série do Ensino Médio', '2ª série do Ensino Médio', '3ª série do Ensino Médio',
];
const CORES_AVATAR = ['#5b4ff7', '#16a34a', '#f5a623', '#0891b2', '#dc2626', '#db2777', '#0f766e', '#7c3aed'];
const TIPOS_ATIVIDADE = ['quiz' => 'Quiz', 'exercicios' => 'Exercícios', 'leitura' => 'Leitura'];
const DIFICULDADES = ['facil' => 'Fácil', 'medio' => 'Médio', 'dificil' => 'Difícil'];
const PAPEIS = ['aluno' => 'Aluno', 'admin' => 'Administrador'];
const STATUS_USUARIO = ['ativo' => 'Ativo', 'inativo' => 'Inativo', 'pendente' => 'Pendente'];
const TIPOS_QUESTAO = ['multipla' => 'Múltipla escolha', 'texto' => 'Resposta curta'];

// ---------------------------------------------------------------------
// Saída segura (XSS)
// ---------------------------------------------------------------------
function e($valor): string
{
    return htmlspecialchars((string) ($valor ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// ---------------------------------------------------------------------
// Requisição / redirecionamento
// ---------------------------------------------------------------------
function metodo_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

/** Redireciona para um destino INTERNO fixo (nunca repasse URLs vindas do usuário). */
function redirecionar(string $destino): void
{
    header('Location: ' . $destino);
    exit;
}

function post_str(string $campo): string
{
    $v = $_POST[$campo] ?? '';
    if (!is_string($v)) {
        return '';
    }
    $v = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $v);
    return trim((string) $v);
}

function para_int($valor, int $padrao = 0): int
{
    if (is_int($valor)) {
        return $valor;
    }
    if (is_string($valor) && preg_match('/^-?\d{1,9}$/', trim($valor))) {
        return (int) trim($valor);
    }
    return $padrao;
}

function post_int(string $campo, int $padrao = 0): int
{
    return para_int($_POST[$campo] ?? null, $padrao);
}

function get_int(string $campo, int $padrao = 0): int
{
    return para_int($_GET[$campo] ?? null, $padrao);
}

function get_str(string $campo): string
{
    $v = $_GET[$campo] ?? '';
    return is_string($v) ? trim($v) : '';
}

// ---------------------------------------------------------------------
// Mensagens flash
// ---------------------------------------------------------------------
function flash(string $tipo, string $mensagem): void
{
    if (!isset($_SESSION['flash']) || !is_array($_SESSION['flash'])) {
        $_SESSION['flash'] = [];
    }
    $_SESSION['flash'][] = ['tipo' => $tipo, 'msg' => $mensagem];
}

function flash_render(): void
{
    if (empty($_SESSION['flash']) || !is_array($_SESSION['flash'])) {
        return;
    }
    foreach ($_SESSION['flash'] as $f) {
        $tipo = in_array($f['tipo'], ['success', 'error', 'info', 'warning'], true) ? $f['tipo'] : 'info';
        echo '<div class="alert alert-' . $tipo . '" role="alert">' . e($f['msg']) . '</div>';
    }
    unset($_SESSION['flash']);
}

// ---------------------------------------------------------------------
// CSRF
// ---------------------------------------------------------------------
function csrf_token(): string
{
    if (empty($_SESSION['csrf']) || !is_string($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/** Valida o token CSRF de qualquer POST. Interrompe a requisição se inválido. */
function csrf_exigir(): void
{
    $enviado = $_POST['csrf_token'] ?? '';
    if (!is_string($enviado) || $enviado === '' || !hash_equals(csrf_token(), $enviado)) {
        pagina_erro(419, 'Sessão expirada', 'Não foi possível validar o formulário. Volte, atualize a página e tente novamente.');
    }
}

// ---------------------------------------------------------------------
// Página de erro amigável (403, 404, 419...)
// ---------------------------------------------------------------------
function pagina_erro(int $codigo, string $titulo, string $mensagem): void
{
    http_response_code($codigo);
    $page_title = $titulo;
    require __DIR__ . '/header.php';
    echo '<div class="reward-wrap" style="background:var(--bg);">';
    echo '<div class="card card-pad" style="max-width:460px;width:100%;text-align:center;">';
    echo '<div style="font-size:42px;margin-bottom:8px;">' . ($codigo === 403 ? '🔒' : ($codigo === 404 ? '🔎' : '⚠️')) . '</div>';
    echo '<h1 style="margin:0 0 8px;font-size:22px;">' . e($titulo) . '</h1>';
    echo '<p style="color:var(--muted);margin:0 0 22px;">' . e($mensagem) . '</p>';
    echo '<a href="' . (usuario_logado_id() ? 'dashboard.php' : 'index.php') . '" class="btn btn-primary">Voltar ao início</a>';
    echo '</div></div>';
    require __DIR__ . '/footer.php';
    exit;
}

// ---------------------------------------------------------------------
// Formatação
// ---------------------------------------------------------------------
function fmt_num($n): string
{
    return number_format((int) $n, 0, ',', '.');
}

function fmt_data($data, bool $hora = true): string
{
    if (empty($data)) {
        return '—';
    }
    $ts = strtotime((string) $data);
    if ($ts === false) {
        return '—';
    }
    return date($hora ? 'd/m/Y H:i' : 'd/m/Y', $ts);
}

function fmt_duracao($segundos): string
{
    $s = max(0, (int) $segundos);
    if ($s < 60) {
        return $s . ' s';
    }
    $m = intdiv($s, 60);
    if ($m < 60) {
        return $m . ' min';
    }
    return intdiv($m, 60) . ' h ' . str_pad((string) ($m % 60), 2, '0', STR_PAD_LEFT) . ' min';
}

function fmt_mes_ano($data): string
{
    $meses = ['janeiro', 'fevereiro', 'março', 'abril', 'maio', 'junho', 'julho', 'agosto', 'setembro', 'outubro', 'novembro', 'dezembro'];
    $ts = strtotime((string) $data);
    if ($ts === false) {
        return '—';
    }
    return ucfirst($meses[(int) date('n', $ts) - 1]) . ' de ' . date('Y', $ts);
}

function iniciais(string $nome): string
{
    $partes = preg_split('/\s+/u', trim($nome), -1, PREG_SPLIT_NO_EMPTY);
    if (!$partes) {
        return '?';
    }
    $primeira = mb_strtoupper(mb_substr($partes[0], 0, 1));
    if (count($partes) === 1) {
        return $primeira;
    }
    return $primeira . mb_strtoupper(mb_substr($partes[count($partes) - 1], 0, 1));
}

/** "Maria Silva Santos" -> "Maria S." (privacidade no ranking). */
function nome_publico(string $nome): string
{
    $partes = preg_split('/\s+/u', trim($nome), -1, PREG_SPLIT_NO_EMPTY);
    if (!$partes) {
        return 'Aluno';
    }
    if (count($partes) === 1) {
        return $partes[0];
    }
    return $partes[0] . ' ' . mb_strtoupper(mb_substr($partes[count($partes) - 1], 0, 1)) . '.';
}

function classe_badge_status_usuario(string $status): string
{
    if ($status === 'ativo') {
        return 'badge-success';
    }
    if ($status === 'pendente') {
        return 'badge-warning';
    }
    return 'badge-danger';
}

// ---------------------------------------------------------------------
// Validações (retornam mensagem de erro ou null)
// ---------------------------------------------------------------------
function validar_nome(string $nome): ?string
{
    $tam = mb_strlen($nome);
    if ($tam < 2 || $tam > 100) {
        return 'Informe um nome com 2 a 100 caracteres.';
    }
    return null;
}

function validar_email_valor(string $email): ?string
{
    if ($email === '' || mb_strlen($email) > 160 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return 'Informe um e-mail válido.';
    }
    return null;
}

function validar_senha_valor(string $senha, int $minimo = 8): ?string
{
    // bcrypt considera no máximo 72 bytes
    if (strlen($senha) < $minimo) {
        return 'A senha deve ter pelo menos ' . $minimo . ' caracteres.';
    }
    if (strlen($senha) > 72) {
        return 'A senha pode ter no máximo 72 caracteres.';
    }
    if (!preg_match('/[A-Za-z]/', $senha) || !preg_match('/\d/', $senha)) {
        return 'A senha deve conter letras e números.';
    }
    return null;
}

function validar_serie(string $serie): ?string
{
    return in_array($serie, SERIES_ESCOLARES, true) ? null : 'Selecione uma série válida.';
}

/** Retorna os campos de data-confirm de forma segura para uso em atributos HTML. */
function attr_confirmar(string $mensagem): string
{
    return 'data-confirm="' . e($mensagem) . '"';
}
