<?php
/**
 * Configuração local do StudyQuest.
 *
 * 1) Copie este arquivo para  config/local.php
 * 2) Ajuste os valores abaixo para o seu ambiente.
 *
 * O arquivo config/local.php NÃO deve ser versionado nem compartilhado.
 * Alternativamente, defina as variáveis de ambiente SQ_DB_HOST, SQ_DB_PORT,
 * SQ_DB_NAME, SQ_DB_USER, SQ_DB_PASS e SQ_DEBUG.
 *
 * Se você usa o XAMPP com a instalação padrão (usuário "root" sem senha),
 * nem é necessário criar o local.php: esses são os valores padrão.
 */
return [
    'db_host' => '127.0.0.1',
    'db_port' => 3306,
    'db_name' => 'studyquest',
    'db_user' => 'root',
    'db_pass' => '',
    // true mostra detalhes de erros na tela (use SOMENTE em desenvolvimento)
    'debug'   => false,
];
