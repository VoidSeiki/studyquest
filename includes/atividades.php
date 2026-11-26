<?php
/**
 * Atividades, tentativas, correção e concessão de XP.
 *
 * PROTEÇÃO CONTRA XP REPETIDO
 * ---------------------------
 * 1) O XP só é concedido em finalizar_tentativa(), por POST + CSRF, nunca em GET.
 * 2) Dentro de uma transação, a linha do usuário e a da tentativa são travadas
 *    (SELECT ... FOR UPDATE). Se a tentativa já foi finalizada, nada é concedido.
 * 3) O XP de uma atividade só é concedido se ainda não existir um evento
 *    'conclusao' para (usuário, atividade) e a chave única de xp_eventos
 *    impede duplicidade mesmo em caso de corrida.
 */

// ---------------------------------------------------------------------
// Listagem / consulta
// ---------------------------------------------------------------------

/** Atividades publicadas com o status do usuário. Chaves compatíveis com o antigo $atividades. */
function listar_atividades_usuario(int $uid): array
{
    $sql = "SELECT a.id, a.titulo, a.descricao, a.tipo, a.dificuldade, a.duracao_min, a.xp_recompensa, a.nota_minima,
                   m.nome AS materia, m.icone, m.cor,
                   (SELECT COUNT(*) FROM questoes q WHERE q.atividade_id = a.id) AS n_questoes,
                   (SELECT MAX(t.percentual) FROM tentativas t WHERE t.atividade_id = a.id AND t.usuario_id = ? AND t.status <> 'em_andamento') AS melhor,
                   (SELECT COUNT(*) FROM tentativas t2 WHERE t2.atividade_id = a.id AND t2.usuario_id = ? AND t2.status = 'concluida') AS aprovacoes,
                   (SELECT t3.id FROM tentativas t3 WHERE t3.atividade_id = a.id AND t3.usuario_id = ? AND t3.status = 'em_andamento' ORDER BY t3.id DESC LIMIT 1) AS tentativa_andamento
            FROM atividades a
            JOIN materias m ON m.id = a.materia_id
            WHERE a.publicada = 1
              AND EXISTS (SELECT 1 FROM questoes q2 WHERE q2.atividade_id = a.id)
            ORDER BY m.nome, a.id";
    $linhas = db_all($sql, [$uid, $uid, $uid]);

    $saida = [];
    foreach ($linhas as $l) {
        $nQuestoes = (int) $l['n_questoes'];
        $aprovada = ((int) $l['aprovacoes']) > 0;
        $andamento = $l['tentativa_andamento'] !== null ? (int) $l['tentativa_andamento'] : null;
        $respondidas = 0;
        $progresso = 0;

        if ($aprovada) {
            $progresso = 100;
        } elseif ($andamento !== null) {
            $respondidas = contar_respondidas($andamento);
            $progresso = $nQuestoes > 0 ? min(99, (int) floor($respondidas * 100 / $nQuestoes)) : 0;
        }

        $saida[] = [
            'id'                  => (int) $l['id'],
            'materia'             => $l['materia'],
            'titulo'              => $l['titulo'],
            'descricao'           => $l['descricao'],
            'tipo'                => TIPOS_ATIVIDADE[$l['tipo']] ?? $l['tipo'],
            'duracao'             => (int) $l['duracao_min'] . ' min',
            'xp'                  => (int) $l['xp_recompensa'],
            'dificuldade'         => DIFICULDADES[$l['dificuldade']] ?? $l['dificuldade'],
            'icone'               => $l['icone'],
            'cor'                 => $l['cor'],
            'progresso'           => $progresso,
            'n_questoes'          => $nQuestoes,
            'respondidas'         => $respondidas,
            'aprovada'            => $aprovada,
            'melhor'              => $l['melhor'] !== null ? (int) $l['melhor'] : null,
            'tentativa_andamento' => $andamento,
        ];
    }
    return $saida;
}

/** Atividade publicada e com ao menos 1 questão (ou null). */
function atividade_publicada(int $id): ?array
{
    $a = db_one(
        'SELECT a.*, m.nome AS materia, m.icone, m.cor,
                (SELECT COUNT(*) FROM questoes q WHERE q.atividade_id = a.id) AS n_questoes
         FROM atividades a JOIN materias m ON m.id = a.materia_id
         WHERE a.id = ? AND a.publicada = 1',
        [$id]
    );
    if (!$a || (int) $a['n_questoes'] < 1) {
        return null;
    }
    return $a;
}

function historico_atividade_usuario(int $uid, int $atividadeId, int $limite = 5): array
{
    $limite = max(1, min(50, $limite));
    return db_all(
        "SELECT id, status, finalizada_em, acertos, total_questoes, percentual, xp_concedido, tempo_segundos
         FROM tentativas WHERE usuario_id = ? AND atividade_id = ? AND status <> 'em_andamento'
         ORDER BY finalizada_em DESC, id DESC LIMIT " . $limite,
        [$uid, $atividadeId]
    );
}

/** Questões com alternativas (inclui o gabarito: nunca imprima 'correta' na tela de resolução). */
function questoes_da_atividade(int $atividadeId): array
{
    $questoes = db_all(
        'SELECT id, enunciado, tipo, resposta_texto, explicacao, ordem FROM questoes WHERE atividade_id = ? ORDER BY ordem, id',
        [$atividadeId]
    );
    if (!$questoes) {
        return [];
    }

    $ids = array_map(function ($q) {
        return (int) $q['id'];
    }, $questoes);
    $marcadores = implode(',', array_fill(0, count($ids), '?'));
    $alternativas = db_all(
        "SELECT id, questao_id, texto, correta, ordem FROM alternativas WHERE questao_id IN ($marcadores) ORDER BY ordem, id",
        $ids
    );

    $porQuestao = [];
    foreach ($alternativas as $alt) {
        $porQuestao[(int) $alt['questao_id']][] = $alt;
    }
    foreach ($questoes as $i => $q) {
        $questoes[$i]['alternativas'] = $porQuestao[(int) $q['id']] ?? [];
    }
    return $questoes;
}

function tentativa_em_andamento_usuario(int $uid): ?array
{
    return db_one(
        "SELECT t.id, a.titulo FROM tentativas t JOIN atividades a ON a.id = t.atividade_id
         WHERE t.usuario_id = ? AND t.status = 'em_andamento' ORDER BY t.id DESC LIMIT 1",
        [$uid]
    );
}

/** Primeira atividade publicada que o usuário ainda não concluiu com aprovação. */
function proxima_atividade_sugerida(int $uid): ?array
{
    return db_one(
        "SELECT a.id, a.titulo FROM atividades a
         WHERE a.publicada = 1
           AND EXISTS (SELECT 1 FROM questoes q WHERE q.atividade_id = a.id)
           AND NOT EXISTS (SELECT 1 FROM tentativas t WHERE t.atividade_id = a.id AND t.usuario_id = ? AND t.status = 'concluida')
         ORDER BY a.id LIMIT 1",
        [$uid]
    );
}

/** Histórico de atividades finalizadas do usuário. */
function historico_usuario(int $uid, int $limite = 100): array
{
    $limite = max(1, min(500, $limite));
    return db_all(
        "SELECT t.id, t.status, t.finalizada_em, t.acertos, t.total_questoes, t.percentual, t.tempo_segundos, t.xp_concedido,
                a.id AS atividade_id, a.titulo, m.nome AS materia, m.icone, m.cor
         FROM tentativas t
         JOIN atividades a ON a.id = t.atividade_id
         JOIN materias m ON m.id = a.materia_id
         WHERE t.usuario_id = ? AND t.status <> 'em_andamento'
         ORDER BY t.finalizada_em DESC, t.id DESC LIMIT " . $limite,
        [$uid]
    );
}

// ---------------------------------------------------------------------
// Tentativas
// ---------------------------------------------------------------------

/** Cria (ou reaproveita) a tentativa em andamento. Retorna o id ou null se a atividade não estiver disponível. */
function iniciar_tentativa(int $uid, int $atividadeId): ?int
{
    return db_transacao(function () use ($uid, $atividadeId) {
        // Trava a linha do usuário: evita duas tentativas em andamento por cliques duplos.
        db_val('SELECT id FROM usuarios WHERE id = ? FOR UPDATE', [$uid]);

        if (!atividade_publicada($atividadeId)) {
            return null;
        }

        $existente = db_val(
            "SELECT id FROM tentativas WHERE usuario_id = ? AND atividade_id = ? AND status = 'em_andamento' ORDER BY id DESC LIMIT 1",
            [$uid, $atividadeId]
        );
        if ($existente !== null) {
            return (int) $existente;
        }

        return db_insert(
            'INSERT INTO tentativas (usuario_id, atividade_id, status, iniciada_em) VALUES (?, ?, ?, ?)',
            [$uid, $atividadeId, 'em_andamento', date('Y-m-d H:i:s')]
        );
    });
}

/** Carrega a tentativa SOMENTE se pertencer ao usuário. */
function carregar_tentativa(int $tentativaId, int $uid): ?array
{
    return db_one('SELECT * FROM tentativas WHERE id = ? AND usuario_id = ?', [$tentativaId, $uid]);
}

function contar_respondidas(int $tentativaId): int
{
    return (int) db_val('SELECT COUNT(*) FROM respostas_usuario WHERE tentativa_id = ?', [$tentativaId]);
}

/** Respostas salvas, indexadas por questao_id. */
function respostas_da_tentativa(int $tentativaId): array
{
    $mapa = [];
    foreach (db_all('SELECT questao_id, alternativa_id, resposta_texto, correta FROM respostas_usuario WHERE tentativa_id = ?', [$tentativaId]) as $r) {
        $mapa[(int) $r['questao_id']] = $r;
    }
    return $mapa;
}

/**
 * Salva (upsert) as respostas enviadas em $resp (questao_id => valor).
 * Só aceita questões desta atividade e alternativas desta questão.
 * Retorna quantas questões estão respondidas depois do salvamento.
 */
function salvar_respostas(array $tentativa, array $resp): int
{
    if ($tentativa['status'] !== 'em_andamento') {
        return contar_respondidas((int) $tentativa['id']);
    }

    $tid = (int) $tentativa['id'];
    $questoes = questoes_da_atividade((int) $tentativa['atividade_id']);

    db_transacao(function () use ($tid, $questoes, $resp) {
        foreach ($questoes as $q) {
            $qid = (int) $q['id'];
            if (!array_key_exists($qid, $resp) || !is_string($resp[$qid])) {
                continue; // não enviada: mantém o que já estava salvo
            }
            $valor = trim($resp[$qid]);

            if ($q['tipo'] === 'multipla') {
                $altId = null;
                foreach ($q['alternativas'] as $alt) {
                    if ((string) $alt['id'] === $valor) {
                        $altId = (int) $alt['id'];
                        break;
                    }
                }
                if ($altId === null) {
                    db_exec('DELETE FROM respostas_usuario WHERE tentativa_id = ? AND questao_id = ?', [$tid, $qid]);
                } else {
                    db_exec(
                        'INSERT INTO respostas_usuario (tentativa_id, questao_id, alternativa_id, resposta_texto)
                         VALUES (?, ?, ?, NULL)
                         ON DUPLICATE KEY UPDATE alternativa_id = VALUES(alternativa_id), resposta_texto = NULL, correta = NULL',
                        [$tid, $qid, $altId]
                    );
                }
            } else {
                $texto = mb_substr($valor, 0, 255);
                if ($texto === '') {
                    db_exec('DELETE FROM respostas_usuario WHERE tentativa_id = ? AND questao_id = ?', [$tid, $qid]);
                } else {
                    db_exec(
                        'INSERT INTO respostas_usuario (tentativa_id, questao_id, alternativa_id, resposta_texto)
                         VALUES (?, ?, NULL, ?)
                         ON DUPLICATE KEY UPDATE alternativa_id = NULL, resposta_texto = VALUES(resposta_texto), correta = NULL',
                        [$tid, $qid, $texto]
                    );
                }
            }
        }
    });

    return contar_respondidas($tid);
}

// ---------------------------------------------------------------------
// Correção
// ---------------------------------------------------------------------

/** minúsculas, sem acentos, espaços normalizados, sem ponto final. */
function normalizar_texto(string $s): string
{
    $s = mb_strtolower(trim($s), 'UTF-8');
    $s = strtr($s, [
        'á' => 'a', 'à' => 'a', 'â' => 'a', 'ã' => 'a', 'ä' => 'a',
        'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
        'í' => 'i', 'ì' => 'i', 'î' => 'i', 'ï' => 'i',
        'ó' => 'o', 'ò' => 'o', 'ô' => 'o', 'õ' => 'o', 'ö' => 'o',
        'ú' => 'u', 'ù' => 'u', 'û' => 'u', 'ü' => 'u',
        'ç' => 'c', 'ñ' => 'n',
    ]);
    $s = preg_replace('/\s+/u', ' ', $s);
    $s = preg_replace('/\s*\/\s*/u', '/', (string) $s);
    return rtrim((string) $s, " .");
}

function respostas_equivalentes(string $a, string $b): bool
{
    $na = normalizar_texto($a);
    $nb = normalizar_texto($b);
    if ($na === '' || $nb === '') {
        return false;
    }
    if ($na === $nb) {
        return true;
    }
    // números: aceita vírgula ou ponto decimal ("1,5" == "1.5")
    $ca = str_replace(',', '.', $na);
    $cb = str_replace(',', '.', $nb);
    if (is_numeric($ca) && is_numeric($cb)) {
        return abs((float) $ca - (float) $cb) < 1e-9;
    }
    return false;
}

/** $resposta é a linha de respostas_usuario (ou null se não respondida). */
function corrigir_resposta(array $questao, ?array $resposta): bool
{
    if ($resposta === null) {
        return false;
    }

    if ($questao['tipo'] === 'multipla') {
        if (!isset($resposta['alternativa_id']) || $resposta['alternativa_id'] === null) {
            return false;
        }
        foreach ($questao['alternativas'] as $alt) {
            if ((int) $alt['id'] === (int) $resposta['alternativa_id']) {
                return (int) $alt['correta'] === 1;
            }
        }
        return false;
    }

    $texto = (string) ($resposta['resposta_texto'] ?? '');
    if (trim($texto) === '') {
        return false;
    }
    foreach (explode(';', (string) $questao['resposta_texto']) as $aceita) {
        if (respostas_equivalentes($texto, $aceita)) {
            return true;
        }
    }
    return false;
}

// ---------------------------------------------------------------------
// Finalização (corrige, calcula nota, concede XP, atualiza nível/sequência/conquistas)
// ---------------------------------------------------------------------

/**
 * Finaliza a tentativa de forma atômica e idempotente.
 * Retorna ['erro' => ...] se não encontrada, ['ja_finalizada' => true, ...] se já
 * estava finalizada (nenhum XP é concedido de novo) ou o resumo do resultado.
 */
function finalizar_tentativa(int $tentativaId, int $uid): array
{
    return db_transacao(function () use ($tentativaId, $uid) {
        // 1) Trava o usuário e a tentativa: serializa finalizações simultâneas.
        $u = db_one('SELECT * FROM usuarios WHERE id = ? FOR UPDATE', [$uid]);
        if (!$u) {
            return ['erro' => 'usuario'];
        }
        $t = db_one('SELECT * FROM tentativas WHERE id = ? AND usuario_id = ? FOR UPDATE', [$tentativaId, $uid]);
        if (!$t) {
            return ['erro' => 'nao_encontrada'];
        }
        if ($t['status'] !== 'em_andamento') {
            return ['ja_finalizada' => true, 'tentativa_id' => $tentativaId];
        }

        $ativ = db_one('SELECT id, nota_minima, xp_recompensa, duracao_min FROM atividades WHERE id = ?', [(int) $t['atividade_id']]);
        if (!$ativ) {
            return ['erro' => 'atividade'];
        }

        // 2) Correção feita inteiramente no servidor.
        $questoes = questoes_da_atividade((int) $ativ['id']);
        $respostas = respostas_da_tentativa($tentativaId);
        $total = count($questoes);
        $acertos = 0;
        $respondidas = 0;
        foreach ($questoes as $q) {
            $qid = (int) $q['id'];
            $resp = $respostas[$qid] ?? null;
            if ($resp !== null) {
                $respondidas++;
            }
            $ok = corrigir_resposta($q, $resp);
            if ($resp !== null) {
                db_exec('UPDATE respostas_usuario SET correta = ? WHERE tentativa_id = ? AND questao_id = ?', [$ok ? 1 : 0, $tentativaId, $qid]);
            }
            if ($ok) {
                $acertos++;
            }
        }
        $percentual = $total > 0 ? (int) floor($acertos * 100 / $total) : 0;
        $aprovada = $total > 0 && $percentual >= (int) $ativ['nota_minima'];

        // 3) Tempo de estudo medido pelo servidor (com teto, para ignorar abas esquecidas).
        $agora = time();
        $iniciada = strtotime((string) $t['iniciada_em']);
        $duracao = max(0, $agora - ($iniciada !== false ? $iniciada : $agora));
        $teto = max(300, (int) $ativ['duracao_min'] * 60 * 2);
        $duracao = min($duracao, $teto);
        $hoje = date('Y-m-d', $agora);
        $agoraSql = date('Y-m-d H:i:s', $agora);

        // 4) XP: somente na primeira conclusão aprovada desta atividade.
        $xp = 0;
        if ($aprovada) {
            $jaGanhou = (int) db_val(
                "SELECT COUNT(*) FROM xp_eventos WHERE usuario_id = ? AND atividade_id = ? AND motivo = 'conclusao'",
                [$uid, (int) $ativ['id']]
            );
            if ($jaGanhou === 0) {
                $xp = (int) $ativ['xp_recompensa'];
            }
        }

        $xpAntes = (int) $u['xp_total'];
        $nivelAntes = nivel_por_xp($xpAntes);
        $xpDepois = $xpAntes + $xp;
        $nivelDepois = nivel_por_xp($xpDepois);

        // 5) Registra o resultado (a cláusula status='em_andamento' é a trava final).
        $linhas = db_exec(
            "UPDATE tentativas SET status = ?, finalizada_em = ?, data_estudo = ?, acertos = ?, total_questoes = ?, percentual = ?,
                    tempo_segundos = ?, xp_concedido = ?, nivel_antes = ?, nivel_depois = ?
             WHERE id = ? AND status = 'em_andamento'",
            [$aprovada ? 'concluida' : 'reprovada', $agoraSql, $hoje, $acertos, $total, $percentual, $duracao, $xp, $nivelAntes, $nivelDepois, $tentativaId]
        );
        if ($linhas !== 1) {
            throw new RuntimeException('Tentativa já finalizada por outra requisição.');
        }

        if ($xp > 0) {
            db_insert(
                'INSERT INTO xp_eventos (usuario_id, atividade_id, tentativa_id, pontos, motivo, criado_em) VALUES (?, ?, ?, ?, ?, ?)',
                [$uid, (int) $ativ['id'], $tentativaId, $xp, 'conclusao', $agoraSql]
            );
        }

        // 6) Sequência de estudos (conta o dia se houve ao menos 1 resposta).
        $sequencia = (int) $u['sequencia_atual'];
        $maior = (int) $u['maior_sequencia'];
        $ultimo = $u['ultimo_estudo'];
        if ($respondidas >= 1) {
            $sequencia = sequencia_apos_estudo($u['ultimo_estudo'], (int) $u['sequencia_atual'], $hoje);
            $maior = max($maior, $sequencia);
            $ultimo = $hoje;
        }

        db_exec(
            'UPDATE usuarios SET xp_total = ?, nivel = ?, sequencia_atual = ?, maior_sequencia = ?, ultimo_estudo = ? WHERE id = ?',
            [$xpDepois, $nivelDepois, $sequencia, $maior, $ultimo, $uid]
        );

        // 7) Conquistas
        $novas = avaliar_conquistas($uid, $tentativaId);

        return [
            'tentativa_id' => $tentativaId,
            'status'       => $aprovada ? 'concluida' : 'reprovada',
            'acertos'      => $acertos,
            'total'        => $total,
            'percentual'   => $percentual,
            'xp'           => $xp,
            'nivel_antes'  => $nivelAntes,
            'nivel_depois' => $nivelDepois,
            'conquistas'   => $novas,
        ];
    });
}

// ---------------------------------------------------------------------
// Resultado (tela de recompensa)
// ---------------------------------------------------------------------

/** Dados do resultado de uma tentativa do usuário, com revisão questão a questão. */
function resultado_tentativa(int $tentativaId, int $uid): ?array
{
    $t = db_one(
        'SELECT t.*, a.titulo, a.nota_minima, a.xp_recompensa, m.nome AS materia, m.icone
         FROM tentativas t
         JOIN atividades a ON a.id = t.atividade_id
         JOIN materias m ON m.id = a.materia_id
         WHERE t.id = ? AND t.usuario_id = ?',
        [$tentativaId, $uid]
    );
    if (!$t) {
        return null;
    }
    if ($t['status'] === 'em_andamento') {
        return $t;
    }

    $questoes = questoes_da_atividade((int) $t['atividade_id']);
    $respostas = respostas_da_tentativa($tentativaId);

    $revisao = [];
    foreach ($questoes as $q) {
        $qid = (int) $q['id'];
        $r = $respostas[$qid] ?? null;
        $sua = null;
        $gabarito = '';

        if ($q['tipo'] === 'multipla') {
            $corretas = [];
            foreach ($q['alternativas'] as $alt) {
                if ((int) $alt['correta'] === 1) {
                    $corretas[] = $alt['texto'];
                }
                if ($r !== null && $r['alternativa_id'] !== null && (int) $alt['id'] === (int) $r['alternativa_id']) {
                    $sua = $alt['texto'];
                }
            }
            $gabarito = implode(' / ', $corretas);
        } else {
            $sua = $r !== null ? $r['resposta_texto'] : null;
            $gabarito = trim((string) explode(';', (string) $q['resposta_texto'])[0]);
        }

        $revisao[] = [
            'enunciado'  => $q['enunciado'],
            'sua'        => $sua,
            'gabarito'   => $gabarito,
            'acertou'    => $r !== null && $r['correta'] !== null && (int) $r['correta'] === 1,
            'explicacao' => $q['explicacao'],
        ];
    }
    $t['revisao'] = $revisao;

    $t['conquistas'] = db_all(
        'SELECT c.nome, c.descricao, c.icone FROM usuarios_conquistas uc
         JOIN conquistas c ON c.id = uc.conquista_id
         WHERE uc.tentativa_id = ? AND uc.usuario_id = ? ORDER BY c.id',
        [$tentativaId, $uid]
    );
    return $t;
}
