<?php
/**
 * Gamificação do StudyQuest. Todos os cálculos acontecem no servidor.
 *
 * REGRAS
 * ------
 * XP:       cada atividade concede o XP configurado (xp_recompensa) UMA ÚNICA VEZ
 *           por usuário, na primeira conclusão aprovada (nota >= nota_minima).
 *           Refazer a atividade é treino e não concede XP.
 * Níveis:   o XP total necessário para ALCANÇAR o nível N é 50 * N * (N - 1):
 *           N2 = 100, N3 = 300, N4 = 600, N5 = 1.000, N6 = 1.500 ... (máx. 100).
 * Sequência: um dia conta como "estudado" quando o usuário finaliza uma tentativa
 *           com pelo menos 1 resposta. Dia seguinte consecutivo = sequência + 1;
 *           pular um dia reinicia em 1.
 * Metas:    minutos por dia, atividades por semana, XP por semana e dias de
 *           sequência. A semana vai de segunda a domingo.
 * Conquistas: ver tabela "conquistas" (regras avaliadas ao finalizar atividades).
 */

const NIVEL_MAXIMO = 100;

const TIPOS_META = [
    'minutos_diarios'     => ['rotulo' => 'Estudar %d minutos por dia',         'unidade' => 'min',   'padrao' => 20,  'min' => 5,  'max' => 600,   'periodo' => 'Diária'],
    'atividades_semanais' => ['rotulo' => 'Concluir %d atividades esta semana', 'unidade' => 'ativ.', 'padrao' => 5,   'min' => 1,  'max' => 50,    'periodo' => 'Semanal'],
    'xp_semanal'          => ['rotulo' => 'Ganhar %d XP esta semana',           'unidade' => 'XP',    'padrao' => 500, 'min' => 50, 'max' => 10000, 'periodo' => 'Semanal'],
    'sequencia_dias'      => ['rotulo' => 'Manter sequência de %d dias',        'unidade' => 'dias',  'padrao' => 7,   'min' => 2,  'max' => 365,   'periodo' => 'Contínua'],
];

// ---------------------------------------------------------------------
// XP e níveis
// ---------------------------------------------------------------------
function xp_limite_nivel(int $nivel): int
{
    return 50 * $nivel * ($nivel - 1);
}

function nivel_por_xp(int $xp): int
{
    $nivel = 1;
    while ($nivel < NIVEL_MAXIMO && $xp >= xp_limite_nivel($nivel + 1)) {
        $nivel++;
    }
    return $nivel;
}

/** Retorna nível, XP dentro do nível, XP necessário no nível e % de progresso. */
function progresso_nivel(int $xpTotal): array
{
    $nivel = nivel_por_xp($xpTotal);
    $inicio = xp_limite_nivel($nivel);
    $fim = xp_limite_nivel($nivel + 1);
    $necessario = $fim - $inicio;

    if ($nivel >= NIVEL_MAXIMO) {
        return ['nivel' => $nivel, 'xp_atual' => $necessario, 'xp_proximo' => $necessario, 'pct' => 100, 'xp_restante' => 0];
    }

    $atual = $xpTotal - $inicio;
    return [
        'nivel'       => $nivel,
        'xp_atual'    => $atual,
        'xp_proximo'  => $necessario,
        'pct'         => (int) floor($atual * 100 / $necessario),
        'xp_restante' => $fim - $xpTotal,
    ];
}

// ---------------------------------------------------------------------
// Datas e sequência
// ---------------------------------------------------------------------
function inicio_semana(?string $base = null): string
{
    $ts = $base !== null ? strtotime($base) : time();
    $diaSemana = (int) date('N', $ts); // 1 = segunda ... 7 = domingo
    return date('Y-m-d', strtotime('-' . ($diaSemana - 1) . ' days', $ts));
}

/** Sequência exibida: se o último estudo foi antes de ontem, a sequência foi quebrada. */
function sequencia_efetiva(?array $u): int
{
    if (!$u || empty($u['ultimo_estudo'])) {
        return 0;
    }
    $hoje = date('Y-m-d');
    $ontem = date('Y-m-d', strtotime('-1 day'));
    if ($u['ultimo_estudo'] === $hoje || $u['ultimo_estudo'] === $ontem) {
        return (int) $u['sequencia_atual'];
    }
    return 0;
}

/** Nova sequência após estudar em $hoje. */
function sequencia_apos_estudo(?string $ultimoEstudo, int $sequenciaAtual, string $hoje): int
{
    if ($ultimoEstudo === $hoje) {
        return max(1, $sequenciaAtual);
    }
    $ontem = date('Y-m-d', strtotime($hoje . ' -1 day'));
    if ($ultimoEstudo === $ontem) {
        return $sequenciaAtual + 1;
    }
    return 1;
}

// ---------------------------------------------------------------------
// Tempo de estudo
// ---------------------------------------------------------------------
function segundos_estudo_dia(int $uid, string $data): int
{
    return (int) db_val(
        "SELECT COALESCE(SUM(tempo_segundos), 0) FROM tentativas WHERE usuario_id = ? AND data_estudo = ? AND status <> 'em_andamento'",
        [$uid, $data]
    );
}

function segundos_estudo_total(int $uid): int
{
    return (int) db_val(
        "SELECT COALESCE(SUM(tempo_segundos), 0) FROM tentativas WHERE usuario_id = ? AND status <> 'em_andamento'",
        [$uid]
    );
}

/** Estudo dos últimos $dias dias (inclui hoje): [['rotulo','data','segundos','minutos'], ...]. */
function estudo_ultimos_dias(int $uid, int $dias = 7): array
{
    $dias = max(1, min(31, $dias));
    $desde = date('Y-m-d', strtotime('-' . ($dias - 1) . ' days'));
    $linhas = db_all(
        "SELECT data_estudo AS dia, SUM(tempo_segundos) AS seg FROM tentativas WHERE usuario_id = ? AND status <> 'em_andamento' AND data_estudo >= ? GROUP BY data_estudo",
        [$uid, $desde]
    );
    $mapa = [];
    foreach ($linhas as $l) {
        $mapa[$l['dia']] = (int) $l['seg'];
    }
    $rotulos = ['Dom', 'Seg', 'Ter', 'Qua', 'Qui', 'Sex', 'Sáb'];
    $saida = [];
    for ($i = $dias - 1; $i >= 0; $i--) {
        $ts = strtotime('-' . $i . ' days');
        $data = date('Y-m-d', $ts);
        $seg = $mapa[$data] ?? 0;
        $saida[] = [
            'rotulo'   => $rotulos[(int) date('w', $ts)],
            'data'     => $data,
            'segundos' => $seg,
            'minutos'  => (int) round($seg / 60),
        ];
    }
    return $saida;
}

function minutos_exibicao(int $segundos): int
{
    if ($segundos <= 0) {
        return 0;
    }
    return max(1, (int) round($segundos / 60));
}

// ---------------------------------------------------------------------
// Metas
// ---------------------------------------------------------------------
function garantir_metas_padrao(int $uid): void
{
    foreach (TIPOS_META as $tipo => $def) {
        db_exec('INSERT IGNORE INTO metas (usuario_id, tipo, alvo) VALUES (?, ?, ?)', [$uid, $tipo, $def['padrao']]);
    }
}

function meta_alvo(int $uid, string $tipo): int
{
    $v = db_val('SELECT alvo FROM metas WHERE usuario_id = ? AND tipo = ?', [$uid, $tipo]);
    if ($v === null) {
        return (int) TIPOS_META[$tipo]['padrao'];
    }
    return (int) $v;
}

/** Metas com progresso calculado. Chaves compatíveis com o antigo array $metas. */
function metas_do_usuario(int $uid): array
{
    garantir_metas_padrao($uid);

    $alvos = [];
    foreach (db_all('SELECT tipo, alvo FROM metas WHERE usuario_id = ?', [$uid]) as $l) {
        $alvos[$l['tipo']] = (int) $l['alvo'];
    }

    $u = db_one('SELECT sequencia_atual, ultimo_estudo FROM usuarios WHERE id = ?', [$uid]);
    $hoje = date('Y-m-d');
    $semana = inicio_semana();

    $segHoje = segundos_estudo_dia($uid, $hoje);
    $ativSemana = (int) db_val(
        "SELECT COUNT(DISTINCT atividade_id) FROM tentativas WHERE usuario_id = ? AND status = 'concluida' AND data_estudo >= ?",
        [$uid, $semana]
    );
    $xpSemana = (int) db_val(
        'SELECT COALESCE(SUM(pontos), 0) FROM xp_eventos WHERE usuario_id = ? AND criado_em >= ?',
        [$uid, $semana . ' 00:00:00']
    );
    $seq = sequencia_efetiva($u);

    $saida = [];
    foreach (TIPOS_META as $tipo => $def) {
        $alvo = $alvos[$tipo] ?? $def['padrao'];
        if ($tipo === 'minutos_diarios') {
            $atual = minutos_exibicao($segHoje);
            $pct = (int) min(100, floor($segHoje * 100 / max(1, $alvo * 60)));
        } else {
            if ($tipo === 'atividades_semanais') {
                $atual = $ativSemana;
            } elseif ($tipo === 'xp_semanal') {
                $atual = $xpSemana;
            } else {
                $atual = $seq;
            }
            $pct = (int) min(100, floor($atual * 100 / max(1, $alvo)));
        }
        $saida[] = [
            'tipo'      => $tipo,
            'titulo'    => sprintf($def['rotulo'], $alvo),
            'atual'     => $atual,
            'total'     => $alvo,
            'unidade'   => $def['unidade'],
            'periodo'   => $def['periodo'],
            'pct'       => $pct,
            'concluida' => $pct >= 100,
        ];
    }
    return $saida;
}

// ---------------------------------------------------------------------
// Conquistas
// ---------------------------------------------------------------------

/**
 * Avalia as conquistas ainda não desbloqueadas e grava as novas.
 * Deve ser chamada DENTRO da transação de finalização de atividade.
 * Retorna a lista de conquistas recém-desbloqueadas.
 */
function avaliar_conquistas(int $uid, ?int $tentativaId): array
{
    $u = db_one('SELECT xp_total, nivel, sequencia_atual FROM usuarios WHERE id = ?', [$uid]);
    if (!$u) {
        return [];
    }

    $pendentes = db_all(
        'SELECT id, nome, descricao, icone, regra, valor, materia_id FROM conquistas
         WHERE ativa = 1 AND id NOT IN (SELECT conquista_id FROM usuarios_conquistas WHERE usuario_id = ?)',
        [$uid]
    );

    $cache = [];
    $novas = [];
    foreach ($pendentes as $c) {
        $metrica = 0;
        switch ($c['regra']) {
            case 'atividades_concluidas':
                if (!isset($cache['concluidas'])) {
                    $cache['concluidas'] = (int) db_val("SELECT COUNT(DISTINCT atividade_id) FROM tentativas WHERE usuario_id = ? AND status = 'concluida'", [$uid]);
                }
                $metrica = $cache['concluidas'];
                break;
            case 'sequencia':
                $metrica = (int) $u['sequencia_atual'];
                break;
            case 'xp_total':
                $metrica = (int) $u['xp_total'];
                break;
            case 'nivel':
                $metrica = (int) $u['nivel'];
                break;
            case 'nota_perfeita':
                if (!isset($cache['perfeitas'])) {
                    $cache['perfeitas'] = (int) db_val("SELECT COUNT(DISTINCT atividade_id) FROM tentativas WHERE usuario_id = ? AND status = 'concluida' AND percentual = 100", [$uid]);
                }
                $metrica = $cache['perfeitas'];
                break;
            case 'materia_atividades':
                $metrica = (int) db_val(
                    "SELECT COUNT(DISTINCT t.atividade_id) FROM tentativas t JOIN atividades a ON a.id = t.atividade_id
                     WHERE t.usuario_id = ? AND t.status = 'concluida' AND a.materia_id = ?",
                    [$uid, (int) $c['materia_id']]
                );
                break;
            case 'meta_diaria':
                $seg = segundos_estudo_dia($uid, date('Y-m-d'));
                $metrica = ($seg >= meta_alvo($uid, 'minutos_diarios') * 60) ? 1 : 0;
                break;
        }

        if ($metrica >= (int) $c['valor']) {
            $linhas = db_exec(
                'INSERT IGNORE INTO usuarios_conquistas (usuario_id, conquista_id, tentativa_id, desbloqueada_em) VALUES (?, ?, ?, ?)',
                [$uid, (int) $c['id'], $tentativaId, date('Y-m-d H:i:s')]
            );
            if ($linhas > 0) {
                $novas[] = $c;
            }
        }
    }
    return $novas;
}

/** Todas as conquistas, marcando as desbloqueadas pelo usuário. */
function conquistas_do_usuario(int $uid): array
{
    $linhas = db_all(
        'SELECT c.id, c.nome, c.descricao, c.icone, uc.desbloqueada_em
         FROM conquistas c
         LEFT JOIN usuarios_conquistas uc ON uc.conquista_id = c.id AND uc.usuario_id = ?
         WHERE c.ativa = 1
         ORDER BY (uc.desbloqueada_em IS NULL), uc.desbloqueada_em DESC, c.id',
        [$uid]
    );
    $saida = [];
    foreach ($linhas as $l) {
        $saida[] = [
            'nome'          => $l['nome'],
            'icone'         => $l['icone'],
            'desc'          => $l['descricao'],
            'desbloqueada'  => $l['desbloqueada_em'] !== null,
            'em'            => $l['desbloqueada_em'],
        ];
    }
    return $saida;
}

function total_conquistas(int $uid): int
{
    return (int) db_val('SELECT COUNT(*) FROM usuarios_conquistas WHERE usuario_id = ?', [$uid]);
}

// ---------------------------------------------------------------------
// Ranking
// ---------------------------------------------------------------------

/**
 * Ranking de alunos ativos por XP. Chaves compatíveis com o antigo $ranking:
 * pos, nome, xp, nivel, voce. Empates compartilham a mesma posição.
 * Se $uid estiver fora do top, sua linha é anexada ao final (fora_do_top = true).
 */
function ranking_lista(int $limite = 10, ?int $uid = null): array
{
    $limite = max(1, min(100, $limite));
    $linhas = db_all(
        "SELECT id, nome, nivel, xp_total FROM usuarios WHERE papel = 'aluno' AND status = 'ativo' ORDER BY xp_total DESC, id ASC LIMIT " . $limite
    );

    $saida = [];
    $posAnterior = 0;
    $xpAnterior = null;
    $contador = 0;
    $euNoTop = false;
    foreach ($linhas as $l) {
        $contador++;
        $xp = (int) $l['xp_total'];
        if ($xpAnterior === null || $xp !== $xpAnterior) {
            $posAnterior = $contador;
        }
        $xpAnterior = $xp;
        $souEu = ($uid !== null && (int) $l['id'] === $uid);
        if ($souEu) {
            $euNoTop = true;
        }
        $saida[] = [
            'pos'         => $posAnterior,
            'nome'        => $souEu ? 'Você' : nome_publico($l['nome']),
            'xp'          => $xp,
            'nivel'       => (int) $l['nivel'],
            'voce'        => $souEu,
            'fora_do_top' => false,
        ];
    }

    if ($uid !== null && !$euNoTop) {
        $eu = db_one("SELECT nivel, xp_total FROM usuarios WHERE id = ? AND papel = 'aluno' AND status = 'ativo'", [$uid]);
        if ($eu) {
            $acima = (int) db_val(
                "SELECT COUNT(*) FROM usuarios WHERE papel = 'aluno' AND status = 'ativo' AND xp_total > ?",
                [(int) $eu['xp_total']]
            );
            $saida[] = [
                'pos'         => $acima + 1,
                'nome'        => 'Você',
                'xp'          => (int) $eu['xp_total'],
                'nivel'       => (int) $eu['nivel'],
                'voce'        => true,
                'fora_do_top' => true,
            ];
        }
    }
    return $saida;
}

// ---------------------------------------------------------------------
// Dados do usuário logado (substitui o antigo array fixo $usuario_logado)
// ---------------------------------------------------------------------
function montar_usuario_logado(array $u): array
{
    $uid = (int) $u['id'];
    $p = progresso_nivel((int) $u['xp_total']);
    $segHoje = segundos_estudo_dia($uid, date('Y-m-d'));

    return [
        'id'            => $uid,
        'papel'         => $u['papel'],
        'nome'          => $u['nome'],
        'email'         => $u['email'],
        'serie'         => $u['serie'],
        'avatar_cor'    => preg_match('/^#[0-9a-fA-F]{6}$/', (string) $u['avatar_cor']) ? $u['avatar_cor'] : '#5b4ff7',
        'iniciais'      => iniciais($u['nome']),
        'nivel'         => $p['nivel'],
        'xp_atual'      => $p['xp_atual'],
        'xp_proximo'    => $p['xp_proximo'],
        'xp_pct'        => $p['pct'],
        'xp_restante'   => $p['xp_restante'],
        'xp_total'      => (int) $u['xp_total'],
        'sequencia'     => sequencia_efetiva($u),
        'maior_sequencia' => (int) $u['maior_sequencia'],
        'meta_diaria'   => minutos_exibicao($segHoje),
        'meta_diaria_seg' => $segHoje,
        'meta_objetivo' => meta_alvo($uid, 'minutos_diarios'),
        'conquistas'    => total_conquistas($uid),
        'curso'         => $u['serie'],
        'membro_desde'  => fmt_mes_ano($u['criado_em']),
    ];
}
