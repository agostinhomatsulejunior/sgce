<?php

class Session
{

    // verifica se existe uma variavel de sessao com este nome
    public static function existe($nome)
    {
        return (isset($_SESSION[$nome])) ? true : false;
    }

    // guarda um valor na sessao
    public static function guardar($nome, $valor)
    {
        return $_SESSION[$nome] = $valor;
    }

    // obtem um valor da sessao
    public static function obter($nome)
    {
        return $_SESSION[$nome];
    }

    // elimina uma variavel da sessao
    public static function eliminar($nome)
    {
        if (self::existe($nome)) {
            unset($_SESSION[$nome]);
        }
    }

    // mensagem flash: se ja existe, devolve e apaga; se nao, cria
    public static function flash($nome, $string = '')
    {
        if (self::existe($nome)) {
            $sessao = self::obter($nome);
            self::eliminar($nome);
            return $sessao;
        } else {
            self::guardar($nome, $string);
        }
    }
}
