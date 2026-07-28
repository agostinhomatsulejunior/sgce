<?php

// escapa caracteres especiais de uma string para saida segura em html (previne xss)
// o cast para string evita deprecation warning no php 8.1+ quando o valor e null
function escape($string)
{
    return htmlentities((string) $string, ENT_QUOTES, 'UTF-8');
}

// le as mensagens flash da sessao e devolve-as como array (so o texto, nao html)
// cada mensagem e de uso unico: ao ser lida, e automaticamente apagada da sessao
function mostrarFlash()
{
    $mensagens = array();
    $tipos = array('sucesso', 'erro', 'erro_registo');
    foreach ($tipos as $tipo) {
        if (Session::existe($tipo)) {
            $mensagens[$tipo] = Session::flash($tipo);
        }
    }
    return $mensagens;
}
