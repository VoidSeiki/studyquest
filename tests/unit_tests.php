<?php
/**
 * Testes unitários das regras puras (sem banco de dados, sem servidor web).
 *
 * Execução (XAMPP / Windows):
 *   C:\xampp\php\php.exe tests\unit_tests.php
 */
if (PHP_SAPI !== 'cli') {
    exit('Execute pela linha de comando.');
}
require_once __DIR__ . '/../includes/config.php';

$passou = 0;
$falhou = 0;

function confere(string $nome, $esperado, $obtido): void
{
    global $passou, $falhou;
    if ($esperado === $obtido) {
        $passou++;
        echo "  [OK]   $nome\n";
    } else {
        $falhou++;
        echo "  [FALHA] $nome\n         esperado: " . var_export($esperado, true) . "\n         obtido:   " . var_export($obtido, true) . "\n";
    }
}

echo "== Níveis e XP ==\n";
confere('limite nível 1 = 0', 0, xp_limite_nivel(1));
confere('limite nível 2 = 100', 100, xp_limite_nivel(2));
confere('limite nível 3 = 300', 300, xp_limite_nivel(3));
confere('limite nível 5 = 1000', 1000, xp_limite_nivel(5));
confere('0 XP = nível 1', 1, nivel_por_xp(0));
confere('99 XP = nível 1', 1, nivel_por_xp(99));
confere('100 XP = nível 2', 2, nivel_por_xp(100));
confere('299 XP = nível 2', 2, nivel_por_xp(299));
confere('300 XP = nível 3', 3, nivel_por_xp(300));
confere('4499 XP = nível 9', 9, nivel_por_xp(4499));
confere('4500 XP = nível 10', 10, nivel_por_xp(4500));
$p = progresso_nivel(350);
confere('progresso 350 XP: nível', 3, $p['nivel']);
confere('progresso 350 XP: xp no nível', 50, $p['xp_atual']);
confere('progresso 350 XP: xp do nível', 300, $p['xp_proximo']);
confere('progresso 350 XP: pct', 16, $p['pct']);
confere('progresso 350 XP: restante', 250, $p['xp_restante']);

echo "== Sequência de estudos ==\n";
confere('estudou ontem -> +1', 4, sequencia_apos_estudo('2026-11-22', 3, '2026-11-23'));
confere('já estudou hoje -> mantém', 3, sequencia_apos_estudo('2026-11-23', 3, '2026-11-23'));
confere('pulou um dia -> reinicia', 1, sequencia_apos_estudo('2026-11-20', 9, '2026-11-23'));
confere('primeiro estudo -> 1', 1, sequencia_apos_estudo(null, 0, '2026-11-23'));
confere('sequência quebrada exibe 0', 0, sequencia_efetiva(['ultimo_estudo' => date('Y-m-d', strtotime('-3 days')), 'sequencia_atual' => 5]));
confere('sequência de ontem continua', 5, sequencia_efetiva(['ultimo_estudo' => date('Y-m-d', strtotime('-1 day')), 'sequencia_atual' => 5]));
confere('sem estudo = 0', 0, sequencia_efetiva(['ultimo_estudo' => null, 'sequencia_atual' => 0]));
confere('semana começa na segunda (segunda)', '2026-11-23', inicio_semana('2026-11-23'));
confere('semana começa na segunda (domingo)', '2026-11-23', inicio_semana('2026-11-29'));

echo "== Correção de respostas ==\n";
confere('fração com espaços', true, respostas_equivalentes('3/4', ' 3 / 4 '));
confere('decimal vírgula/ponto', true, respostas_equivalentes('1,5', '1.5'));
confere('acento e maiúscula', true, respostas_equivalentes('JÚPITER', 'jupiter'));
confere('ponto final ignorado', true, respostas_equivalentes('Lia.', 'lia'));
confere('respostas diferentes', false, respostas_equivalentes('7', '8'));
confere('vazio nunca confere', false, respostas_equivalentes('', ''));

$qMultipla = ['tipo' => 'multipla', 'resposta_texto' => null, 'alternativas' => [
    ['id' => 10, 'correta' => 0], ['id' => 11, 'correta' => 1], ['id' => 12, 'correta' => 0],
]];
confere('múltipla: alternativa correta', true, corrigir_resposta($qMultipla, ['alternativa_id' => 11, 'resposta_texto' => null]));
confere('múltipla: alternativa errada', false, corrigir_resposta($qMultipla, ['alternativa_id' => 10, 'resposta_texto' => null]));
confere('múltipla: alternativa de outra questão', false, corrigir_resposta($qMultipla, ['alternativa_id' => 999, 'resposta_texto' => null]));
confere('múltipla: sem resposta', false, corrigir_resposta($qMultipla, null));
$qTexto = ['tipo' => 'texto', 'resposta_texto' => 'cana-de-açúcar;açúcar', 'alternativas' => []];
confere('texto: primeira variação', true, corrigir_resposta($qTexto, ['alternativa_id' => null, 'resposta_texto' => 'Cana-de-Acucar']));
confere('texto: segunda variação', true, corrigir_resposta($qTexto, ['alternativa_id' => null, 'resposta_texto' => 'açúcar']));
confere('texto: errada', false, corrigir_resposta($qTexto, ['alternativa_id' => null, 'resposta_texto' => 'café']));

echo "== Validações ==\n";
confere('senha curta', true, validar_senha_valor('abc1') !== null);
confere('senha sem número', true, validar_senha_valor('abcdefgh') !== null);
confere('senha sem letra', true, validar_senha_valor('12345678') !== null);
confere('senha válida', null, validar_senha_valor('abcdefg1'));
confere('senha > 72 bytes', true, validar_senha_valor(str_repeat('a1', 40)) !== null);
confere('e-mail inválido', true, validar_email_valor('nao-e-email') !== null);
confere('e-mail válido', null, validar_email_valor('a@b.com'));
confere('série inválida', true, validar_serie('10º ano') !== null);
confere('série válida', null, validar_serie('9º ano'));
confere('nome curto', true, validar_nome('A') !== null);

echo "== Segurança / formatação ==\n";
confere('e() escapa HTML', '&lt;script&gt;alert(&#039;x&#039;)&lt;/script&gt;', e("<script>alert('x')</script>"));
$hash = password_hash('Senha123', PASSWORD_DEFAULT);
confere('hash diferente da senha', true, $hash !== 'Senha123');
confere('password_verify correta', true, password_verify('Senha123', $hash));
confere('password_verify errada', false, password_verify('senha123', $hash));
confere('nome público', 'Maria S.', nome_publico('Maria Silva Santos'));
confere('iniciais', 'MS', iniciais('Maria Silva'));
confere('duração 45 s', '45 s', fmt_duracao(45));
confere('duração 2 min', '2 min', fmt_duracao(125));
confere('duração 1 h 05 min', '1 h 05 min', fmt_duracao(3900));
confere('número formatado', '12.450', fmt_num(12450));

echo "== Formulário de conteúdo (normalização) ==\n";
$post = [
    'titulo' => ' Teste ', 'materia_id' => '1', 'tipo' => 'quiz', 'dificuldade' => 'facil',
    'duracao_min' => '10', 'xp_recompensa' => '100', 'nota_minima' => '60', 'publicada' => '1',
    'q' => [
        'a1' => ['enunciado' => 'Quanto é 2+2?', 'tipo' => 'multipla', 'correta' => 'b', 'alt' => ['a' => '3', 'b' => '4', 'c' => '5']],
        'a2' => ['enunciado' => 'Capital do Brasil?', 'tipo' => 'texto', 'resposta_texto' => 'Brasília'],
    ],
];
$d = conteudo_normalizar_post($post);
confere('título aparado', 'Teste', $d['titulo']);
confere('2 questões', 2, count($d['questoes']));
confere('3 alternativas', 3, count($d['questoes'][0]['alternativas']));
confere('alternativa correta marcada', [0, 1, 0], array_map(function ($a) { return $a['correta']; }, $d['questoes'][0]['alternativas']));
confere('questão de texto', 'Brasília', $d['questoes'][1]['resposta_texto']);
confere('publicada', 1, $d['publicada']);
$post['q']['a1']['correta'] = 'zzz';
$d2 = conteudo_normalizar_post($post);
confere('correta inexistente não marca nenhuma', [0, 0, 0], array_map(function ($a) { return $a['correta']; }, $d2['questoes'][0]['alternativas']));

echo "\nResumo: $passou passaram, $falhou falharam.\n";
exit($falhou > 0 ? 1 : 0);
