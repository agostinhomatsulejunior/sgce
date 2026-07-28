<?php

class Validate
{

    private $_passou = false,
        $_erros  = array(),
        $_db     = null;

    public function __construct()
    {
        // usa o nome novo do metodo do DB
        $this->_db = DB::getInstancia();
    }

    // verifica um conjunto de regras sobre uma fonte de dados ($_POST, $_GET, etc.)
    // exemplo de $items:
    //   ['username' => ['required' => true, 'min' => 2, 'unique' => 'users']]
    public function verificar($fonte, $items = array())
    {
        foreach ($items as $item => $regras) {
            foreach ($regras as $regra => $valor_regra) {

                $valor = $fonte[$item];
                $item  = escape($item);

                if ($regra === 'required' && empty($valor)) {
                    $this->adicionarErro("{$item} e obrigatorio");
                } else if (!empty($valor)) {
                    switch ($regra) {
                        case 'min':
                            if (strlen($valor) < $valor_regra) {
                                $this->adicionarErro("{$item} deve ter no minimo {$valor_regra} caracteres.");
                            }
                            break;
                        case 'max':
                            if (strlen($valor) > $valor_regra) {
                                $this->adicionarErro("{$item} deve ter no maximo {$valor_regra} caracteres.");
                            }
                            break;
                        case 'matches':
                            if ($valor != $fonte[$valor_regra]) {
                                $this->adicionarErro("{$valor_regra} deve coincidir com {$item}.");
                            }
                            break;
                        case 'unique':
                            // usa os nomes novos dos metodos do DB (obter / contar)
                            $check = $this->_db->obter($valor_regra, array($item, '=', $valor));
                            if ($check->contar()) {
                                $this->adicionarErro("{$item} ja existe.");
                            }
                            break;
                        case 'email':
                            if (!filter_var($valor, FILTER_VALIDATE_EMAIL)) {
                                $this->adicionarErro("{$item} deve ser um email valido.");
                            }
                            break;
                    }
                }
            }
        }

        if (empty($this->_erros)) {
            $this->_passou = true;
        }

        return $this;
    }

    private function adicionarErro($erro)
    {
        $this->_erros[] = $erro;
    }

    public function erros()
    {
        return $this->_erros;
    }

    public function passou()
    {
        return $this->_passou;
    }
}
