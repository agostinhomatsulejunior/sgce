<?php

class Hash
{

    // custo do bcrypt: numero de iteracoes (2^cost)
    // 10 e o valor recomendado por defeito; subir para 12 em servidores potentes
    private const CUSTO = 10;

    // cria um hash seguro da password usando bcrypt
    // o bcrypt gera e embute o salt automaticamente dentro do hash,
    // por isso nao e preciso guardar nem gerir o salt manualmente
    public static function criar($password)
    {
        return password_hash($password, PASSWORD_BCRYPT, ['cost' => self::CUSTO]);
    }

    // verifica se uma password em texto corresponde ao hash guardado
    // devolve true se corresponder, false caso contrario
    public static function verificar($password, $hash)
    {
        return password_verify($password, $hash);
    }

    // gera um hash unico baseado num id unico
    // usado para tokens (ex: remember me), nao para passwords
    public static function unico()
    {
        return hash('sha256', uniqid());
    }
}
