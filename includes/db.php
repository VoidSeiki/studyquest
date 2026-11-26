<?php
/**
 * Acesso ao banco via PDO com prepared statements (sem emulação).
 *
 * Importante: com ATTR_EMULATE_PREPARES = false, cada placeholder nomeado só
 * pode aparecer uma vez na consulta. Por isso o projeto usa placeholders
 * posicionais (?). Valores de LIMIT são sempre convertidos para int antes de
 * entrar no SQL (nunca vêm direto do usuário).
 */

function db(): PDO
{
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    $c = sq_config();
    $dsn = 'mysql:host=' . $c['db_host'] . ';port=' . (int) $c['db_port']
        . ';dbname=' . $c['db_name'] . ';charset=utf8mb4';

    try {
        $pdo = new PDO($dsn, (string) $c['db_user'], (string) $c['db_pass'], [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    } catch (PDOException $e) {
        // Registra apenas o código do erro: a mensagem do driver pode citar usuário/host.
        error_log('[StudyQuest] Falha ao conectar no banco (código ' . $e->getCode() . ').');
        throw new SqBancoIndisponivel('db_connection');
    }

    return $pdo;
}

/** Retorna todas as linhas. */
function db_all(string $sql, array $params = []): array
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st->fetchAll();
}

/** Retorna uma linha (ou null). */
function db_one(string $sql, array $params = []): ?array
{
    $st = db()->prepare($sql);
    $st->execute($params);
    $linha = $st->fetch();
    return $linha === false ? null : $linha;
}

/** Retorna o valor da primeira coluna da primeira linha (ou null). */
function db_val(string $sql, array $params = [])
{
    $st = db()->prepare($sql);
    $st->execute($params);
    $valor = $st->fetchColumn();
    return $valor === false ? null : $valor;
}

/** Executa INSERT/UPDATE/DELETE e retorna o número de linhas afetadas. */
function db_exec(string $sql, array $params = []): int
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st->rowCount();
}

/** Executa um INSERT e retorna o id gerado. */
function db_insert(string $sql, array $params = []): int
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return (int) db()->lastInsertId();
}

/**
 * Executa $fn dentro de uma transação. Em caso de exceção faz rollback e
 * relança. Retorna o valor retornado por $fn.
 */
function db_transacao(callable $fn)
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $resultado = $fn($pdo);
        $pdo->commit();
        return $resultado;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}
