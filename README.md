# StudyQuest — aplicação web full-stack (PHP + MySQL)

Plataforma de estudos gamificada: cadastro/login reais, atividades com quizzes e
exercícios corrigidos pelo servidor, XP, níveis, sequência de estudos, metas,
conquistas, ranking e painel administrativo. O front-end (HTML/CSS/JS e o design
do protótipo) foi preservado; o back-end foi implementado em PHP puro.

**Stack:** PHP 8.2+ · MySQL/MariaDB · PDO com *prepared statements* · sessões PHP ·
sem frameworks (sem React, Node ou Laravel).

---

## 0. Execução com Docker (recomendado)

Requisitos: Docker Desktop (ou Docker Engine + plugin Compose v2). Nada de PHP/MySQL instalado.

```bash
docker compose up -d --build
```

- Aplicação: **http://localhost:8080** (mude a porta com `WEB_PORT` no `.env`).
- O contêiner `db` (MariaDB 10.11) importa o `database.sql` **automaticamente na primeira
  subida** (quando o volume ainda está vazio). Aguarde alguns segundos até o banco ficar
  "healthy"; `docker compose ps` mostra o estado.
- Os arquivos do projeto são montados no contêiner: edite o código e recarregue o navegador.
- As credenciais do banco (`studyquest` / `studyquest_dev`) são **só de desenvolvimento
  local**. Para trocá-las, copie `.env.example` para `.env` e edite antes do primeiro `up`
  (se o volume já existir, rode `docker compose down -v` para recriá-lo).

**Criar o primeiro administrador** (o terminal pede nome, e-mail e senha):

```bash
docker compose exec web php bin/criar_admin.php
# ou, sem perguntas:
docker compose exec -e SQ_ADMIN_SENHA='SuaSenha12345' web php bin/criar_admin.php --nome="Admin" --email=admin@escola.com
```

**Rodar os testes:**

```bash
docker compose exec web php tests/unit_tests.php
docker compose exec web php tests/fluxos_http.php http://localhost
# incluindo o fluxo de administrador:
docker compose exec -e SQ_TEST_ADMIN_EMAIL=admin@escola.com -e SQ_TEST_ADMIN_SENHA='SuaSenha12345' web php tests/fluxos_http.php http://localhost
```

(Dentro do contêiner o Apache responde em `http://localhost`, não na 8080.)

**Comandos úteis**

```bash
docker compose logs -f web          # logs do PHP/Apache (erros ficam aqui, nunca na tela)
docker compose down                 # para tudo (mantém os dados do banco)
docker compose down -v              # para e APAGA o banco (reimporta o database.sql na próxima subida)
```

Nos demais trechos deste README, as instruções com XAMPP são uma alternativa ao Docker.

---

## 1. Instalação no XAMPP (Windows) — alternativa

1. **Instale o XAMPP** com PHP 8.2 ou superior e inicie **Apache** e **MySQL** no painel.
2. **Copie a pasta `studyquest`** para `C:\xampp\htdocs\` (ficará `C:\xampp\htdocs\studyquest`).
3. **Importe o banco de dados:**
   - Abra http://localhost/phpmyadmin → aba **Importar** → escolha `database.sql` → **Importar**.
   - O script cria o banco `studyquest`, as tabelas e os dados de demonstração.
   - ⚠️ O script **apaga e recria** as tabelas. Use só em desenvolvimento ou para reiniciar tudo.
4. **Configure a conexão (opcional).** O padrão do XAMPP (`root`, sem senha, `127.0.0.1`,
   banco `studyquest`) já funciona sem configurar nada. Se o seu MySQL tem senha ou outro
   usuário, copie `config/local.example.php` para `config/local.php` e ajuste os valores.
   Também é possível usar as variáveis de ambiente `SQ_DB_HOST`, `SQ_DB_PORT`, `SQ_DB_NAME`,
   `SQ_DB_USER`, `SQ_DB_PASS` e `SQ_DEBUG`. Nenhuma credencial real vem no projeto.
5. **Crie o primeiro administrador** (veja a seção 2).
6. **Acesse:** http://localhost/studyquest/

### Alternativa: servidor embutido do PHP

```bash
php -S localhost:8000      # dentro da pasta do projeto
```

Acesse http://localhost:8000 (o MySQL precisa estar rodando e o `database.sql` importado).

Requisitos de extensões PHP: `pdo_mysql`, `mbstring` (ambas vêm habilitadas no XAMPP);
`curl` apenas para o teste de integração.

---

## 2. Como criar a primeira conta administrativa

O cadastro público **nunca** cria administradores, e não existe nenhuma página web que
faça isso. A conta admin é criada **somente por linha de comando**, com um script que
exige acesso ao servidor:

```bat
cd C:\xampp\htdocs\studyquest
C:\xampp\php\php.exe bin\criar_admin.php
```

O script pergunta nome, e-mail e senha (mínimo de 10 caracteres, com letras e números;
a senha não é exibida nem gravada em arquivo). Também aceita parâmetros:

```bat
C:\xampp\php\php.exe bin\criar_admin.php --nome="Maria Admin" --email=maria@escola.com
C:\xampp\php\php.exe bin\criar_admin.php --email=aluno@exemplo.com --promover
```

Para uso automatizado, a senha pode vir da variável de ambiente `SQ_ADMIN_SENHA`.
Depois, entre normalmente em `login.php`: o menu mostrará **Painel Admin**.

O `database.sql` **não** contém nenhum administrador nem senha de admin.

---

## 3. Contas de demonstração

Todas com a senha **`Demo@1234`** (remova-as antes de qualquer uso real):

| E-mail | Observação |
|---|---|
| `aluno@exemplo.com` | Aluno Teste — 0 XP, sem histórico (ideal para testar o fluxo) |
| `joao.pedro@exemplo.com`, `maria.silva@exemplo.com`, `lucas.souza@exemplo.com` | Com XP, histórico e conquistas |
| `ana.beatriz@exemplo.com` | Conta **inativa** (não consegue entrar) |
| `rafael.lima@exemplo.com` | Conta **pendente** (não consegue entrar) |
| `carla.mendes@exemplo.com` | Aluna com XP médio |

Conteúdo de exemplo: 12 atividades (11 publicadas + 1 rascunho) em Matemática, Português,
História, Ciências e Inglês, com 52 questões de múltipla escolha e resposta curta,
explicações e textos de apoio.

---

## 4. Regras de gamificação (calculadas no servidor)

- **XP:** cada atividade concede seu XP **uma única vez por usuário**, na primeira
  conclusão **aprovada** (nota ≥ nota mínima da atividade). Refazer é treino e não dá XP.
- **Níveis:** o XP total para alcançar o nível N é `50 × N × (N − 1)`
  (N2 = 100, N3 = 300, N4 = 600, N5 = 1.000 …, máximo 100). A barra de progresso mostra
  o XP dentro do nível atual.
- **Sequência:** um dia conta quando o usuário finaliza uma tentativa com pelo menos
  1 resposta. Dia consecutivo = +1; pular um dia reinicia. O recorde fica salvo.
- **Metas** (editáveis em *Metas*): minutos por dia, atividades por semana, XP por semana
  (semana = segunda a domingo) e dias de sequência.
- **Tempo de estudo:** medido pelo servidor (início → finalização), com teto de
  2× a duração estimada da atividade, para ignorar abas esquecidas abertas.
- **Conquistas:** 12 conquistas (primeira vitória, atividades concluídas, sequências,
  XP, nível, nota máxima, mestre de matéria, meta diária). São avaliadas ao finalizar
  cada atividade e mostradas na tela de recompensa e no perfil.
- **Ranking:** alunos **ativos** ordenados por XP (empates dividem a posição). Nomes
  aparecem abreviados ("Maria S.") por privacidade; contas admin ficam fora.

### Por que o XP não duplica

1. XP só é concedido em `finalizar_tentativa()` (POST + token CSRF) — nunca em GET.
2. A finalização roda em **transação**, travando a linha do usuário e da tentativa
   (`SELECT … FOR UPDATE`); se a tentativa já foi finalizada, nada é concedido.
3. O XP só é creditado se ainda não existe evento de conclusão para (usuário, atividade),
   e a chave única `uq_xp_usuario_atividade_motivo` barra duplicidade mesmo em corrida.
4. `recompensa.php` é somente leitura: atualizar a página ou abrir a URL de novo apenas
   exibe o resultado já gravado.

---

## 5. Estrutura do projeto

```
studyquest/
├── database.sql              # estrutura + dados de demonstração
├── Dockerfile  docker-compose.yml  docker/apache-app.conf  .env.example  # ambiente Docker
├── index.php  login.php  logout.php
├── dashboard.php  atividades.php  atividade.php  realizar.php  recompensa.php
├── historico.php  metas.php  ranking.php  perfil.php  perfil_editar.php
├── admin.php  admin_usuarios.php  admin_usuario_form.php
├── admin_conteudos.php  admin_conteudo_form.php  admin_relatorios.php
├── includes/
│   ├── config.php            # bootstrap (antes: arrays mockados) — erros, headers, sessão
│   ├── db.php                # PDO + helpers (db_all, db_one, db_transacao…)
│   ├── helpers.php           # escape (XSS), CSRF, flash, validações, formatação
│   ├── auth.php              # sessão segura, login com limite de tentativas, permissões
│   ├── usuarios.php          # cadastro, perfil e operações admin de usuários
│   ├── gamificacao.php       # XP, níveis, sequência, metas, conquistas, ranking
│   ├── atividades.php        # tentativas, correção, finalização transacional
│   ├── conteudos.php         # CRUD admin de atividades/questões/alternativas
│   ├── relatorios.php        # estatísticas reais
│   └── header/footer/sidebar/app_top/app_bottom.php   # layout (design original)
├── assets/css/style.css  assets/js/script.js
├── config/local.example.php  # modelo de configuração (sem credenciais)
├── bin/criar_admin.php       # cria o primeiro administrador (somente CLI)
└── tests/unit_tests.php  tests/fluxos_http.php
```

Mapeamento do protótipo: os antigos arrays de `includes/config.php`
(`$usuario_logado`, `$atividades`, `$metas`, `$ranking`, `$conquistas_lista`,
`$admin_estatisticas`…) continuam existindo **com os mesmos nomes e chaves**, mas agora
são preenchidos por consultas ao banco nas próprias páginas.

### Modelo de dados

`usuarios` · `materias` · `atividades` · `questoes` · `alternativas` · `tentativas`
(progresso e histórico) · `respostas_usuario` · `xp_eventos` (livro-razão de XP) ·
`metas` · `conquistas` · `usuarios_conquistas` · `login_falhas`.
Todas as tabelas são InnoDB/utf8mb4, com chaves primárias, estrangeiras (cascata onde
faz sentido) e índices para as consultas de ranking, histórico e relatórios.

---

## 6. Segurança implementada

| Item | Como |
|---|---|
| SQL Injection | PDO com *prepared statements* nativos (`ATTR_EMULATE_PREPARES = false`); nada é concatenado a partir de entrada do usuário |
| XSS | Toda saída passa por `e()` (`htmlspecialchars`); `Content-Security-Policy` sem scripts inline |
| CSRF | Token por sessão em **todos** os formulários POST (`csrf_exigir()`); logout também é POST |
| Senhas | `password_hash()` / `password_verify()`, com *rehash* automático |
| Sessão | `HttpOnly`, `SameSite=Lax`, `Secure` em HTTPS, modo estrito, `session_regenerate_id(true)` no login e na troca de senha, expiração por inatividade |
| Autorização | `exigir_login()` e `exigir_admin()` em cada página; o usuário é recarregado do banco a cada requisição (conta desativada perde o acesso na hora); alunos só enxergam suas próprias tentativas |
| Papel admin | Nunca vem de formulário público; só `bin/criar_admin.php` (CLI) ou outro admin |
| Força bruta | 5 falhas por e-mail / 20 por IP em 15 min bloqueiam novas tentativas; resposta genérica e tempo igualado quando o e-mail não existe |
| Erros | Páginas genéricas; detalhes só no log do PHP (nunca credenciais). `debug` fica desligado por padrão |
| Transações | Finalização de atividade (XP), criação de usuário, salvamento de conteúdo e salvamento de respostas |
| Outros | `.htaccess` bloqueia `includes/`, `config/`, `bin/`, `tests/` e arquivos `.sql`; proteções para o admin não remover/desativar a própria conta |

---

## 7. Testes

### Unitários (sem banco nem servidor)

```bat
C:\xampp\php\php.exe tests\unit_tests.php
```

Cobrem níveis/XP, sequência, correção de respostas, validações, escape de HTML, hash de
senha e normalização do formulário de conteúdo.

### Integração ponta a ponta (HTTP real + banco)

Com Apache/MySQL ligados e o `database.sql` importado:

```bat
C:\xampp\php\php.exe tests\fluxos_http.php http://localhost/studyquest
```

Para incluir o fluxo de administrador, crie a conta com `bin\criar_admin.php` e informe:

```bat
set SQ_TEST_ADMIN_EMAIL=admin@escola.com
set SQ_TEST_ADMIN_SENHA=SuaSenhaAqui123
C:\xampp\php\php.exe tests\fluxos_http.php http://localhost/studyquest
```

O teste cadastra contas descartáveis (`teste.*@exemplo.test`), faz login/logout, realiza
uma atividade, confere XP/nível/sequência/conquista, tenta repetir o XP (recarregando a
recompensa, reenviando a finalização e refazendo a atividade), verifica o isolamento
entre usuários e o bloqueio de áreas admin, e (com credenciais de admin) testa CRUD de
usuários e conteúdos, publicação e relatórios. Ao final, remove o que criou.

### Roteiro manual (critérios de aceitação)

1. Cadastre uma conta em *Cadastrar* e confirme que entra no Dashboard.
2. Clique em **Sair**, entre de novo: nome, XP e histórico continuam lá.
3. *Atividades → Iniciar* → responda → **Finalizar**: a recompensa mostra nota, XP real e revisão.
4. Recarregue a recompensa, volte e refaça a atividade: o XP não aumenta de novo.
5. Veja nível/barra de XP no Dashboard, progresso em *Metas* e sua posição em *Ranking*.
6. Entre como admin: gerencie usuários (criar/editar/desativar/remover) e conteúdos
   (criar atividade com questões, publicar, despublicar, remover) e confira *Relatórios*.
7. Com um aluno, tente abrir `admin.php`: aparece "Acesso restrito" (403).

---

## 8. Limitações conhecidas

- Não há recuperação de senha por e-mail (o admin pode redefinir a senha de qualquer conta).
- O limite de tentativas de login por IP depende de `REMOTE_ADDR` (atrás de proxy, ajuste).
- Listagens do admin mostram até 200 registros (use a busca/filtros).
- Para produção: use HTTPS, defina `debug` como `false`, mude as credenciais do MySQL
  (não use `root` sem senha) e remova as contas de demonstração.
