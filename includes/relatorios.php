<?php
/**
 * Estatísticas do painel administrativo (todas calculadas a partir do banco).
 */

function estatisticas_admin(): array
{
    $hoje = date('Y-m-d');
    $d7 = date('Y-m-d', strtotime('-6 days'));
    $d30 = date('Y-m-d', strtotime('-29 days'));
    $mes = date('Y-m-01');

    $e = [];
    $e['total_usuarios'] = (int) db_val("SELECT COUNT(*) FROM usuarios WHERE papel = 'aluno'");
    $e['usuarios_ativos'] = (int) db_val("SELECT COUNT(*) FROM usuarios WHERE papel = 'aluno' AND status = 'ativo'");
    $e['total_admins'] = (int) db_val("SELECT COUNT(*) FROM usuarios WHERE papel = 'admin'");
    $e['novos_30d'] = (int) db_val('SELECT COUNT(*) FROM usuarios WHERE criado_em >= ?', [$d30 . ' 00:00:00']);

    $e['ativos_hoje'] = (int) db_val("SELECT COUNT(DISTINCT usuario_id) FROM tentativas WHERE status <> 'em_andamento' AND data_estudo = ?", [$hoje]);
    $e['ativos_7d'] = (int) db_val("SELECT COUNT(DISTINCT usuario_id) FROM tentativas WHERE status <> 'em_andamento' AND data_estudo >= ?", [$d7]);
    $e['ativos_30d'] = (int) db_val("SELECT COUNT(DISTINCT usuario_id) FROM tentativas WHERE status <> 'em_andamento' AND data_estudo >= ?", [$d30]);

    $e['atividades_publicadas'] = (int) db_val('SELECT COUNT(*) FROM atividades WHERE publicada = 1');
    $e['atividades_total'] = (int) db_val('SELECT COUNT(*) FROM atividades');
    $e['tentativas_total'] = (int) db_val("SELECT COUNT(*) FROM tentativas WHERE status <> 'em_andamento'");
    $e['aprovacoes'] = (int) db_val("SELECT COUNT(*) FROM tentativas WHERE status = 'concluida'");
    $e['concluidas_mes'] = (int) db_val("SELECT COUNT(*) FROM tentativas WHERE status = 'concluida' AND data_estudo >= ?", [$mes]);

    $e['xp_total'] = (int) db_val('SELECT COALESCE(SUM(pontos), 0) FROM xp_eventos');
    $e['xp_mes'] = (int) db_val('SELECT COALESCE(SUM(pontos), 0) FROM xp_eventos WHERE criado_em >= ?', [$mes . ' 00:00:00']);

    $e['taxa_conclusao'] = $e['tentativas_total'] > 0 ? (int) round($e['aprovacoes'] * 100 / $e['tentativas_total']) : 0;
    $e['media_nota'] = (int) round((float) db_val("SELECT COALESCE(AVG(percentual), 0) FROM tentativas WHERE status <> 'em_andamento'"));

    $e['por_materia'] = db_all(
        "SELECT m.id, m.nome, m.icone, m.cor,
                (SELECT COUNT(*) FROM atividades a WHERE a.materia_id = m.id AND a.publicada = 1) AS atividades,
                COUNT(t.id) AS tentativas,
                COALESCE(ROUND(AVG(t.percentual)), 0) AS media,
                COALESCE(SUM(CASE WHEN t.status = 'concluida' THEN 1 ELSE 0 END), 0) AS aprovadas,
                COALESCE(SUM(t.xp_concedido), 0) AS xp
         FROM materias m
         LEFT JOIN atividades a2 ON a2.materia_id = m.id
         LEFT JOIN tentativas t ON t.atividade_id = a2.id AND t.status <> 'em_andamento'
         GROUP BY m.id, m.nome, m.icone, m.cor
         ORDER BY tentativas DESC, m.nome"
    );

    $e['materia_mais_estudada'] = '—';
    if ($e['por_materia'] && (int) $e['por_materia'][0]['tentativas'] > 0) {
        $e['materia_mais_estudada'] = $e['por_materia'][0]['nome'];
    }

    $e['top_atividades'] = db_all(
        "SELECT a.id, a.titulo, m.nome AS materia, COUNT(t.id) AS tentativas, COALESCE(ROUND(AVG(t.percentual)), 0) AS media
         FROM atividades a
         JOIN materias m ON m.id = a.materia_id
         LEFT JOIN tentativas t ON t.atividade_id = a.id AND t.status <> 'em_andamento'
         GROUP BY a.id, a.titulo, m.nome
         ORDER BY tentativas DESC, a.id
         LIMIT 5"
    );

    return $e;
}

/** Números simples usados na landing page e na tela de login (com tolerância a banco ausente). */
function estatisticas_publicas(): array
{
    $vazio = ['alunos' => 0, 'atividades' => 0, 'concluidas' => 0, 'lider' => null];
    try {
        $lider = db_one("SELECT nome, xp_total FROM usuarios WHERE papel = 'aluno' AND status = 'ativo' ORDER BY xp_total DESC, id ASC LIMIT 1");
        return [
            'alunos'     => (int) db_val("SELECT COUNT(*) FROM usuarios WHERE papel = 'aluno' AND status = 'ativo'"),
            'atividades' => (int) db_val('SELECT COUNT(*) FROM atividades WHERE publicada = 1'),
            'concluidas' => (int) db_val("SELECT COUNT(*) FROM tentativas WHERE status = 'concluida'"),
            'lider'      => $lider ? ['nome' => nome_publico($lider['nome']), 'xp' => (int) $lider['xp_total']] : null,
        ];
    } catch (Throwable $e) {
        return $vazio;
    }
}
