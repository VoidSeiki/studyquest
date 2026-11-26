<?php
/**
 * Gerenciamento de conteúdos (atividades, questões e alternativas) pelo admin.
 */

function listar_materias(): array
{
    return db_all('SELECT id, nome, icone, cor FROM materias ORDER BY nome');
}

function conteudo_lista_admin(string $busca = '', int $materiaId = 0, string $situacao = ''): array
{
    $where = [];
    $params = [];
    if ($busca !== '') {
        $where[] = 'a.titulo LIKE ?';
        $params[] = '%' . addcslashes($busca, '%_\\') . '%';
    }
    if ($materiaId > 0) {
        $where[] = 'a.materia_id = ?';
        $params[] = $materiaId;
    }
    if ($situacao === 'publicada') {
        $where[] = 'a.publicada = 1';
    } elseif ($situacao === 'rascunho') {
        $where[] = 'a.publicada = 0';
    }

    $sql = "SELECT a.id, a.titulo, a.tipo, a.dificuldade, a.xp_recompensa, a.publicada, m.nome AS materia,
                   (SELECT COUNT(*) FROM questoes q WHERE q.atividade_id = a.id) AS n_questoes,
                   (SELECT COUNT(*) FROM tentativas t WHERE t.atividade_id = a.id AND t.status <> 'em_andamento') AS n_tentativas
            FROM atividades a JOIN materias m ON m.id = a.materia_id"
        . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
        . ' ORDER BY a.id DESC LIMIT 200';
    return db_all($sql, $params);
}

/** Carrega uma atividade para edição, no mesmo formato de conteudo_normalizar_post(). */
function conteudo_carregar(int $id): ?array
{
    $a = db_one('SELECT * FROM atividades WHERE id = ?', [$id]);
    if (!$a) {
        return null;
    }
    $questoes = [];
    foreach (questoes_da_atividade($id) as $q) {
        $alts = [];
        foreach ($q['alternativas'] as $alt) {
            $alts[] = ['texto' => $alt['texto'], 'correta' => (int) $alt['correta']];
        }
        $questoes[] = [
            'id'             => (int) $q['id'],
            'enunciado'      => $q['enunciado'],
            'tipo'           => $q['tipo'],
            'resposta_texto' => (string) $q['resposta_texto'],
            'explicacao'     => (string) $q['explicacao'],
            'alternativas'   => $alts,
        ];
    }
    return [
        'id'             => (int) $a['id'],
        'titulo'         => $a['titulo'],
        'materia_id'     => (int) $a['materia_id'],
        'tipo'           => $a['tipo'],
        'dificuldade'    => $a['dificuldade'],
        'duracao_min'    => (int) $a['duracao_min'],
        'xp_recompensa'  => (int) $a['xp_recompensa'],
        'nota_minima'    => (int) $a['nota_minima'],
        'descricao'      => $a['descricao'],
        'conteudo_texto' => (string) $a['conteudo_texto'],
        'publicada'      => (int) $a['publicada'],
        'questoes'       => $questoes,
    ];
}

function conteudo_vazio(): array
{
    return [
        'id' => null, 'titulo' => '', 'materia_id' => 0, 'tipo' => 'quiz', 'dificuldade' => 'medio',
        'duracao_min' => 10, 'xp_recompensa' => 100, 'nota_minima' => 60, 'descricao' => '',
        'conteudo_texto' => '', 'publicada' => 0, 'questoes' => [],
    ];
}

function conteudo_questao_vazia(string $tipo = 'multipla'): array
{
    return [
        'id' => null, 'enunciado' => '', 'tipo' => $tipo, 'resposta_texto' => '', 'explicacao' => '',
        'alternativas' => [
            ['texto' => '', 'correta' => 0],
            ['texto' => '', 'correta' => 0],
        ],
    ];
}

/** Converte o POST do formulário na estrutura de dados (sem validar). */
function conteudo_normalizar_post(array $p): array
{
    $txt = function ($chave) use ($p) {
        $v = $p[$chave] ?? '';
        return is_string($v) ? trim($v) : '';
    };

    $d = [
        'id'             => null,
        'titulo'         => $txt('titulo'),
        'materia_id'     => para_int($p['materia_id'] ?? null),
        'tipo'           => $txt('tipo'),
        'dificuldade'    => $txt('dificuldade'),
        'duracao_min'    => para_int($p['duracao_min'] ?? null),
        'xp_recompensa'  => para_int($p['xp_recompensa'] ?? null),
        'nota_minima'    => para_int($p['nota_minima'] ?? null),
        'descricao'      => $txt('descricao'),
        'conteudo_texto' => $txt('conteudo_texto'),
        'publicada'      => !empty($p['publicada']) ? 1 : 0,
        'questoes'       => [],
    ];

    $qs = $p['q'] ?? [];
    if (!is_array($qs)) {
        return $d;
    }

    foreach ($qs as $q) {
        if (!is_array($q)) {
            continue;
        }
        $tipo = (isset($q['tipo']) && is_string($q['tipo']) && isset(TIPOS_QUESTAO[$q['tipo']])) ? $q['tipo'] : 'multipla';
        $correta = (isset($q['correta']) && is_scalar($q['correta'])) ? (string) $q['correta'] : null;

        $alts = [];
        if (isset($q['alt']) && is_array($q['alt'])) {
            foreach ($q['alt'] as $chave => $texto) {
                if (!is_scalar($texto)) {
                    continue;
                }
                $alts[] = [
                    'texto'   => trim((string) $texto),
                    'correta' => ($correta !== null && (string) $chave === $correta) ? 1 : 0,
                ];
            }
        }

        $d['questoes'][] = [
            'id'             => para_int($q['id'] ?? null) > 0 ? para_int($q['id'] ?? null) : null,
            'enunciado'      => (isset($q['enunciado']) && is_string($q['enunciado'])) ? trim($q['enunciado']) : '',
            'tipo'           => $tipo,
            'resposta_texto' => (isset($q['resposta_texto']) && is_string($q['resposta_texto'])) ? trim($q['resposta_texto']) : '',
            'explicacao'     => (isset($q['explicacao']) && is_string($q['explicacao'])) ? trim($q['explicacao']) : '',
            'alternativas'   => $alts,
        ];
    }
    return $d;
}

/** Retorna uma lista de mensagens de erro (vazia se válido). */
function conteudo_validar(array $d): array
{
    $erros = [];

    $tam = mb_strlen($d['titulo']);
    if ($tam < 3 || $tam > 150) {
        $erros[] = 'O título deve ter entre 3 e 150 caracteres.';
    }
    if (mb_strlen($d['descricao']) > 500) {
        $erros[] = 'A descrição pode ter no máximo 500 caracteres.';
    }
    if (mb_strlen($d['conteudo_texto']) > 20000) {
        $erros[] = 'O texto de apoio pode ter no máximo 20.000 caracteres.';
    }
    if ((int) db_val('SELECT COUNT(*) FROM materias WHERE id = ?', [(int) $d['materia_id']]) === 0) {
        $erros[] = 'Selecione uma matéria válida.';
    }
    if (!isset(TIPOS_ATIVIDADE[$d['tipo']])) {
        $erros[] = 'Selecione um tipo de atividade válido.';
    }
    if (!isset(DIFICULDADES[$d['dificuldade']])) {
        $erros[] = 'Selecione uma dificuldade válida.';
    }
    if ($d['duracao_min'] < 1 || $d['duracao_min'] > 240) {
        $erros[] = 'A duração deve estar entre 1 e 240 minutos.';
    }
    if ($d['xp_recompensa'] < 0 || $d['xp_recompensa'] > 2000) {
        $erros[] = 'O XP de recompensa deve estar entre 0 e 2000.';
    }
    if ($d['nota_minima'] < 0 || $d['nota_minima'] > 100) {
        $erros[] = 'A nota mínima deve estar entre 0 e 100.';
    }

    $nq = count($d['questoes']);
    if ($nq > 50) {
        $erros[] = 'Uma atividade pode ter no máximo 50 questões.';
    }
    if ($d['publicada'] && $nq < 1) {
        $erros[] = 'Para publicar, a atividade precisa ter pelo menos 1 questão.';
    }

    foreach ($d['questoes'] as $i => $q) {
        $n = $i + 1;
        $tamEnun = mb_strlen($q['enunciado']);
        if ($tamEnun < 3 || $tamEnun > 1000) {
            $erros[] = "Questão $n: o enunciado deve ter entre 3 e 1000 caracteres.";
        }
        if (mb_strlen($q['explicacao']) > 500) {
            $erros[] = "Questão $n: a explicação pode ter no máximo 500 caracteres.";
        }

        if ($q['tipo'] === 'texto') {
            $aceitas = array_filter(array_map('trim', explode(';', $q['resposta_texto'])), function ($x) {
                return $x !== '';
            });
            if (!$aceitas) {
                $erros[] = "Questão $n: informe ao menos uma resposta aceita.";
            } elseif (mb_strlen($q['resposta_texto']) > 255) {
                $erros[] = "Questão $n: as respostas aceitas somam mais de 255 caracteres.";
            }
        } else {
            $preenchidas = 0;
            $corretas = 0;
            $corretaVazia = false;
            foreach ($q['alternativas'] as $alt) {
                if (mb_strlen($alt['texto']) > 255) {
                    $erros[] = "Questão $n: cada alternativa pode ter no máximo 255 caracteres.";
                }
                if ($alt['texto'] !== '') {
                    $preenchidas++;
                    if ($alt['correta']) {
                        $corretas++;
                    }
                } elseif ($alt['correta']) {
                    $corretaVazia = true;
                }
            }
            if ($preenchidas < 2) {
                $erros[] = "Questão $n: informe pelo menos 2 alternativas.";
            } elseif ($preenchidas > 6) {
                $erros[] = "Questão $n: use no máximo 6 alternativas.";
            }
            if ($corretas !== 1 || $corretaVazia) {
                $erros[] = "Questão $n: marque exatamente 1 alternativa correta (e preenchida).";
            }
        }
    }
    return $erros;
}

/** Salva (cria ou atualiza) a atividade com suas questões. Retorna o id. */
function conteudo_salvar(?int $id, array $d, int $adminId): int
{
    return db_transacao(function () use ($id, $d, $adminId) {
        $campos = [
            $d['materia_id'], $d['titulo'], $d['descricao'],
            $d['conteudo_texto'] !== '' ? $d['conteudo_texto'] : null,
            $d['tipo'], $d['dificuldade'], $d['duracao_min'], $d['xp_recompensa'], $d['nota_minima'], $d['publicada'],
        ];

        if ($id === null) {
            $id = db_insert(
                'INSERT INTO atividades (materia_id, titulo, descricao, conteudo_texto, tipo, dificuldade, duracao_min, xp_recompensa, nota_minima, publicada, criado_por)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                array_merge($campos, [$adminId])
            );
        } else {
            db_exec(
                'UPDATE atividades SET materia_id = ?, titulo = ?, descricao = ?, conteudo_texto = ?, tipo = ?, dificuldade = ?,
                        duracao_min = ?, xp_recompensa = ?, nota_minima = ?, publicada = ? WHERE id = ?',
                array_merge($campos, [$id])
            );
        }

        // Questões já existentes desta atividade (só elas podem ser atualizadas por id).
        $existentes = [];
        foreach (db_all('SELECT id FROM questoes WHERE atividade_id = ?', [$id]) as $l) {
            $existentes[(int) $l['id']] = true;
        }

        $mantidas = [];
        $ordem = 0;
        foreach ($d['questoes'] as $q) {
            $ordem++;
            $resposta = null;
            if ($q['tipo'] === 'texto') {
                $partes = array_filter(array_map('trim', explode(';', $q['resposta_texto'])), function ($x) {
                    return $x !== '';
                });
                $resposta = implode(';', $partes);
            }
            $explicacao = $q['explicacao'] !== '' ? $q['explicacao'] : null;

            if ($q['id'] !== null && isset($existentes[$q['id']])) {
                $qid = (int) $q['id'];
                db_exec(
                    'UPDATE questoes SET enunciado = ?, tipo = ?, resposta_texto = ?, explicacao = ?, ordem = ? WHERE id = ? AND atividade_id = ?',
                    [$q['enunciado'], $q['tipo'], $resposta, $explicacao, $ordem, $qid, $id]
                );
            } else {
                $qid = db_insert(
                    'INSERT INTO questoes (atividade_id, enunciado, tipo, resposta_texto, explicacao, ordem) VALUES (?, ?, ?, ?, ?, ?)',
                    [$id, $q['enunciado'], $q['tipo'], $resposta, $explicacao, $ordem]
                );
            }
            $mantidas[$qid] = true;

            db_exec('DELETE FROM alternativas WHERE questao_id = ?', [$qid]);
            if ($q['tipo'] === 'multipla') {
                $ordemAlt = 0;
                foreach ($q['alternativas'] as $alt) {
                    if ($alt['texto'] === '') {
                        continue;
                    }
                    $ordemAlt++;
                    db_exec(
                        'INSERT INTO alternativas (questao_id, texto, correta, ordem) VALUES (?, ?, ?, ?)',
                        [$qid, $alt['texto'], $alt['correta'] ? 1 : 0, $ordemAlt]
                    );
                }
            }
        }

        foreach (array_keys($existentes) as $qidAntigo) {
            if (!isset($mantidas[$qidAntigo])) {
                db_exec('DELETE FROM questoes WHERE id = ? AND atividade_id = ?', [$qidAntigo, $id]);
            }
        }
        return $id;
    });
}

/** Publica/despublica. Para publicar exige ao menos 1 questão. Retorna mensagem de erro ou null. */
function conteudo_alterar_publicacao(int $id, bool $publicar): ?string
{
    $a = db_one('SELECT id FROM atividades WHERE id = ?', [$id]);
    if (!$a) {
        return 'Atividade não encontrada.';
    }
    if ($publicar) {
        $n = (int) db_val('SELECT COUNT(*) FROM questoes WHERE atividade_id = ?', [$id]);
        if ($n < 1) {
            return 'Adicione ao menos 1 questão antes de publicar.';
        }
    }
    db_exec('UPDATE atividades SET publicada = ? WHERE id = ?', [$publicar ? 1 : 0, $id]);
    return null;
}

function conteudo_remover(int $id): int
{
    // Questões, alternativas e tentativas são removidas em cascata; o XP já concedido permanece.
    return db_exec('DELETE FROM atividades WHERE id = ?', [$id]);
}
