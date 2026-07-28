<?php

class Cookie
{

    // verifica se existe um cookie com este nome
    public static function exists($name)
    {
        return (isset($_COOKIE[$name])) ? true : false;
    }

    // obtem o valor de um cookie
    public static function get($name)
    {
        return $_COOKIE[$name];
    }

    // cria/actualiza um cookie com tempo de expiracao em segundos a partir de agora
    public static function put($name, $value, $expiry)
    {
        if (setcookie($name, $value, time() + $expiry, '/')) {
            return true;
        }
        return false;
    }

    // elimina um cookie
    // nota: o original passava time()-1 como expiry, o que dava time()+(time()-1)
    // dentro do put() - um valor gigante no futuro, mantendo o cookie vivo.
    // passamos -1 para que time()+(-1) fique no passado e o cookie expire de facto.
    public static function delete($name)
    {
        self::put($name, '', -1);
    }
}
