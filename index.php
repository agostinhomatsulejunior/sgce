<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
require_once __DIR__ . '/core/init.php';
$user = new User();

// se nao estiver logado, vai para login
if (!$user->isLoggedIn()) {
    Redirect::to('login.php');
}

// redireciona conforme o grupo
if ($user->hasPermission('coordenador')) {
    Redirect::to('Views/coordenador/home-coordenador.php');
} else {
    Redirect::to('Views/estudante/home-estudante.php');
}
