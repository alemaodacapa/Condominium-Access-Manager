<?php
/**
 * Exemplo de configuração local.
 * Copie para config/config.local.php e preencha com os dados da Hostinger.
 * O arquivo config.local.php está no .gitignore e NUNCA deve ser enviado ao GitHub.
 */
return [
    'db' => [
        'host'    => 'localhost',                       // na Hostinger costuma ser "localhost"
        'port'    => 3306,
        'name'    => 'u000000000_cam',                  // banco criado no hPanel
        'user'    => 'u000000000_admin',                // usuário do banco no hPanel
        'pass'    => 'TROQUE_ESTA_SENHA',
        'charset' => 'utf8mb4',
    ],

    // Chaves das APIs de cancelas (opcional; também podem ficar no banco)
    'gates' => [
        // 'intelbras' => ['api_key' => '...', 'api_secret' => '...'],
        // 'dadok'     => ['api_key' => '...'],
        // 'phyx'      => ['api_key' => '...'],
        // 'generico'  => ['url' => 'https://exemplo.com/api/gate', 'token' => '...'],
    ],
];
