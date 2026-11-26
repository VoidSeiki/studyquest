<?php
/**
 * Testes de integração ponta a ponta (HTTP real + banco de dados).
 *
 * Pré-requisitos:
 *  - Apache + MySQL do XAMPP ligados e database.sql importado;
 *  - extensão curl habilitada no PHP (vem habilitada no XAMPP).
 *
 * Execução (XAMPP / Windows):
 *   C:\xampp\php\php.exe tests\fluxos_http.php http://localhost/studyquest
 *
 * Com servidor embutido:  php -S localhost:8000   e   php tests/fluxos_http.php http://localhost:8000
 *
 * Para incluir os testes de ADMINISTRADOR, informe as credenciais (criadas com
 * bin/criar_admin.php) por variáveis de ambiente:
 *   set SQ_TEST_ADMIN_EMAIL=admin@escola.com
 *   set SQ_TEST_ADMIN_SENHA=SuaSenhaAqui123
 *
 * O teste cria contas descartáveis "teste.*@exemplo.test" e as remove no final.
 */
if (PHP_SAPI !== 'cli') {
    exit('Execute pela linha de comando.');
}
if (!function_exists('curl_init')) {
    fwrite(STDERR, "A extensão curl do PHP é necessária.\n");
    exit(2);
}
require_once __DIR__ . '/../includes/config.php';

$base = $argv[1] ?? (getenv('SQ_BASE_URL') ?: 'http://localhost/studyquest');

class Cliente
{
    public $jar;
    public $base;
    public $status = 0;
    public $corpo = '';
    public $location = '';

    public function __construct(string $base)
    {
        $this->base = rtrim($base, '/');
        $this->jar = tempnam(sys_get_temp_dir(), 'sqjar');
    }

    public function req(string $metodo, string $caminho, array $dados = [], bool $seguir = false): self
    {
        $ch = curl_init($this->base . '/' . ltrim($caminho, '/'));
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HEADER         => true,
            CURLOPT_COOKIEJAR      => $this->jar,
            CURLOPT_COOKIEFILE     => $this->jar,
            CURLOPT_FOLLOWLOCATION => $seguir,
            CURLOPT_TIMEOUT        => 30,
        ]);
        if ($metodo === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($dados));
        }
        $resp = curl_exec($ch);
        if ($resp === false) {
            fwrite(STDERR, 'Falha de conexão: ' . curl_error($ch) . "\n");
            exit(2);
        }
        $this->status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $tam = (int) curl_getinfo($ch, CURLINFO_HEADER_SIZE);
        $cabecalhos = substr($resp, 0, $tam);
        $this->corpo = (string) substr($resp, $tam);
        $this->location = '';
        if (preg_match('/^Location:\s*(.+)$/mi', $cabecalhos, $m)) {
            $this->location = trim($m[1]);
        }
        curl_close($ch);
        return $this;
    }

    public function get(string $caminho, bool $seguir = false): self
    {
        return $this->req('GET', $caminho, [], $seguir);
    }

    public function post(string $caminho, array $dados): self
    {
        return $this->req('POST', $caminho, $dados, false);
    }

    /** Busca o token CSRF exibido em $pagina. */
    public function csrf(string $pagina): string
    {
        $this->get($pagina, true);
        return preg_match('/name="csrf_token" value="([a-f0-9]+)"/', $this->corpo, $m) ? $m[1] : '';
    }
}

$passou = 0;
$falhou = 0;
function confere(string $nome, bool $condicao, string $detalhe = ''): void
{
    global $passou, $falhou;
    if ($condicao) {
        $passou++;
        echo "  [OK]    $nome\n";
    } else {
        $falhou++;
        echo "  [FALHA] $nome" . ($detalhe !== '' ? "  ($detalhe)" : '') . "\n";
    }
}

$sufixo = bin2hex(random_bytes(4));
$emailA = "teste.aluno.$sufixo@exemplo.test";
$emailB = "teste.outro.$sufixo@exemplo.test";
$senha = 'Teste1234';
$emailsParaLimpar = [$emailA, $emailB, "teste.criado.$sufixo@exemplo.test"];
$atividadesParaLimpar = [];

try {
    echo "Base: $base\n\n== 1. Acesso anônimo e CSRF ==\n";
    $anon = new Cliente($base);
    $anon->get('index.php');
    confere('landing page abre (200)', $anon->status === 200);
    foreach (['dashboard.php', 'atividades.php', 'perfil.php', 'metas.php', 'admin.php', 'admin_usuarios.php'] as $p) {
        $anon->get($p);
        confere("$p redireciona anônimo para o login", $anon->status === 302 && strpos($anon->location, 'login.php') !== false, "status {$anon->status}");
    }
    $anon->get('ranking.php?public=1');
    confere('ranking público abre sem login', $anon->status === 200);
    $anon->post('login.php', ['acao' => 'login', 'email' => 'x@y.com', 'senha' => 'abc']);
    confere('POST sem token CSRF é recusado (419)', $anon->status === 419, "status {$anon->status}");

    echo "\n== 2. Cadastro, login e logout ==\n";
    $a = new Cliente($base);
    $tok = $a->csrf('login.php?tab=cadastro');
    confere('formulário traz token CSRF', $tok !== '');
    $a->post('login.php', ['csrf_token' => $tok, 'acao' => 'cadastro', 'nome' => 'Aluna Teste Fluxo', 'email' => $emailA,
        'senha' => '123', 'senha2' => '123', 'serie' => '9º ano']);
    confere('cadastro com senha fraca é recusado', $a->status === 200 && strpos($a->corpo, 'pelo menos 8') !== false);

    $tok = $a->csrf('login.php?tab=cadastro');
    $a->post('login.php', ['csrf_token' => $tok, 'acao' => 'cadastro', 'nome' => 'Aluna Teste Fluxo', 'email' => $emailA,
        'senha' => $senha, 'senha2' => $senha, 'serie' => '9º ano', 'papel' => 'admin']);
    confere('cadastro válido redireciona para o dashboard', $a->status === 302 && strpos($a->location, 'dashboard.php') !== false, "status {$a->status}");

    $u = db_one('SELECT * FROM usuarios WHERE email = ?', [$emailA]);
    confere('usuário gravado no banco', $u !== null);
    confere('papel é "aluno" mesmo tentando enviar papel=admin', $u && $u['papel'] === 'aluno');
    confere('senha gravada como hash (não em texto puro)', $u && $u['senha_hash'] !== $senha && password_verify($senha, $u['senha_hash']));
    $uid = $u ? (int) $u['id'] : 0;

    $a->get('dashboard.php', true);
    confere('dashboard mostra o nome do usuário', $a->status === 200 && strpos($a->corpo, 'Aluna') !== false);
    $a->get('admin.php');
    confere('usuário comum recebe 403 em admin.php', $a->status === 403, "status {$a->status}");
    $a->get('admin_usuarios.php');
    confere('usuário comum recebe 403 em admin_usuarios.php', $a->status === 403);
    $a->get('admin_conteudo_form.php');
    confere('usuário comum recebe 403 em admin_conteudo_form.php', $a->status === 403);

    $a->get('dashboard.php', true);
    preg_match('/name="csrf_token" value="([a-f0-9]+)"/', $a->corpo, $m);
    $a->post('logout.php', ['csrf_token' => $m[1] ?? '']);
    confere('logout redireciona', $a->status === 302);
    $a->get('dashboard.php');
    confere('após logout, dashboard exige login', $a->status === 302 && strpos($a->location, 'login.php') !== false);

    $tok = $a->csrf('login.php');
    $a->post('login.php', ['csrf_token' => $tok, 'acao' => 'login', 'email' => $emailA, 'senha' => 'SenhaErrada1']);
    confere('senha errada mostra erro e não entra', $a->status === 200 && strpos($a->corpo, 'incorretos') !== false);
    $tok = $a->csrf('login.php');
    $a->post('login.php', ['csrf_token' => $tok, 'acao' => 'login', 'email' => $emailA, 'senha' => $senha]);
    confere('login correto redireciona ao dashboard', $a->status === 302 && strpos($a->location, 'dashboard.php') !== false);

    echo "\n== 3. Atividade, XP, nível e anti-repetição ==\n";
    $a->get('atividades.php', true);
    confere('lista de atividades abre', $a->status === 200 && preg_match('/atividade\.php\?id=(\d+)/', $a->corpo, $m) === 1);
    $atividadeId = isset($m[1]) ? (int) $m[1] : 0;
    $ativ = db_one('SELECT * FROM atividades WHERE id = ?', [$atividadeId]);
    $xpEsperado = $ativ ? (int) $ativ['xp_recompensa'] : 0;

    $tok = $a->csrf("atividade.php?id=$atividadeId");
    $a->post('atividade.php', ['csrf_token' => $tok, 'atividade_id' => $atividadeId]);
    confere('iniciar atividade leva à tela de realização (não à recompensa)', $a->status === 302 && strpos($a->location, 'realizar.php?tentativa=') !== false, $a->location);
    preg_match('/tentativa=(\d+)/', $a->location, $m);
    $tentativaId = (int) ($m[1] ?? 0);
    confere('iniciar NÃO concede XP', (int) db_val('SELECT xp_total FROM usuarios WHERE id = ?', [$uid]) === 0);

    $a->get("realizar.php?tentativa=$tentativaId");
    confere('tela de realização abre', $a->status === 200 && strpos($a->corpo, 'form-atividade') !== false);
    confere('gabarito não aparece na tela de resolução', strpos($a->corpo, 'class="review-') === false);
    preg_match('/name="csrf_token" value="([a-f0-9]+)"/', $a->corpo, $m);
    $tokReal = $m[1] ?? '';

    // Monta as respostas corretas consultando o banco (o teste conhece o gabarito).
    $resp = [];
    foreach (questoes_da_atividade($atividadeId) as $q) {
        if ($q['tipo'] === 'multipla') {
            foreach ($q['alternativas'] as $alt) {
                if ((int) $alt['correta'] === 1) {
                    $resp[(int) $q['id']] = (string) $alt['id'];
                }
            }
        } else {
            $resp[(int) $q['id']] = explode(';', (string) $q['resposta_texto'])[0];
        }
    }

    // Salvar progresso parcial (apenas a primeira resposta)
    $primeira = array_slice($resp, 0, 1, true);
    $a->post("realizar.php?tentativa=$tentativaId", ['csrf_token' => $tokReal, 'acao' => 'salvar', 'resp' => $primeira]);
    confere('salvar progresso funciona', $a->status === 302);
    confere('progresso foi gravado no banco', (int) db_val('SELECT COUNT(*) FROM respostas_usuario WHERE tentativa_id = ?', [$tentativaId]) === 1);

    $tokReal = $a->csrf("realizar.php?tentativa=$tentativaId");
    $a->post("realizar.php?tentativa=$tentativaId", ['csrf_token' => $tokReal, 'acao' => 'finalizar', 'resp' => $resp]);
    confere('finalizar leva à tela de recompensa', $a->status === 302 && strpos($a->location, 'recompensa.php') !== false, $a->location);

    $u = db_one('SELECT * FROM usuarios WHERE id = ?', [$uid]);
    confere("XP concedido corretamente (+$xpEsperado)", (int) $u['xp_total'] === $xpEsperado, 'xp=' . $u['xp_total']);
    confere('nível calculado pelo servidor', (int) $u['nivel'] === nivel_por_xp($xpEsperado));
    confere('sequência = 1 dia', (int) $u['sequencia_atual'] === 1);
    $t = db_one('SELECT * FROM tentativas WHERE id = ?', [$tentativaId]);
    confere('tentativa aprovada com 100%', $t['status'] === 'concluida' && (int) $t['percentual'] === 100);
    confere('conquista "Primeira Vitória" desbloqueada', (int) db_val("SELECT COUNT(*) FROM usuarios_conquistas uc JOIN conquistas c ON c.id = uc.conquista_id WHERE uc.usuario_id = ? AND c.codigo = 'primeira_vitoria'", [$uid]) === 1);

    $a->get("recompensa.php?tentativa=$tentativaId");
    confere('recompensa mostra o XP real', $a->status === 200 && strpos($a->corpo, '+' . $xpEsperado . ' XP') !== false);
    $a->get("recompensa.php?tentativa=$tentativaId");
    $a->get("recompensa.php?tentativa=$tentativaId");
    confere('recarregar a recompensa NÃO repete XP', (int) db_val('SELECT xp_total FROM usuarios WHERE id = ?', [$uid]) === $xpEsperado);

    $a->post("realizar.php?tentativa=$tentativaId", ['csrf_token' => $tokReal, 'acao' => 'finalizar', 'resp' => $resp]);
    confere('reenviar a finalização NÃO repete XP', (int) db_val('SELECT xp_total FROM usuarios WHERE id = ?', [$uid]) === $xpEsperado);
    confere('apenas 1 evento de XP para a atividade', (int) db_val("SELECT COUNT(*) FROM xp_eventos WHERE usuario_id = ? AND atividade_id = ?", [$uid, $atividadeId]) === 1);

    $tok = $a->csrf("atividade.php?id=$atividadeId");
    $a->post('atividade.php', ['csrf_token' => $tok, 'atividade_id' => $atividadeId]);
    preg_match('/tentativa=(\d+)/', $a->location, $m);
    $t2 = (int) ($m[1] ?? 0);
    $tokReal = $a->csrf("realizar.php?tentativa=$t2");
    $a->post("realizar.php?tentativa=$t2", ['csrf_token' => $tokReal, 'acao' => 'finalizar', 'resp' => $resp]);
    confere('refazer a atividade (acertando tudo) NÃO concede XP de novo', (int) db_val('SELECT xp_total FROM usuarios WHERE id = ?', [$uid]) === $xpEsperado);

    echo "\n== 4. Metas, dashboard, ranking, perfil e isolamento entre usuários ==\n";
    $a->get('metas.php');
    confere('metas abrem e refletem atividade concluída', $a->status === 200 && strpos($a->corpo, 'Concluir') !== false);
    $a->get('dashboard.php');
    confere('dashboard mostra XP do usuário', $a->status === 200 && strpos($a->corpo, 'Nível') !== false);
    $a->get('ranking.php');
    confere('ranking mostra o usuário ("Você")', $a->status === 200 && strpos($a->corpo, 'Você') !== false);
    $a->get('historico.php');
    confere('histórico lista a atividade concluída', $a->status === 200 && $ativ && strpos($a->corpo, htmlspecialchars($ativ['titulo'], ENT_QUOTES, 'UTF-8')) !== false);

    $tok = $a->csrf('perfil_editar.php');
    $a->post('perfil_editar.php', ['csrf_token' => $tok, 'acao' => 'perfil', 'nome' => 'Aluna Renomeada', 'serie' => '8º ano', 'cor' => '#16a34a']);
    confere('edição de perfil redireciona', $a->status === 302);
    $u = db_one('SELECT * FROM usuarios WHERE id = ?', [$uid]);
    confere('perfil atualizado no banco', $u['nome'] === 'Aluna Renomeada' && $u['serie'] === '8º ano');

    // Outro usuário não pode ver o resultado do primeiro
    $b = new Cliente($base);
    $tok = $b->csrf('login.php?tab=cadastro');
    $b->post('login.php', ['csrf_token' => $tok, 'acao' => 'cadastro', 'nome' => 'Outro Aluno', 'email' => $emailB,
        'senha' => $senha, 'senha2' => $senha, 'serie' => '7º ano']);
    $b->get("recompensa.php?tentativa=$tentativaId");
    confere('outro usuário NÃO vê o resultado de terceiros (404)', $b->status === 404, "status {$b->status}");
    $b->get("realizar.php?tentativa=$tentativaId");
    confere('outro usuário NÃO acessa tentativa de terceiros (404)', $b->status === 404, "status {$b->status}");

    echo "\n== 5. Persistência: sair e entrar de novo ==\n";
    $c = new Cliente($base);
    $tok = $c->csrf('login.php');
    $c->post('login.php', ['csrf_token' => $tok, 'acao' => 'login', 'email' => $emailA, 'senha' => $senha]);
    $c->get('perfil.php', true);
    confere('dados continuam salvos após novo login', $c->status === 200 && strpos($c->corpo, 'Aluna Renomeada') !== false && strpos($c->corpo, (string) $xpEsperado) !== false);

    // ------------------------------------------------------------------
    $adminEmail = getenv('SQ_TEST_ADMIN_EMAIL');
    $adminSenha = getenv('SQ_TEST_ADMIN_SENHA');
    if (!$adminEmail || !$adminSenha) {
        echo "\n== 6. Administrador: PULADO (defina SQ_TEST_ADMIN_EMAIL e SQ_TEST_ADMIN_SENHA) ==\n";
    } else {
        echo "\n== 6. Administrador ==\n";
        $adm = new Cliente($base);
        $tok = $adm->csrf('login.php');
        $adm->post('login.php', ['csrf_token' => $tok, 'acao' => 'login', 'email' => $adminEmail, 'senha' => $adminSenha]);
        confere('login do administrador', $adm->status === 302);

        foreach (['admin.php', 'admin_usuarios.php', 'admin_conteudos.php', 'admin_relatorios.php', 'admin_usuario_form.php', 'admin_conteudo_form.php'] as $p) {
            $adm->get($p);
            confere("admin acessa $p", $adm->status === 200, "status {$adm->status}");
        }
        $adm->get('admin_relatorios.php');
        $totalAlunos = (int) db_val("SELECT COUNT(*) FROM usuarios WHERE papel = 'aluno'");
        confere('relatório traz dados do banco (total de alunos)', strpos($adm->corpo, (string) $totalAlunos) !== false);

        // Usuários: criar, editar, desativar, ativar, remover
        $emailCriado = "teste.criado.$sufixo@exemplo.test";
        $tok = $adm->csrf('admin_usuario_form.php');
        $adm->post('admin_usuario_form.php', ['csrf_token' => $tok, 'nome' => 'Criado Pelo Admin', 'email' => $emailCriado, 'senha' => $senha,
            'serie' => '9º ano', 'papel' => 'aluno', 'status' => 'ativo']);
        $criado = db_one('SELECT * FROM usuarios WHERE email = ?', [$emailCriado]);
        confere('admin cria usuário', $adm->status === 302 && $criado !== null);
        $cid = $criado ? (int) $criado['id'] : 0;

        $tok = $adm->csrf("admin_usuario_form.php?id=$cid");
        $adm->post("admin_usuario_form.php?id=$cid", ['csrf_token' => $tok, 'nome' => 'Nome Editado', 'email' => $emailCriado, 'senha' => '',
            'serie' => '9º ano', 'papel' => 'aluno', 'status' => 'ativo']);
        confere('admin edita usuário', (string) db_val('SELECT nome FROM usuarios WHERE id = ?', [$cid]) === 'Nome Editado');

        $tok = $adm->csrf('admin_usuarios.php');
        $adm->post('admin_usuarios.php', ['csrf_token' => $tok, 'acao' => 'desativar', 'id' => $cid]);
        confere('admin desativa usuário', (string) db_val('SELECT status FROM usuarios WHERE id = ?', [$cid]) === 'inativo');
        $d = new Cliente($base);
        $tok = $d->csrf('login.php');
        $d->post('login.php', ['csrf_token' => $tok, 'acao' => 'login', 'email' => $emailCriado, 'senha' => $senha]);
        confere('conta desativada não consegue entrar', $d->status === 200 && strpos($d->corpo, 'inativa') !== false);
        $tok = $adm->csrf('admin_usuarios.php');
        $adm->post('admin_usuarios.php', ['csrf_token' => $tok, 'acao' => 'ativar', 'id' => $cid]);
        confere('admin reativa usuário', (string) db_val('SELECT status FROM usuarios WHERE id = ?', [$cid]) === 'ativo');

        $meuAdmin = (int) db_val('SELECT id FROM usuarios WHERE email = ?', [mb_strtolower($adminEmail)]);
        $tok = $adm->csrf('admin_usuarios.php');
        $adm->post('admin_usuarios.php', ['csrf_token' => $tok, 'acao' => 'remover', 'id' => $meuAdmin]);
        confere('admin NÃO consegue remover a própria conta', (int) db_val('SELECT COUNT(*) FROM usuarios WHERE id = ?', [$meuAdmin]) === 1);

        $tok = $adm->csrf('admin_usuarios.php');
        $adm->post('admin_usuarios.php', ['csrf_token' => $tok, 'acao' => 'remover', 'id' => $cid]);
        confere('admin remove usuário', (int) db_val('SELECT COUNT(*) FROM usuarios WHERE id = ?', [$cid]) === 0);

        // Conteúdos: criar rascunho, publicar, aparecer para o aluno, despublicar, remover
        $tituloAtiv = "Atividade de teste $sufixo";
        $tok = $adm->csrf('admin_conteudo_form.php');
        $adm->post('admin_conteudo_form.php', [
            'csrf_token' => $tok, 'titulo' => $tituloAtiv, 'materia_id' => 1, 'tipo' => 'quiz', 'dificuldade' => 'facil',
            'duracao_min' => 5, 'xp_recompensa' => 50, 'nota_minima' => 50, 'descricao' => 'Criada pelo teste',
            'q' => [
                'x1' => ['enunciado' => 'Quanto é 2 + 2?', 'tipo' => 'multipla', 'correta' => 'b', 'alt' => ['a' => '3', 'b' => '4', 'c' => '5'], 'explicacao' => 'Soma simples'],
                'x2' => ['enunciado' => 'Capital do Brasil?', 'tipo' => 'texto', 'resposta_texto' => 'Brasília'],
            ],
        ]);
        $nova = db_one('SELECT * FROM atividades WHERE titulo = ?', [$tituloAtiv]);
        confere('admin cria atividade (rascunho) com questões', $nova && (int) $nova['publicada'] === 0 && (int) db_val('SELECT COUNT(*) FROM questoes WHERE atividade_id = ?', [(int) $nova['id']]) === 2);
        $nid = $nova ? (int) $nova['id'] : 0;
        $atividadesParaLimpar[] = $nid;
        confere('alternativas gravadas com 1 correta', (int) db_val('SELECT SUM(a.correta) FROM alternativas a JOIN questoes q ON q.id = a.questao_id WHERE q.atividade_id = ?', [$nid]) === 1);

        $a->get('atividades.php');
        confere('rascunho NÃO aparece para o aluno', strpos($a->corpo, $tituloAtiv) === false);

        $tok = $adm->csrf('admin_conteudos.php');
        $adm->post('admin_conteudos.php', ['csrf_token' => $tok, 'acao' => 'publicar', 'id' => $nid]);
        confere('admin publica atividade', (int) db_val('SELECT publicada FROM atividades WHERE id = ?', [$nid]) === 1);
        $a->get('atividades.php');
        confere('atividade publicada aparece para o aluno', strpos($a->corpo, $tituloAtiv) !== false);

        $tok = $adm->csrf('admin_conteudos.php');
        $adm->post('admin_conteudos.php', ['csrf_token' => $tok, 'acao' => 'despublicar', 'id' => $nid]);
        confere('admin despublica atividade', (int) db_val('SELECT publicada FROM atividades WHERE id = ?', [$nid]) === 0);

        $adm->post('admin_conteudo_form.php', ['csrf_token' => $adm->csrf('admin_conteudo_form.php'), 'titulo' => 'x', 'materia_id' => 1]);
        confere('validação do servidor recusa conteúdo inválido (título curto)', $adm->status === 200 && strpos($adm->corpo, 'Não foi possível salvar') !== false);

        $tok = $adm->csrf('admin_conteudos.php');
        $adm->post('admin_conteudos.php', ['csrf_token' => $tok, 'acao' => 'remover', 'id' => $nid]);
        confere('admin remove atividade', (int) db_val('SELECT COUNT(*) FROM atividades WHERE id = ?', [$nid]) === 0);
    }
} finally {
    // Limpeza das contas e atividades criadas pelo teste
    foreach ($emailsParaLimpar as $em) {
        db_exec('DELETE FROM usuarios WHERE email = ?', [$em]);
    }
    foreach ($atividadesParaLimpar as $idAtiv) {
        if ($idAtiv > 0) {
            db_exec('DELETE FROM atividades WHERE id = ?', [$idAtiv]);
        }
    }
    db_exec('DELETE FROM login_falhas WHERE email LIKE ?', ['teste.%@exemplo.test']);
}

echo "\nResumo: $passou passaram, $falhou falharam.\n";
exit($falhou > 0 ? 1 : 0);
