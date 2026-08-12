<?php

ini_set('display_errors', 1);
error_reporting(E_ALL);

// Simula um usuario "logado". Em um projeto real isso viria de sessão/login.
$usuario_logado = [
    'nome'         => 'Maria Silva',
    'email'        => 'maria.silva@studyquest.com',
    'avatar_cor'   => '#5b4ff7',
    'iniciais'     => 'MS',
    'nivel'        => 12,
    'xp_atual'     => 2450,
    'xp_proximo'   => 3000,
    'xp_total'     => 12450,
    'sequencia'    => 8,
    'meta_diaria'  => 40,
    'meta_objetivo'=> 60,
    'conquistas'   => 134,
    'curso'        => 'Ensino Fundamental II - 9º ano',
    'membro_desde' => 'Março de 2024',
];

// Atividades de estudo disponiveis
$atividades = [
    [
        'id' => 1,
        'materia' => 'Matemática',
        'titulo' => 'Frações e Números Racionais',
        'tipo' => 'Exercícios',
        'duracao' => '15 min',
        'xp' => 150,
        'dificuldade' => 'Médio',
        'icone' => '➗',
        'cor' => '#5b4ff7',
        'progresso' => 60,
    ],
    [
        'id' => 2,
        'materia' => 'História',
        'titulo' => 'Brasil Colônia - Quiz',
        'tipo' => 'Quiz',
        'duracao' => '10 min',
        'xp' => 120,
        'dificuldade' => 'Fácil',
        'icone' => '🏛️',
        'cor' => '#f5a623',
        'progresso' => 0,
    ],
    [
        'id' => 3,
        'materia' => 'Português',
        'titulo' => 'Interpretação de Texto',
        'tipo' => 'Leitura',
        'duracao' => '20 min',
        'xp' => 180,
        'dificuldade' => 'Médio',
        'icone' => '📖',
        'cor' => '#16a34a',
        'progresso' => 100,
    ],
    [
        'id' => 4,
        'materia' => 'Ciências',
        'titulo' => 'Sistema Solar',
        'tipo' => 'Vídeo-aula',
        'duracao' => '12 min',
        'xp' => 100,
        'dificuldade' => 'Fácil',
        'icone' => '🪐',
        'cor' => '#0891b2',
        'progresso' => 0,
    ],
    [
        'id' => 5,
        'materia' => 'Inglês',
        'titulo' => 'Simple Present - Prática',
        'tipo' => 'Exercícios',
        'duracao' => '15 min',
        'xp' => 140,
        'dificuldade' => 'Difícil',
        'icone' => '🇬🇧',
        'cor' => '#dc2626',
        'progresso' => 25,
    ],
];

// Metas do usuário
$metas = [
    ['titulo' => 'Estudar 60 minutos por dia', 'atual' => 40, 'total' => 60, 'unidade' => 'min'],
    ['titulo' => 'Concluir 5 atividades esta semana', 'atual' => 3, 'total' => 5, 'unidade' => 'ativ.'],
    ['titulo' => 'Manter sequência de 10 dias', 'atual' => 8, 'total' => 10, 'unidade' => 'dias'],
    ['titulo' => 'Alcançar o Nível 13', 'atual' => 2450, 'total' => 3000, 'unidade' => 'XP'],
];

// Ranking (usado tanto na área pública quanto na área logada)
$ranking = [
    ['pos' => 1, 'nome' => 'João Pedro', 'xp' => 5200, 'nivel' => 15, 'voce' => false],
    ['pos' => 2, 'nome' => 'Maria Silva', 'xp' => 5000, 'nivel' => 14, 'voce' => false],
    ['pos' => 3, 'nome' => 'Você', 'xp' => 4800, 'nivel' => 12, 'voce' => true],
    ['pos' => 4, 'nome' => 'Lucas Souza', 'xp' => 4550, 'nivel' => 12, 'voce' => false],
    ['pos' => 5, 'nome' => 'Ana Beatriz', 'xp' => 4300, 'nivel' => 11, 'voce' => false],
    ['pos' => 6, 'nome' => 'Pedro Henrique', 'xp' => 3980, 'nivel' => 10, 'voce' => false],
    ['pos' => 7, 'nome' => 'Carla Mendes', 'xp' => 3750, 'nivel' => 10, 'voce' => false],
    ['pos' => 8, 'nome' => 'Rafael Lima', 'xp' => 3500, 'nivel' => 9, 'voce' => false],
];

// Conquistas / badges do perfil
$conquistas_lista = [
    ['nome' => 'Primeira Vitória', 'icone' => '🏆', 'desc' => 'Concluiu a primeira atividade'],
    ['nome' => 'Sequência de Fogo', 'icone' => '🔥', 'desc' => '7 dias seguidos estudando'],
    ['nome' => 'Mestre em Matemática', 'icone' => '➗', 'desc' => '50 exercícios de matemática'],
    ['nome' => 'Leitor Voraz', 'icone' => '📚', 'desc' => '20 textos interpretados'],
    ['nome' => 'Madrugador', 'icone' => '🌅', 'desc' => 'Estudou antes das 7h, 10 vezes'],
    ['nome' => 'Top 3', 'icone' => '🥉', 'desc' => 'Ficou entre os 3 primeiros no ranking'],
];

// Usuários para o painel administrativo
$admin_usuarios = [
    ['id' => 1, 'nome' => 'Maria Silva', 'email' => 'maria.silva@studyquest.com', 'nivel' => 12, 'status' => 'Ativo'],
    ['id' => 2, 'nome' => 'João Pedro', 'email' => 'joao.pedro@studyquest.com', 'nivel' => 15, 'status' => 'Ativo'],
    ['id' => 3, 'nome' => 'Lucas Souza', 'email' => 'lucas.souza@studyquest.com', 'nivel' => 12, 'status' => 'Ativo'],
    ['id' => 4, 'nome' => 'Ana Beatriz', 'email' => 'ana.beatriz@studyquest.com', 'nivel' => 11, 'status' => 'Inativo'],
    ['id' => 5, 'nome' => 'Carla Mendes', 'email' => 'carla.mendes@studyquest.com', 'nivel' => 10, 'status' => 'Ativo'],
    ['id' => 6, 'nome' => 'Rafael Lima', 'email' => 'rafael.lima@studyquest.com', 'nivel' => 9, 'status' => 'Pendente'],
];

// Conteúdos para o painel administrativo
$admin_conteudos = [
    ['id' => 1, 'titulo' => 'Frações e Números Racionais', 'materia' => 'Matemática', 'tipo' => 'Exercícios', 'status' => 'Publicado'],
    ['id' => 2, 'titulo' => 'Brasil Colônia - Quiz', 'materia' => 'História', 'tipo' => 'Quiz', 'status' => 'Publicado'],
    ['id' => 3, 'titulo' => 'Interpretação de Texto', 'materia' => 'Português', 'tipo' => 'Leitura', 'status' => 'Publicado'],
    ['id' => 4, 'titulo' => 'Sistema Solar', 'materia' => 'Ciências', 'tipo' => 'Vídeo-aula', 'status' => 'Rascunho'],
    ['id' => 5, 'titulo' => 'Simple Present - Prática', 'materia' => 'Inglês', 'tipo' => 'Exercícios', 'status' => 'Publicado'],
    ['id' => 6, 'titulo' => 'Revolução Industrial', 'materia' => 'História', 'tipo' => 'Vídeo-aula', 'status' => 'Em revisão'],
];

// Estatísticas para relatórios do admin
$admin_estatisticas = [
    'total_usuarios' => 1284,
    'usuarios_ativos_hoje' => 342,
    'atividades_concluidas_mes' => 9870,
    'xp_distribuido_mes' => 512340,
    'materia_mais_estudada' => 'Matemática',
    'taxa_conclusao' => 78,
];


function nav_ativo($pagina) {
    $atual = basename($_SERVER['PHP_SELF']);
    return $atual === $pagina ? 'active' : '';
}
