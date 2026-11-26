<?php
/**
 * Cria (ou promove) a PRIMEIRA conta de administrador do StudyQuest.
 *
 * Só funciona pela linha de comando (nunca pelo navegador), por isso não existe
 * nenhuma rota web capaz de criar administradores e o cadastro público jamais
 * concede esse papel.
 *
 * Uso (no XAMPP / Windows):
 *   C:\xampp\php\php.exe bin\criar_admin.php
 *   C:\xampp\php\php.exe bin\criar_admin.php --nome="Maria Admin" --email=maria@escola.com
 *   C:\xampp\php\php.exe bin\criar_admin.php --email=aluno@exemplo.com --promover
 *
 * A senha é pedida no terminal (ou lida da variável de ambiente SQ_ADMIN_SENHA
 * para uso automatizado). Ela nunca é gravada em arquivo nem exibida.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Execute este script apenas pela linha de comando.');
}

require_once __DIR__ . '/../includes/config.php';

function perguntar(string $texto): string
{
    fwrite(STDOUT, $texto);
    $linha = fgets(STDIN);
    return trim((string) $linha);
}

function perguntar_senha(string $texto): string
{
    fwrite(STDOUT, $texto);
    $windows = stripos(PHP_OS, 'WIN') === 0;
    if (!$windows) {
        @system('stty -echo');
    }
    $linha = fgets(STDIN);
    if (!$windows) {
        @system('stty echo');
        fwrite(STDOUT, PHP_EOL);
    }
    return rtrim((string) $linha, "\r\n");
}

function sair(string $mensagem, int $codigo = 1): void
{
    fwrite($codigo === 0 ? STDOUT : STDERR, $mensagem . PHP_EOL);
    exit($codigo);
}

$opts = getopt('', ['nome::', 'email::', 'promover']);
$promover = isset($opts['promover']);

$email = isset($opts['email']) && is_string($opts['email']) ? mb_strtolower(trim($opts['email'])) : '';
if ($email === '') {
    $email = mb_strtolower(perguntar('E-mail do administrador: '));
}
if (($erro = validar_email_valor($email)) !== null) {
    sair($erro);
}

$existente = db_one('SELECT id, nome, papel FROM usuarios WHERE email = ?', [$email]);

if ($existente) {
    if ($existente['papel'] === 'admin') {
        sair('Esta conta já é administradora. Nada a fazer.', 0);
    }
    if (!$promover) {
        sair('Já existe uma conta com este e-mail. Para torná-la administradora, rode novamente com --promover.');
    }
    db_exec("UPDATE usuarios SET papel = 'admin', status = 'ativo' WHERE id = ?", [(int) $existente['id']]);
    sair('Conta de ' . $existente['nome'] . ' promovida a administradora.', 0);
}

$nome = isset($opts['nome']) && is_string($opts['nome']) ? trim($opts['nome']) : '';
if ($nome === '') {
    $nome = perguntar('Nome do administrador: ');
}
if (($erro = validar_nome($nome)) !== null) {
    sair($erro);
}

$senha = getenv('SQ_ADMIN_SENHA');
if ($senha === false || $senha === '') {
    $senha = perguntar_senha('Senha (mín. 10 caracteres, com letras e números): ');
    $conf = perguntar_senha('Confirme a senha: ');
    if ($senha !== $conf) {
        sair('As senhas não conferem.');
    }
}
if (($erro = validar_senha_valor($senha, 10)) !== null) {
    sair($erro);
}

$id = usuario_criar($nome, $email, $senha, SERIES_ESCOLARES[0], 'admin', 'ativo');
sair('Administrador criado com sucesso (id ' . $id . '). Entre em login.php com o e-mail ' . $email . '.', 0);
