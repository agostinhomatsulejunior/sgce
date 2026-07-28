<?php
date_default_timezone_set('Africa/Maputo');
// inicia a sessao
session_start();

// credenciais da base de dados lidas de um ficheiro externo (fora do Git)
$configLocal = __DIR__ . '/config.local.php';
if (!file_exists($configLocal)) {
    die('Ficheiro de configuracao em falta. Copie "core/config.local.example.php" '
        . 'para "core/config.local.php" e preencha as credenciais da base de dados.');
}

// configuracoes globais
$GLOBALS['config'] = array(
    'mysql' => require $configLocal,
    'remember' => array(
        'cookie_name' => 'hash',
        'cookie_expiry' => 604800  // 7 dias
    ),
    'session' => array(
        'session_name' => 'user',
        'token_name' => 'token'
    )
);

// raiz do projecto (um nivel acima de /core), para ancorar todos os caminhos
// independentemente da pasta onde esta a pagina que foi executada (raiz ou Views/...)
define('RAIZ', dirname(__DIR__));

// autoload das classes
spl_autoload_register(function ($class) {
    $dirs = array(RAIZ . '/Classes/');
    foreach ($dirs as $dir) {
        if (file_exists($dir . $class . '.php')) {
            require_once $dir . $class . '.php';
            return;
        }
    }
});


require_once RAIZ . '/functions/sanitize.php';

// remember me: se existir cookie e nao houver sessao, faz login automatico
if (Cookie::exists(Config::obter('remember/cookie_name')) && !Session::existe(Config::obter('session/session_name'))) {
    $hash = Cookie::get(Config::obter('remember/cookie_name'));
    $hashCheck = DB::getInstancia()->obter('users_session', array('hash', '=', $hash));
    if ($hashCheck->contar()) {
        $user = new User($hashCheck->primeiro()->user_id);
        $user->login();
    }
}
