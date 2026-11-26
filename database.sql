-- =====================================================================
-- StudyQuest - banco de dados (MySQL 5.7+ / MariaDB 10.3+)
--
-- ATENCAO: este script APAGA e recria as tabelas do banco "studyquest".
-- Importe-o apenas em ambiente de desenvolvimento/demonstracao, ou
-- quando quiser reiniciar tudo do zero.
--
-- Importacao (XAMPP):
--   phpMyAdmin > Importar > escolher database.sql (codificacao utf-8)
--   ou:  C:\xampp\mysql\bin\mysql.exe -u root --default-character-set=utf8mb4 < database.sql
--
-- Este arquivo NAO cria nenhuma conta administrativa. Use o script
-- bin/criar_admin.php (veja o README) para criar a primeira conta admin.
--
-- Contas de DEMONSTRACAO (todas com a senha  Demo@1234 ):
--   aluno@exemplo.com  (Aluno Teste, sem XP - ideal para testar o fluxo)
--   joao.pedro@exemplo.com, maria.silva@exemplo.com, lucas.souza@exemplo.com,
--   ana.beatriz@exemplo.com, carla.mendes@exemplo.com, rafael.lima@exemplo.com
-- Remova essas contas antes de qualquer uso real.
-- =====================================================================

CREATE DATABASE IF NOT EXISTS studyquest
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE studyquest;
SET NAMES utf8mb4;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS login_falhas;
DROP TABLE IF EXISTS usuarios_conquistas;
DROP TABLE IF EXISTS conquistas;
DROP TABLE IF EXISTS metas;
DROP TABLE IF EXISTS xp_eventos;
DROP TABLE IF EXISTS respostas_usuario;
DROP TABLE IF EXISTS tentativas;
DROP TABLE IF EXISTS alternativas;
DROP TABLE IF EXISTS questoes;
DROP TABLE IF EXISTS atividades;
DROP TABLE IF EXISTS materias;
DROP TABLE IF EXISTS usuarios;
SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------
-- Usuarios
-- ---------------------------------------------------------------------
CREATE TABLE usuarios (
  id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nome             VARCHAR(100) NOT NULL,
  email            VARCHAR(160) NOT NULL,
  senha_hash       VARCHAR(255) NOT NULL,
  serie            VARCHAR(60)  NOT NULL DEFAULT '9º ano',
  papel            ENUM('aluno','admin') NOT NULL DEFAULT 'aluno',
  status           ENUM('ativo','inativo','pendente') NOT NULL DEFAULT 'ativo',
  avatar_cor       CHAR(7) NOT NULL DEFAULT '#5b4ff7',
  xp_total         INT UNSIGNED NOT NULL DEFAULT 0,
  nivel            INT UNSIGNED NOT NULL DEFAULT 1,
  sequencia_atual  INT UNSIGNED NOT NULL DEFAULT 0,
  maior_sequencia  INT UNSIGNED NOT NULL DEFAULT 0,
  ultimo_estudo    DATE NULL,
  ultimo_login     DATETIME NULL,
  criado_em        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  atualizado_em    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_usuarios_email (email),
  KEY idx_usuarios_ranking (papel, status, xp_total),
  KEY idx_usuarios_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Materias e atividades
-- ---------------------------------------------------------------------
CREATE TABLE materias (
  id     INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nome   VARCHAR(60) NOT NULL,
  icone  VARCHAR(16) NOT NULL DEFAULT '📘',
  cor    CHAR(7) NOT NULL DEFAULT '#5b4ff7',
  PRIMARY KEY (id),
  UNIQUE KEY uq_materias_nome (nome)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE atividades (
  id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  materia_id      INT UNSIGNED NOT NULL,
  titulo          VARCHAR(150) NOT NULL,
  descricao       VARCHAR(500) NOT NULL DEFAULT '',
  conteudo_texto  TEXT NULL,
  tipo            ENUM('quiz','exercicios','leitura') NOT NULL DEFAULT 'quiz',
  dificuldade     ENUM('facil','medio','dificil') NOT NULL DEFAULT 'medio',
  duracao_min     SMALLINT UNSIGNED NOT NULL DEFAULT 10,
  xp_recompensa   SMALLINT UNSIGNED NOT NULL DEFAULT 100,
  nota_minima     TINYINT UNSIGNED NOT NULL DEFAULT 60,
  publicada       TINYINT(1) NOT NULL DEFAULT 0,
  criado_por      INT UNSIGNED NULL,
  criado_em       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  atualizado_em   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_atividades_materia (materia_id),
  KEY idx_atividades_publicada (publicada),
  CONSTRAINT fk_atividades_materia FOREIGN KEY (materia_id) REFERENCES materias (id) ON DELETE RESTRICT,
  CONSTRAINT fk_atividades_criador FOREIGN KEY (criado_por) REFERENCES usuarios (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- tipo 'multipla': escolha de alternativas | tipo 'texto': resposta curta
-- (resposta_texto guarda as respostas aceitas separadas por ';')
CREATE TABLE questoes (
  id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  atividade_id    INT UNSIGNED NOT NULL,
  enunciado       VARCHAR(1000) NOT NULL,
  tipo            ENUM('multipla','texto') NOT NULL DEFAULT 'multipla',
  resposta_texto  VARCHAR(255) NULL,
  explicacao      VARCHAR(500) NULL,
  ordem           SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  PRIMARY KEY (id),
  KEY idx_questoes_atividade (atividade_id, ordem),
  CONSTRAINT fk_questoes_atividade FOREIGN KEY (atividade_id) REFERENCES atividades (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE alternativas (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  questao_id  INT UNSIGNED NOT NULL,
  texto       VARCHAR(255) NOT NULL,
  correta     TINYINT(1) NOT NULL DEFAULT 0,
  ordem       SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  PRIMARY KEY (id),
  KEY idx_alternativas_questao (questao_id, ordem),
  CONSTRAINT fk_alternativas_questao FOREIGN KEY (questao_id) REFERENCES questoes (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Progresso, historico e respostas
-- ---------------------------------------------------------------------
CREATE TABLE tentativas (
  id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  usuario_id       INT UNSIGNED NOT NULL,
  atividade_id     INT UNSIGNED NOT NULL,
  status           ENUM('em_andamento','concluida','reprovada') NOT NULL DEFAULT 'em_andamento',
  iniciada_em      DATETIME NOT NULL,
  finalizada_em    DATETIME NULL,
  data_estudo      DATE NULL,
  acertos          SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  total_questoes   SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  percentual       TINYINT UNSIGNED NOT NULL DEFAULT 0,
  tempo_segundos   INT UNSIGNED NOT NULL DEFAULT 0,
  xp_concedido     INT UNSIGNED NOT NULL DEFAULT 0,
  nivel_antes      INT UNSIGNED NULL,
  nivel_depois     INT UNSIGNED NULL,
  PRIMARY KEY (id),
  KEY idx_tentativas_usuario_ativ (usuario_id, atividade_id, status),
  KEY idx_tentativas_usuario_data (usuario_id, data_estudo),
  KEY idx_tentativas_status_data (status, data_estudo),
  KEY idx_tentativas_atividade (atividade_id),
  CONSTRAINT fk_tentativas_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios (id) ON DELETE CASCADE,
  CONSTRAINT fk_tentativas_atividade FOREIGN KEY (atividade_id) REFERENCES atividades (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE respostas_usuario (
  id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  tentativa_id    INT UNSIGNED NOT NULL,
  questao_id      INT UNSIGNED NOT NULL,
  alternativa_id  INT UNSIGNED NULL,
  resposta_texto  VARCHAR(255) NULL,
  correta         TINYINT(1) NULL,
  atualizado_em   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_resposta_tentativa_questao (tentativa_id, questao_id),
  KEY idx_respostas_questao (questao_id),
  KEY idx_respostas_alternativa (alternativa_id),
  CONSTRAINT fk_respostas_tentativa FOREIGN KEY (tentativa_id) REFERENCES tentativas (id) ON DELETE CASCADE,
  CONSTRAINT fk_respostas_questao FOREIGN KEY (questao_id) REFERENCES questoes (id) ON DELETE CASCADE,
  CONSTRAINT fk_respostas_alternativa FOREIGN KEY (alternativa_id) REFERENCES alternativas (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Livro-razao de XP. A chave unica (usuario, atividade, motivo) e a ultima
-- barreira contra XP duplicado pela mesma atividade.
CREATE TABLE xp_eventos (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  usuario_id    INT UNSIGNED NOT NULL,
  atividade_id  INT UNSIGNED NULL,
  tentativa_id  INT UNSIGNED NULL,
  pontos        INT NOT NULL,
  motivo        VARCHAR(30) NOT NULL DEFAULT 'conclusao',
  criado_em     DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_xp_usuario_atividade_motivo (usuario_id, atividade_id, motivo),
  KEY idx_xp_usuario_data (usuario_id, criado_em),
  KEY idx_xp_data (criado_em),
  CONSTRAINT fk_xp_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios (id) ON DELETE CASCADE,
  CONSTRAINT fk_xp_atividade FOREIGN KEY (atividade_id) REFERENCES atividades (id) ON DELETE SET NULL,
  CONSTRAINT fk_xp_tentativa FOREIGN KEY (tentativa_id) REFERENCES tentativas (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Metas e conquistas
-- ---------------------------------------------------------------------
CREATE TABLE metas (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  usuario_id  INT UNSIGNED NOT NULL,
  tipo        ENUM('minutos_diarios','atividades_semanais','xp_semanal','sequencia_dias') NOT NULL,
  alvo        INT UNSIGNED NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_metas_usuario_tipo (usuario_id, tipo),
  CONSTRAINT fk_metas_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE conquistas (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  codigo      VARCHAR(40) NOT NULL,
  nome        VARCHAR(80) NOT NULL,
  descricao   VARCHAR(200) NOT NULL,
  icone       VARCHAR(16) NOT NULL DEFAULT '🏆',
  regra       ENUM('atividades_concluidas','sequencia','xp_total','nivel','nota_perfeita','materia_atividades','meta_diaria') NOT NULL,
  valor       INT UNSIGNED NOT NULL DEFAULT 1,
  materia_id  INT UNSIGNED NULL,
  ativa       TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (id),
  UNIQUE KEY uq_conquistas_codigo (codigo),
  KEY idx_conquistas_materia (materia_id),
  CONSTRAINT fk_conquistas_materia FOREIGN KEY (materia_id) REFERENCES materias (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE usuarios_conquistas (
  usuario_id       INT UNSIGNED NOT NULL,
  conquista_id     INT UNSIGNED NOT NULL,
  tentativa_id     INT UNSIGNED NULL,
  desbloqueada_em  DATETIME NOT NULL,
  PRIMARY KEY (usuario_id, conquista_id),
  KEY idx_uc_tentativa (tentativa_id),
  CONSTRAINT fk_uc_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios (id) ON DELETE CASCADE,
  CONSTRAINT fk_uc_conquista FOREIGN KEY (conquista_id) REFERENCES conquistas (id) ON DELETE CASCADE,
  CONSTRAINT fk_uc_tentativa FOREIGN KEY (tentativa_id) REFERENCES tentativas (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Controle de tentativas de login (limitacao de forca bruta)
-- ---------------------------------------------------------------------
CREATE TABLE login_falhas (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  email      VARCHAR(160) NOT NULL,
  ip         VARCHAR(45) NOT NULL,
  criado_em  DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_login_email (email, criado_em),
  KEY idx_login_ip (ip, criado_em)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- DADOS INICIAIS
-- =====================================================================

INSERT INTO materias (id, nome, icone, cor) VALUES
  (1, 'Matemática', '➗', '#5b4ff7'),
  (2, 'Português',  '📖', '#16a34a'),
  (3, 'História',   '🏛️', '#f5a623'),
  (4, 'Ciências',   '🪐', '#0891b2'),
  (5, 'Inglês',     '🇬🇧', '#dc2626');

-- Alunos de demonstracao (senha: Demo@1234). Nenhum administrador aqui.
INSERT INTO usuarios (id, nome, email, senha_hash, serie, papel, status, avatar_cor, xp_total, nivel, sequencia_atual, maior_sequencia, ultimo_estudo, criado_em) VALUES
  (1, 'João Pedro',    'joao.pedro@exemplo.com',   '$2y$10$AWHEo..wzNfoGWOP5BkKu.qG4w3fjCzNSDBRBRh8tqY0zWl1hQzOG', '9º ano', 'aluno', 'ativo',    '#0891b2', 5200, 10, 3, 6, DATE_SUB(CURDATE(), INTERVAL 3 DAY), DATE_SUB(NOW(), INTERVAL 90 DAY)),
  (2, 'Maria Silva',   'maria.silva@exemplo.com',  '$2y$10$AWHEo..wzNfoGWOP5BkKu.qG4w3fjCzNSDBRBRh8tqY0zWl1hQzOG', '9º ano', 'aluno', 'ativo',    '#5b4ff7', 4800, 10, 2, 4, DATE_SUB(CURDATE(), INTERVAL 1 DAY), DATE_SUB(NOW(), INTERVAL 85 DAY)),
  (3, 'Lucas Souza',   'lucas.souza@exemplo.com',  '$2y$10$AWHEo..wzNfoGWOP5BkKu.qG4w3fjCzNSDBRBRh8tqY0zWl1hQzOG', '8º ano', 'aluno', 'ativo',    '#16a34a', 3650, 9,  1, 3, DATE_SUB(CURDATE(), INTERVAL 5 DAY), DATE_SUB(NOW(), INTERVAL 70 DAY)),
  (4, 'Ana Beatriz',   'ana.beatriz@exemplo.com',  '$2y$10$AWHEo..wzNfoGWOP5BkKu.qG4w3fjCzNSDBRBRh8tqY0zWl1hQzOG', '8º ano', 'aluno', 'inativo',  '#db2777', 2300, 7,  0, 2, NULL, DATE_SUB(NOW(), INTERVAL 60 DAY)),
  (5, 'Carla Mendes',  'carla.mendes@exemplo.com', '$2y$10$AWHEo..wzNfoGWOP5BkKu.qG4w3fjCzNSDBRBRh8tqY0zWl1hQzOG', '7º ano', 'aluno', 'ativo',    '#f5a623', 1100, 5,  0, 1, NULL, DATE_SUB(NOW(), INTERVAL 40 DAY)),
  (6, 'Rafael Lima',   'rafael.lima@exemplo.com',  '$2y$10$AWHEo..wzNfoGWOP5BkKu.qG4w3fjCzNSDBRBRh8tqY0zWl1hQzOG', '7º ano', 'aluno', 'pendente', '#7c3aed', 450,  3,  0, 0, NULL, DATE_SUB(NOW(), INTERVAL 20 DAY)),
  (7, 'Aluno Teste',   'aluno@exemplo.com',        '$2y$10$AWHEo..wzNfoGWOP5BkKu.qG4w3fjCzNSDBRBRh8tqY0zWl1hQzOG', '9º ano', 'aluno', 'ativo',    '#5b4ff7', 0,    1,  0, 0, NULL, DATE_SUB(NOW(), INTERVAL 1 DAY));

-- ---------------------------------------------------------------------
-- Atividades (11 publicadas + 1 rascunho)
-- ---------------------------------------------------------------------
INSERT INTO atividades (id, materia_id, titulo, descricao, conteudo_texto, tipo, dificuldade, duracao_min, xp_recompensa, nota_minima, publicada) VALUES
  (1, 1, 'Frações: operações básicas', 'Some, simplifique e compare frações com exercícios práticos.', NULL, 'exercicios', 'medio', 15, 150, 60, 1),
  (2, 1, 'Porcentagem no dia a dia', 'Descontos, partes de um valor e porcentagens simples.', NULL, 'quiz', 'facil', 10, 100, 60, 1),
  (3, 1, 'Equações do 1º grau', 'Descubra o valor da incógnita em equações simples. Exige 70% de acertos.', NULL, 'exercicios', 'dificil', 20, 200, 70, 1),
  (4, 2, 'Interpretação de texto: O formigueiro', 'Leia a pequena fábula e responda às questões de interpretação.',
     'Em um campo ensolarado, uma colônia de formigas trabalhava sem parar. Enquanto as cigarras cantavam à sombra, Lia, a formiga mais jovem, carregava folhas e sementes para o formigueiro.\n\nAlguns insetos riam do esforço dela: "Por que tanta pressa?", perguntavam. Lia apenas sorria e continuava.\n\nQuando as primeiras chuvas do outono chegaram, o campo ficou encharcado e o alimento desapareceu. As formigas, porém, tinham o formigueiro cheio de comida e puderam dividi-la até com quem havia zombado delas.\n\nLia aprendeu que planejar é uma forma de cuidar de si e dos outros.',
     'leitura', 'medio', 15, 150, 60, 1),
  (5, 2, 'Classes de palavras', 'Substantivo, adjetivo, verbo e advérbio: você sabe diferenciar?', NULL, 'quiz', 'facil', 10, 100, 60, 1),
  (6, 2, 'Ortografia e acentuação', 'Quiz sobre grafia correta, acentuação e concordância.', NULL, 'quiz', 'medio', 10, 120, 60, 1),
  (7, 3, 'Brasil Colônia: quiz', 'Chegada dos portugueses, pau-brasil, capitanias e engenhos.', NULL, 'quiz', 'facil', 10, 100, 60, 1),
  (8, 3, 'Revolução Industrial', 'Origem, invenções e mudanças sociais da industrialização.', NULL, 'quiz', 'medio', 12, 140, 60, 1),
  (9, 4, 'Sistema Solar', 'Leia o texto sobre o Sistema Solar e responda às perguntas.',
     'O Sistema Solar é formado pelo Sol e por todos os corpos que giram ao seu redor. No centro está o Sol, uma estrela que fornece luz e calor.\n\nOito planetas orbitam o Sol: Mercúrio, Vênus, Terra, Marte, Júpiter, Saturno, Urano e Netuno. Os quatro primeiros são rochosos; os quatro últimos são gigantes gasosos ou gelados. Júpiter é o maior planeta, e Saturno é famoso por seus anéis.\n\nA Terra é o único planeta conhecido que abriga vida e possui água líquida em abundância na superfície. Além dos planetas, o Sistema Solar tem luas, asteroides e cometas.',
     'leitura', 'facil', 12, 100, 60, 1),
  (10, 4, 'Estados físicos da matéria', 'Sólido, líquido e gasoso: mudanças de estado da água.', NULL, 'quiz', 'facil', 10, 100, 60, 1),
  (11, 5, 'Simple Present: prática', 'Exercícios de Simple Present (afirmativa, negativa e verbo to be).', NULL, 'exercicios', 'medio', 15, 140, 60, 1),
  (12, 5, 'Cores e números em inglês', 'Vocabulário básico. (Rascunho: publique pelo painel admin.)', NULL, 'quiz', 'facil', 8, 80, 60, 0);

-- Questoes
INSERT INTO questoes (id, atividade_id, enunciado, tipo, resposta_texto, explicacao, ordem) VALUES
  -- 1 Fracoes
  (1, 1, 'Quanto é 1/2 + 1/4? Responda em forma de fração (exemplo: 2/5).', 'texto', '3/4', 'Com denominadores diferentes, 1/2 = 2/4. Logo, 2/4 + 1/4 = 3/4.', 1),
  (2, 1, 'Qual fração é equivalente a 2/4?', 'multipla', NULL, 'Dividindo numerador e denominador por 2, 2/4 = 1/2.', 2),
  (3, 1, 'Simplifique 6/8 até a fração irredutível.', 'texto', '3/4', '6 e 8 são divisíveis por 2: 6/8 = 3/4.', 3),
  (4, 1, 'Qual das frações abaixo é a maior?', 'multipla', NULL, 'Em decimais: 0,5; 0,75; 0,4 e 0,33.', 4),
  (5, 1, 'Quanto é 3/5 de 20?', 'texto', '12', '20 ÷ 5 = 4 e 4 × 3 = 12.', 5),
  -- 2 Porcentagem
  (6, 2, 'Quanto é 10% de 200?', 'texto', '20', '10% é a décima parte: 200 ÷ 10 = 20.', 1),
  (7, 2, 'Uma camiseta de R$ 80,00 está com 25% de desconto. Quanto ela custa agora?', 'multipla', NULL, '25% de 80 = 20, e 80 − 20 = 60.', 2),
  (8, 2, '50% equivale a qual fração?', 'multipla', NULL, 'Cinquenta por cento é metade: 1/2.', 3),
  (9, 2, 'Quanto é 15% de 60?', 'texto', '9', '10% de 60 = 6 e 5% = 3; 6 + 3 = 9.', 4),
  -- 3 Equacoes
  (10, 3, 'Resolva: x + 7 = 15. Quanto vale x?', 'texto', '8', 'x = 15 − 7 = 8.', 1),
  (11, 3, 'Resolva: 3x = 21. Quanto vale x?', 'texto', '7', 'x = 21 ÷ 3 = 7.', 2),
  (12, 3, 'Resolva: 2x − 4 = 10. Quanto vale x?', 'texto', '7', '2x = 14, então x = 7.', 3),
  (13, 3, 'Qual é o valor de x em 5x + 5 = 30?', 'multipla', NULL, '5x = 25, então x = 5.', 4),
  -- 4 Interpretacao
  (14, 4, 'Qual é o tema central do texto?', 'multipla', NULL, 'O texto mostra que se planejar com antecedência traz segurança.', 1),
  (15, 4, 'Por que alguns insetos riam de Lia?', 'multipla', NULL, 'Eles achavam o esforço dela exagerado ("Por que tanta pressa?").', 2),
  (16, 4, 'Qual é o nome da formiga mais jovem citada no texto?', 'texto', 'Lia', 'O nome aparece logo no primeiro parágrafo.', 3),
  (17, 4, 'No trecho "puderam dividi-la até com quem havia zombado delas", o verbo "zombar" significa:', 'multipla', NULL, 'Zombar é fazer troça, debochar de alguém.', 4),
  -- 5 Classes de palavras
  (18, 5, 'Na frase "Ela comprou uma bola nova", qual palavra é um adjetivo?', 'multipla', NULL, '"Nova" caracteriza o substantivo "bola".', 1),
  (19, 5, 'Qual das palavras abaixo é um verbo?', 'multipla', NULL, 'Correr indica ação: é um verbo no infinitivo.', 2),
  (20, 5, 'A palavra "rapidamente" é classificada como:', 'multipla', NULL, 'Palavras terminadas em -mente costumam ser advérbios de modo.', 3),
  (21, 5, 'A palavra "Maria" é um substantivo próprio ou comum? Responda com uma palavra.', 'texto', 'próprio', 'Nomes de pessoas são substantivos próprios.', 4),
  -- 6 Ortografia
  (22, 6, 'Qual palavra está escrita corretamente?', 'multipla', NULL, 'A grafia correta é "exceção".', 1),
  (23, 6, 'Qual das palavras abaixo é proparoxítona?', 'multipla', NULL, 'Lâmpada tem a antepenúltima sílaba tônica; toda proparoxítona é acentuada.', 2),
  (24, 6, 'Assinale a frase correta:', 'multipla', NULL, 'O verbo haver, no sentido de existir, é impessoal: fica no singular.', 3),
  (25, 6, 'Escreva o plural da palavra "cidadão".', 'texto', 'cidadãos', 'O plural de cidadão é cidadãos.', 4),
  -- 7 Brasil Colonia
  (26, 7, 'Em que ano os portugueses chegaram ao Brasil, segundo a história tradicional?', 'texto', '1500', 'A frota chegou em abril de 1500.', 1),
  (27, 7, 'Quem comandava a frota que chegou ao Brasil em 1500?', 'multipla', NULL, 'Pedro Álvares Cabral liderou a expedição.', 2),
  (28, 7, 'Qual foi o primeiro produto explorado economicamente pelos portugueses no Brasil?', 'multipla', NULL, 'O pau-brasil foi extraído nas primeiras décadas da colonização.', 3),
  (29, 7, 'Como ficou conhecido o sistema que dividiu o território em grandes faixas entregues a donatários?', 'multipla', NULL, 'Foram as capitanias hereditárias, criadas a partir de 1534.', 4),
  (30, 7, 'Qual cultura agrícola dominou a economia colonial no século XVI, produzida nos engenhos?', 'texto', 'cana-de-açúcar;cana de açúcar;açúcar', 'Os engenhos produziam açúcar a partir da cana.', 5),
  -- 8 Revolucao Industrial
  (31, 8, 'Em qual país começou a Revolução Industrial?', 'multipla', NULL, 'A Inglaterra foi pioneira, por reunir capital, carvão e mercado consumidor.', 1),
  (32, 8, 'Qual invenção foi símbolo do início da industrialização?', 'multipla', NULL, 'A máquina a vapor movimentou fábricas, trens e navios.', 2),
  (33, 8, 'Em qual século a Revolução Industrial teve início?', 'multipla', NULL, 'Começou na segunda metade do século XVIII.', 3),
  (34, 8, 'Como se chama a classe social formada pelos donos das fábricas e dos meios de produção?', 'texto', 'burguesia;burguesia industrial', 'A burguesia industrial era dona das fábricas; os operários vendiam sua força de trabalho.', 4),
  -- 9 Sistema Solar
  (35, 9, 'Quantos planetas orbitam o Sol, segundo o texto?', 'texto', '8;oito', 'O texto cita oito planetas, de Mercúrio a Netuno.', 1),
  (36, 9, 'Qual é o maior planeta do Sistema Solar?', 'multipla', NULL, 'Júpiter é o maior planeta.', 2),
  (37, 9, 'Qual planeta é famoso por seus anéis?', 'multipla', NULL, 'Saturno é conhecido por seus anéis.', 3),
  (38, 9, 'A Terra é qual planeta em ordem de distância ao Sol? (escreva o número ou a palavra)', 'texto', '3;terceiro;3º;3o', 'Mercúrio, Vênus e Terra: a Terra é a terceira.', 4),
  (39, 9, 'Qual destes é um planeta rochoso?', 'multipla', NULL, 'Mercúrio, Vênus, Terra e Marte são rochosos.', 5),
  -- 10 Estados fisicos
  (40, 10, 'Qual é o estado físico da água a 25 °C, ao nível do mar?', 'multipla', NULL, 'Entre 0 °C e 100 °C a água está líquida.', 1),
  (41, 10, 'A passagem do estado sólido para o líquido chama-se:', 'multipla', NULL, 'Fusão é a passagem de sólido para líquido.', 2),
  (42, 10, 'A que temperatura (em °C) a água ferve ao nível do mar? Responda só com o número.', 'texto', '100', 'A água ferve a 100 °C ao nível do mar.', 3),
  (43, 10, 'Que fenômeno ocorre quando o vapor de água vira gotinhas no vidro frio da janela?', 'multipla', NULL, 'Condensação: passagem de gás para líquido.', 4),
  -- 11 Simple Present
  (44, 11, 'Complete: She ___ (to like) pizza.', 'texto', 'likes', 'Na 3ª pessoa do singular (he/she/it), acrescenta-se -s ao verbo.', 1),
  (45, 11, 'Complete: They ___ (to play) football every Sunday.', 'texto', 'play', 'Com they, o verbo fica na forma base.', 2),
  (46, 11, 'Which sentence is correct?', 'multipla', NULL, 'Com he, usa-se "goes".', 3),
  (47, 11, 'Complete: I ___ a student.', 'multipla', NULL, 'Com I, o verbo to be é "am".', 4),
  (48, 11, 'Choose the correct negative: "She ___ like coffee."', 'multipla', NULL, 'Com she, a negativa usa "doesn''t".', 5),
  -- 12 Cores e numeros (rascunho)
  (49, 12, 'Como se diz "vermelho" em inglês?', 'texto', 'red', 'Red = vermelho.', 1),
  (50, 12, 'Como se diz "blue" em português?', 'texto', 'azul', 'Blue = azul.', 2),
  (51, 12, 'Qual número é "seven"?', 'multipla', NULL, 'Seven = sete (7).', 3),
  (52, 12, 'Qual cor é "green"?', 'multipla', NULL, 'Green = verde.', 4);

-- Alternativas (apenas questoes de multipla escolha)
INSERT INTO alternativas (questao_id, texto, correta, ordem) VALUES
  (2, '1/2', 1, 1), (2, '1/3', 0, 2), (2, '2/3', 0, 3), (2, '3/4', 0, 4),
  (4, '1/2', 0, 1), (4, '3/4', 1, 2), (4, '2/5', 0, 3), (4, '1/3', 0, 4),
  (7, 'R$ 60,00', 1, 1), (7, 'R$ 55,00', 0, 2), (7, 'R$ 65,00', 0, 3), (7, 'R$ 20,00', 0, 4),
  (8, '1/2', 1, 1), (8, '1/4', 0, 2), (8, '2/3', 0, 3), (8, '1/5', 0, 4),
  (13, '5', 1, 1), (13, '6', 0, 2), (13, '7', 0, 3), (13, '25', 0, 4),
  (14, 'A importância de se planejar com antecedência', 1, 1), (14, 'A rivalidade entre formigas e cigarras', 0, 2), (14, 'A beleza do campo no outono', 0, 3), (14, 'Como construir um formigueiro', 0, 4),
  (15, 'Achavam o esforço dela exagerado', 1, 1), (15, 'Ela havia errado o caminho', 0, 2), (15, 'Ela estava cantando', 0, 3), (15, 'Ela estava doente', 0, 4),
  (17, 'Fazer troça, debochar', 1, 1), (17, 'Agradecer', 0, 2), (17, 'Ajudar', 0, 3), (17, 'Ignorar', 0, 4),
  (18, 'nova', 1, 1), (18, 'comprou', 0, 2), (18, 'bola', 0, 3), (18, 'uma', 0, 4),
  (19, 'correr', 1, 1), (19, 'corrida', 0, 2), (19, 'corredor', 0, 3), (19, 'veloz', 0, 4),
  (20, 'advérbio', 1, 1), (20, 'adjetivo', 0, 2), (20, 'substantivo', 0, 3), (20, 'preposição', 0, 4),
  (22, 'exceção', 1, 1), (22, 'excessão', 0, 2), (22, 'esceção', 0, 3), (22, 'exeção', 0, 4),
  (23, 'lâmpada', 1, 1), (23, 'café', 0, 2), (23, 'caju', 0, 3), (23, 'amor', 0, 4),
  (24, 'Houve muitos problemas na reunião.', 1, 1), (24, 'Haviam muitos problemas na reunião.', 0, 2), (24, 'Houveram muitos problemas na reunião.', 0, 3), (24, 'Haverão muitos problemas ontem.', 0, 4),
  (27, 'Pedro Álvares Cabral', 1, 1), (27, 'Cristóvão Colombo', 0, 2), (27, 'Vasco da Gama', 0, 3), (27, 'Américo Vespúcio', 0, 4),
  (28, 'Pau-brasil', 1, 1), (28, 'Café', 0, 2), (28, 'Ouro', 0, 3), (28, 'Borracha', 0, 4),
  (29, 'Capitanias hereditárias', 1, 1), (29, 'República das oligarquias', 0, 2), (29, 'Império constitucional', 0, 3), (29, 'Regime de bandeiras', 0, 4),
  (31, 'Inglaterra', 1, 1), (31, 'França', 0, 2), (31, 'Estados Unidos', 0, 3), (31, 'Alemanha', 0, 4),
  (32, 'Máquina a vapor', 1, 1), (32, 'Telefone', 0, 2), (32, 'Computador', 0, 3), (32, 'Lâmpada elétrica', 0, 4),
  (33, 'Século XVIII', 1, 1), (33, 'Século XV', 0, 2), (33, 'Século XX', 0, 3), (33, 'Século XII', 0, 4),
  (36, 'Júpiter', 1, 1), (36, 'Saturno', 0, 2), (36, 'Netuno', 0, 3), (36, 'Terra', 0, 4),
  (37, 'Saturno', 1, 1), (37, 'Marte', 0, 2), (37, 'Vênus', 0, 3), (37, 'Mercúrio', 0, 4),
  (39, 'Marte', 1, 1), (39, 'Júpiter', 0, 2), (39, 'Urano', 0, 3), (39, 'Netuno', 0, 4),
  (40, 'Líquido', 1, 1), (40, 'Sólido', 0, 2), (40, 'Gasoso', 0, 3), (40, 'Plasma', 0, 4),
  (41, 'Fusão', 1, 1), (41, 'Solidificação', 0, 2), (41, 'Vaporização', 0, 3), (41, 'Condensação', 0, 4),
  (43, 'Condensação', 1, 1), (43, 'Fusão', 0, 2), (43, 'Sublimação', 0, 3), (43, 'Solidificação', 0, 4),
  (46, 'He goes to school by bus.', 1, 1), (46, 'He go to school by bus.', 0, 2), (46, 'He going to school by bus.', 0, 3), (46, 'He gos to school by bus.', 0, 4),
  (47, 'am', 1, 1), (47, 'is', 0, 2), (47, 'are', 0, 3), (47, 'be', 0, 4),
  (48, 'doesn''t', 1, 1), (48, 'don''t', 0, 2), (48, 'isn''t', 0, 3), (48, 'not', 0, 4),
  (51, '7', 1, 1), (51, '6', 0, 2), (51, '8', 0, 3), (51, '17', 0, 4),
  (52, 'Verde', 1, 1), (52, 'Amarelo', 0, 2), (52, 'Roxo', 0, 3), (52, 'Preto', 0, 4);

-- ---------------------------------------------------------------------
-- Conquistas
-- ---------------------------------------------------------------------
INSERT INTO conquistas (id, codigo, nome, descricao, icone, regra, valor, materia_id) VALUES
  (1,  'primeira_vitoria',    'Primeira Vitória',      'Concluiu a primeira atividade',                    '🏆', 'atividades_concluidas', 1,    NULL),
  (2,  'estudante_dedicado',  'Estudante Dedicado',    'Concluiu 5 atividades diferentes',                 '📚', 'atividades_concluidas', 5,    NULL),
  (3,  'maratonista',         'Maratonista',           'Concluiu 10 atividades diferentes',                '🏃', 'atividades_concluidas', 10,   NULL),
  (4,  'embalado',            'Embalado',              '3 dias seguidos estudando',                        '⚡', 'sequencia',             3,    NULL),
  (5,  'sequencia_de_fogo',   'Sequência de Fogo',     '7 dias seguidos estudando',                        '🔥', 'sequencia',             7,    NULL),
  (6,  'colecionador_de_xp',  'Colecionador de XP',    'Acumulou 500 XP',                                  '⭐', 'xp_total',             500,  NULL),
  (7,  'gigante_do_xp',       'Gigante do XP',         'Acumulou 2.000 XP',                                '💎', 'xp_total',             2000, NULL),
  (8,  'nivel_5',             'Nível 5',               'Chegou ao nível 5',                                '🚀', 'nivel',                5,    NULL),
  (9,  'nota_maxima',         'Nota Máxima',           'Acertou 100% de uma atividade',                    '💯', 'nota_perfeita',        1,    NULL),
  (10, 'mestre_matematica',   'Mestre da Matemática',  'Concluiu 3 atividades de Matemática',              '➗', 'materia_atividades',   3,    1),
  (11, 'leitor_voraz',        'Leitor Voraz',          'Concluiu 2 atividades de Português',               '📖', 'materia_atividades',   2,    2),
  (12, 'meta_cumprida',       'Meta Cumprida',         'Bateu a meta diária de minutos de estudo',         '🎯', 'meta_diaria',          1,    NULL);

-- ---------------------------------------------------------------------
-- Historico de demonstracao (tentativas, XP e conquistas coerentes)
-- ---------------------------------------------------------------------
INSERT INTO tentativas (id, usuario_id, atividade_id, status, iniciada_em, finalizada_em, data_estudo, acertos, total_questoes, percentual, tempo_segundos, xp_concedido) VALUES
  (1, 1, 1, 'concluida', DATE_SUB(NOW(), INTERVAL 12 DAY), DATE_SUB(NOW(), INTERVAL 12 DAY), DATE_SUB(CURDATE(), INTERVAL 12 DAY), 5, 5, 100, 540, 150),
  (2, 1, 2, 'concluida', DATE_SUB(NOW(), INTERVAL 9 DAY),  DATE_SUB(NOW(), INTERVAL 9 DAY),  DATE_SUB(CURDATE(), INTERVAL 9 DAY),  4, 4, 100, 300, 100),
  (3, 1, 7, 'concluida', DATE_SUB(NOW(), INTERVAL 3 DAY),  DATE_SUB(NOW(), INTERVAL 3 DAY),  DATE_SUB(CURDATE(), INTERVAL 3 DAY),  4, 5, 80,  420, 100),
  (4, 2, 1, 'concluida', DATE_SUB(NOW(), INTERVAL 7 DAY),  DATE_SUB(NOW(), INTERVAL 7 DAY),  DATE_SUB(CURDATE(), INTERVAL 7 DAY),  4, 5, 80,  600, 150),
  (5, 2, 9, 'concluida', DATE_SUB(NOW(), INTERVAL 2 DAY),  DATE_SUB(NOW(), INTERVAL 2 DAY),  DATE_SUB(CURDATE(), INTERVAL 2 DAY),  5, 5, 100, 360, 100),
  (6, 3, 2, 'concluida', DATE_SUB(NOW(), INTERVAL 5 DAY),  DATE_SUB(NOW(), INTERVAL 5 DAY),  DATE_SUB(CURDATE(), INTERVAL 5 DAY),  3, 4, 75,  330, 100),
  (7, 2, 3, 'reprovada', DATE_SUB(NOW(), INTERVAL 1 DAY),  DATE_SUB(NOW(), INTERVAL 1 DAY),  DATE_SUB(CURDATE(), INTERVAL 1 DAY),  1, 4, 25,  400, 0);

INSERT INTO xp_eventos (usuario_id, atividade_id, tentativa_id, pontos, motivo, criado_em) VALUES
  (1, NULL, NULL, 4850, 'demo',      DATE_SUB(NOW(), INTERVAL 60 DAY)),
  (2, NULL, NULL, 4550, 'demo',      DATE_SUB(NOW(), INTERVAL 60 DAY)),
  (3, NULL, NULL, 3550, 'demo',      DATE_SUB(NOW(), INTERVAL 60 DAY)),
  (4, NULL, NULL, 2300, 'demo',      DATE_SUB(NOW(), INTERVAL 50 DAY)),
  (5, NULL, NULL, 1100, 'demo',      DATE_SUB(NOW(), INTERVAL 35 DAY)),
  (6, NULL, NULL, 450,  'demo',      DATE_SUB(NOW(), INTERVAL 15 DAY)),
  (1, 1, 1, 150, 'conclusao', DATE_SUB(NOW(), INTERVAL 12 DAY)),
  (1, 2, 2, 100, 'conclusao', DATE_SUB(NOW(), INTERVAL 9 DAY)),
  (1, 7, 3, 100, 'conclusao', DATE_SUB(NOW(), INTERVAL 3 DAY)),
  (2, 1, 4, 150, 'conclusao', DATE_SUB(NOW(), INTERVAL 7 DAY)),
  (2, 9, 5, 100, 'conclusao', DATE_SUB(NOW(), INTERVAL 2 DAY)),
  (3, 2, 6, 100, 'conclusao', DATE_SUB(NOW(), INTERVAL 5 DAY));

INSERT INTO usuarios_conquistas (usuario_id, conquista_id, tentativa_id, desbloqueada_em) VALUES
  (1, 1, NULL, DATE_SUB(NOW(), INTERVAL 12 DAY)), (1, 6, NULL, DATE_SUB(NOW(), INTERVAL 40 DAY)), (1, 7, NULL, DATE_SUB(NOW(), INTERVAL 30 DAY)), (1, 8, NULL, DATE_SUB(NOW(), INTERVAL 50 DAY)),
  (2, 1, NULL, DATE_SUB(NOW(), INTERVAL 7 DAY)),  (2, 6, NULL, DATE_SUB(NOW(), INTERVAL 40 DAY)), (2, 7, NULL, DATE_SUB(NOW(), INTERVAL 30 DAY)), (2, 8, NULL, DATE_SUB(NOW(), INTERVAL 50 DAY)),
  (3, 1, NULL, DATE_SUB(NOW(), INTERVAL 5 DAY)),  (3, 6, NULL, DATE_SUB(NOW(), INTERVAL 40 DAY)), (3, 7, NULL, DATE_SUB(NOW(), INTERVAL 30 DAY)), (3, 8, NULL, DATE_SUB(NOW(), INTERVAL 50 DAY)),
  (4, 6, NULL, DATE_SUB(NOW(), INTERVAL 40 DAY)), (4, 7, NULL, DATE_SUB(NOW(), INTERVAL 20 DAY)), (4, 8, NULL, DATE_SUB(NOW(), INTERVAL 30 DAY)),
  (5, 6, NULL, DATE_SUB(NOW(), INTERVAL 20 DAY)), (5, 8, NULL, DATE_SUB(NOW(), INTERVAL 10 DAY));
