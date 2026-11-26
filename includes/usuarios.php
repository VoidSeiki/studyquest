<?php
/**
 * Operações com usuários (cadastro, perfil e administração).
 * O cadastro público SEMPRE cria papel 'aluno' (o papel nunca vem do formulário público).
 */

function email_existe(string $email, ?int $exceto = null): bool
{
    if ($exceto !== null) {
        return (int) db_val('SELECT COUNT(*) FROM usuarios WHERE email = ? AND id <> ?', [$email, $exceto]) > 0;
    }
    return (int) db_val('SELECT COUNT(*) FROM usuarios WHERE email = ?', [$email]) > 0;
}

/** Cria um usuário e suas metas padrão. Retorna o id. */
function usuario_criar(string $nome, string $email, string $senha, string $serie, string $papel = 'aluno', string $status = 'ativo'): int
{
    if (!isset(PAPEIS[$papel]) || !isset(STATUS_USUARIO[$status])) {
        throw new InvalidArgumentException('Papel ou status inválido.');
    }
    $hash = password_hash($senha, PASSWORD_DEFAULT);
    $cor = CORES_AVATAR[random_int(0, count(CORES_AVATAR) - 1)];

    return db_transacao(function () use ($nome, $email, $hash, $serie, $papel, $status, $cor) {
        $id = db_insert(
            'INSERT INTO usuarios (nome, email, senha_hash, serie, papel, status, avatar_cor, xp_total, nivel, criado_em)
             VALUES (?, ?, ?, ?, ?, ?, ?, 0, 1, ?)',
            [$nome, mb_strtolower($email), $hash, $serie, $papel, $status, $cor, date('Y-m-d H:i:s')]
        );
        garantir_metas_padrao($id);
        return $id;
    });
}

function usuario_atualizar_perfil(int $uid, string $nome, string $serie, string $cor): void
{
    db_exec('UPDATE usuarios SET nome = ?, serie = ?, avatar_cor = ? WHERE id = ?', [$nome, $serie, $cor, $uid]);
}

function usuario_definir_senha(int $uid, string $novaSenha): void
{
    db_exec('UPDATE usuarios SET senha_hash = ? WHERE id = ?', [password_hash($novaSenha, PASSWORD_DEFAULT), $uid]);
}

// ---------------------------------------------------------------------
// Painel administrativo
// ---------------------------------------------------------------------

function admin_listar_usuarios(string $busca = '', string $status = ''): array
{
    $where = [];
    $params = [];
    if ($busca !== '') {
        $like = '%' . addcslashes($busca, '%_\\') . '%';
        $where[] = '(nome LIKE ? OR email LIKE ?)';
        $params[] = $like;
        $params[] = $like;
    }
    if (isset(STATUS_USUARIO[$status])) {
        $where[] = 'status = ?';
        $params[] = $status;
    }
    $sql = 'SELECT id, nome, email, papel, status, serie, nivel, xp_total, criado_em, ultimo_login FROM usuarios'
        . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
        . ' ORDER BY criado_em DESC, id DESC LIMIT 200';
    return db_all($sql, $params);
}

function admin_buscar_usuario(int $id): ?array
{
    return db_one('SELECT id, nome, email, papel, status, serie, nivel, xp_total, criado_em, ultimo_login FROM usuarios WHERE id = ?', [$id]);
}

/** Lê os campos do formulário de usuário (POST) já saneados. */
function admin_usuario_dados_post(): array
{
    return [
        'nome'   => post_str('nome'),
        'email'  => mb_strtolower(post_str('email')),
        'serie'  => post_str('serie'),
        'papel'  => post_str('papel'),
        'status' => post_str('status'),
        'senha'  => isset($_POST['senha']) && is_string($_POST['senha']) ? $_POST['senha'] : '',
    ];
}

/** Retorna array campo => mensagem de erro (vazio se tudo certo). */
function admin_usuario_validar(array $d, ?int $idEdicao): array
{
    $erros = [];
    if (($e = validar_nome($d['nome'])) !== null) {
        $erros['nome'] = $e;
    }
    if (($e = validar_email_valor($d['email'])) !== null) {
        $erros['email'] = $e;
    } elseif (email_existe($d['email'], $idEdicao)) {
        $erros['email'] = 'Já existe uma conta com este e-mail.';
    }
    if (($e = validar_serie($d['serie'])) !== null) {
        $erros['serie'] = $e;
    }
    if (!isset(PAPEIS[$d['papel']])) {
        $erros['papel'] = 'Selecione um papel válido.';
    }
    if (!isset(STATUS_USUARIO[$d['status']])) {
        $erros['status'] = 'Selecione um status válido.';
    }
    if ($idEdicao === null && $d['senha'] === '') {
        $erros['senha'] = 'Informe uma senha para a nova conta.';
    } elseif ($d['senha'] !== '' && ($e = validar_senha_valor($d['senha'])) !== null) {
        $erros['senha'] = $e;
    }
    return $erros;
}

/** Atualiza um usuário (senha só é alterada se informada). */
function admin_usuario_atualizar(int $id, array $d): void
{
    db_transacao(function () use ($id, $d) {
        db_exec(
            'UPDATE usuarios SET nome = ?, email = ?, serie = ?, papel = ?, status = ? WHERE id = ?',
            [$d['nome'], $d['email'], $d['serie'], $d['papel'], $d['status'], $id]
        );
        if ($d['senha'] !== '') {
            usuario_definir_senha($id, $d['senha']);
        }
    });
}

function admin_usuario_alterar_status(int $id, string $status): int
{
    if (!isset(STATUS_USUARIO[$status])) {
        return 0;
    }
    return db_exec('UPDATE usuarios SET status = ? WHERE id = ?', [$status, $id]);
}

function admin_usuario_remover(int $id): int
{
    // Tentativas, respostas, metas e conquistas são removidas por ON DELETE CASCADE.
    return db_exec('DELETE FROM usuarios WHERE id = ?', [$id]);
}
