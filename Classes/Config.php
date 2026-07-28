<?php

class Config
{

    // retorna o valor de uma variavel de configuracao
    // $path: caminho no array $GLOBALS['config'] separado por '/'
    // exemplo: Config::obter('mysql/host')
    public static function obter($path = null)
    {
        if ($path) {
            $config = $GLOBALS['config'];
            $path   = explode('/', $path);

            foreach ($path as $bit) {
                if (isset($config[$bit])) {
                    $config = $config[$bit];
                }
            }
            return $config;
        }

        return false;
    }
}
