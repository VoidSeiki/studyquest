<?php
/**
 * StudyQuest - Bootstrap da aplicação.
 *
 * Antes este arquivo guardava os arrays com dados fictícios. Agora ele:
 *  - carrega a configuração (config/local.php, variáveis de ambiente ou padrões do XAMPP);
 *  - configura tratamento de erros e cabeçalhos de segurança;
 *  - carrega os módulos (db, helpers, auth, gamificação, atividades, conteúdos);
 *  - inicia a sessão (somente em requisições web).
 *
 * Os dados que antes eram arrays fixos ($usuario_logado, $atividades, $metas,
 * $ranking, $conquistas_lista, $admin_*) agora vêm do banco de dados e são
 * montados nas páginas com os MESMOS nomes de variáveis e chaves.
 */

if (defined('SQ_BOOT')) {
    return;
}
define('SQ_BOOT', true);
define('SQ_ROOT', dirname(__DIR__));

date_default_timezone_set('America/Sao_Paulo');
if (function_exists('mb_internal_encoding')) {
    mb_internal_encoding('UTF-8');
}

/** Exceção usada quando não há conexão com o banco (sem expor credenciais). */
class SqBancoIndisponivel extends RuntimeException
{
}

/** Lê a configuração: padrões do XAMPP < config/local.php < variáveis de ambiente. */
function sq_config(): array
{
    static $cfg = null;
    if ($cfg !== null) {
        return $cfg;
    }

    $cfg = [
        'db_host' => '127.0.0.1',
        'db_port' => 3306,
        'db_name' => 'studyquest',
        'db_user' => 'root',
        'db_pass' => '',
        'debug'   => false,
    ];

    $arquivo = SQ_ROOT . '/config/local.php';
    if (is_file($arquivo)) {
        $local = require $arquivo;
        if (is_array($local)) {
            $cfg = array_merge($cfg, $local);
        }
    }

    $ambiente = [
        'db_host' => 'SQ_DB_HOST',
        'db_port' => 'SQ_DB_PORT',
        'db_name' => 'SQ_DB_NAME',
        'db_user' => 'SQ_DB_USER',
        'db_pass' => 'SQ_DB_PASS',
        'debug'   => 'SQ_DEBUG',
    ];
    foreach ($ambiente as $chave => $variavel) {
        $valor = getenv($variavel);
        if ($valor !== false && $valor !== '') {
            $cfg[$chave] = $valor;
        }
    }

    $cfg['debug'] = filter_var($cfg['debug'], FILTER_VALIDATE_BOOLEAN);
    return $cfg;
}

// ---------------------------------------------------------------------
// Tratamento de erros: nada de detalhes internos para o usuário final.
// ---------------------------------------------------------------------
error_reporting(E_ALL);
ini_set('display_errors', sq_config()['debug'] ? '1' : '0');
ini_set('log_errors', '1');

set_exception_handler(function (Throwable $e) {
    error_log('[StudyQuest] ' . get_class($e) . ': ' . $e->getMessage() . ' em ' . $e->getFile() . ':' . $e->getLine());

    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, 'Erro: ' . $e->getMessage() . PHP_EOL);
        exit(1);
    }

    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/html; charset=UTF-8');
    }

    $mensagem = 'Ocorreu um erro inesperado. Tente novamente em instantes.';
    if ($e instanceof SqBancoIndisponivel) {
        $mensagem = 'Não foi possível conectar ao banco de dados. Verifique se o MySQL está ligado e se o arquivo database.sql foi importado (veja o README).';
    }
    $detalhe = '';
    if (sq_config()['debug']) {
        $detalhe = '<pre style="text-align:left;white-space:pre-wrap;background:#f1f5f9;padding:12px;border-radius:8px;">'
            . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . '</pre>';
    }

    echo '<!DOCTYPE html><html lang="pt-BR"><head><meta charset="UTF-8">'
        . '<meta name="viewport" content="width=device-width, initial-scale=1.0">'
        . '<title>Erro · StudyQuest</title></head>'
        . '<body style="font-family:Segoe UI,Arial,sans-serif;background:#f8fafc;display:flex;min-height:100vh;align-items:center;justify-content:center;margin:0;">'
        . '<div style="background:#fff;border:1px solid #e2e8f0;border-radius:16px;padding:36px;max-width:480px;text-align:center;">'
        . '<h1 style="margin-top:0;color:#4338ca;">Ops, algo deu errado</h1>'
        . '<p style="color:#64748b;">' . htmlspecialchars($mensagem, ENT_QUOTES, 'UTF-8') . '</p>'
        . $detalhe
        . '<p><a href="index.php" style="color:#5b4ff7;font-weight:600;">Voltar ao início</a></p>'
        . '</div></body></html>';
    exit(1);
});

// ---------------------------------------------------------------------
// Cabeçalhos de segurança (somente web)
// ---------------------------------------------------------------------
if (PHP_SAPI !== 'cli' && !headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: same-origin');
    header("Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; script-src 'self'; form-action 'self'; frame-ancestors 'self'; base-uri 'self'");
}

// ---------------------------------------------------------------------
// Módulos
// ---------------------------------------------------------------------
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/gamificacao.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/usuarios.php';
require_once __DIR__ . '/atividades.php';
require_once __DIR__ . '/conteudos.php';
require_once __DIR__ . '/relatorios.php';

if (PHP_SAPI !== 'cli') {
    sessao_iniciar();
}
