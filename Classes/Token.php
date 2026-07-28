<?php

class Token
{
    // devolve o token CSRF da sessao; cria-o uma unica vez por sessao.
    // como nao reescreve um token ja existente, formularios abertos continuam validos
    // mesmo que a pagina seja recarregada ou aberta noutra aba.
    public static function generate()
    {
        $tokenName = Config::obter('session/token_name');

        if (!Session::existe($tokenName)) {
            // random_bytes e criptograficamente seguro (melhor que md5(uniqid()))
            Session::guardar($tokenName, bin2hex(random_bytes(32)));
        }

        return Session::obter($tokenName);
    }

    // verifica se o token recebido coincide com o da sessao.
    // usa hash_equals (comparacao resistente a timing attacks) e NAO apaga o token,
    // para que uma submissao falhada (ex: validacao) possa ser repetida sem dar erro de token.
    public static function check($token)
    {
        $tokenName = Config::obter('session/token_name');

        return Session::existe($tokenName)
            && hash_equals(Session::obter($tokenName), (string) $token);
    }
}
