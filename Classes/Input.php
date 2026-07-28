<?php

class Input
{

    // verifica se existe input do tipo indicado (post ou get)
    public static function existe($tipo = 'post')
    {
        switch ($tipo) {
            case 'post':
                return (!empty($_POST)) ? true : false;
                break;

            case 'get':
                return (!empty($_GET)) ? true : false;
                break;

            default:
                return false;
                break;
        }
    }

    // obtem um item do post ou do get; devolve string vazia se nao existir
    public static function obter($item)
    {
        if (isset($_POST[$item])) {
            return $_POST[$item];
        } else if (isset($_GET[$item])) {
            return $_GET[$item];
        }
        return '';
    }
}
