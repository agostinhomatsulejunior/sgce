<?php

// activa excepcoes automaticas no mysqli — equivalente ao ERRMODE_EXCEPTION do PDO
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

class DB
{

    private static $_instancia = null;

    private $_mysqli,
        $_query,
        $_erro     = false,
        $_resultados,
        $_contagem = 0;

    private function __construct()
    {
        try {
            $this->_mysqli = new mysqli(
                Config::obter('mysql/host'),
                Config::obter('mysql/username'),
                Config::obter('mysql/password'),
                Config::obter('mysql/db')
            );
            $this->_mysqli->set_charset('utf8mb4');
        } catch (mysqli_sql_exception $e) {
            die($e->getMessage());
        }
    }

    public static function getInstancia()
    {
        if (!isset(self::$_instancia)) {
            self::$_instancia = new DB();
        }
        return self::$_instancia;
    }

    public function query($sql, $params = array())
    {
        $this->_erro = false;

        if ($this->_query = $this->_mysqli->prepare($sql)) {

            // liga os parametros dinamicamente se existirem
            if (count($params)) {
                // infere os tipos: i para int, d para float, s para tudo o resto
                $types = '';
                foreach ($params as $param) {
                    if (is_int($param)) {
                        $types .= 'i';
                    } elseif (is_float($param)) {
                        $types .= 'd';
                    } else {
                        $types .= 's';
                    }
                }
                $this->_query->bind_param($types, ...array_values($params));
            }

            if ($this->_query->execute()) {
                $resultado = $this->_query->get_result();

                if ($resultado !== false) {
                    // select — converte para array de objectos (igual ao FETCH_OBJ do pdo)
                    $this->_resultados = [];
                    while ($linha = $resultado->fetch_object()) {
                        $this->_resultados[] = $linha;
                    }
                    $this->_contagem = count($this->_resultados);
                    $resultado->free();
                } else {
                    // insert / update / delete
                    $this->_resultados = [];
                    $this->_contagem   = $this->_query->affected_rows;
                }
            } else {
                $this->_erro = true;
            }

            $this->_query->close();
        }

        return $this;
    }

    public function acao($accao, $tabela, $where = array())
    {
        if (count($where) === 3) {
            $operadores = array('=', '>', '<', '>=', '<=');

            $campo    = $where[0];
            $operador = $where[1];
            $valor    = $where[2];

            if (in_array($operador, $operadores)) {
                $sql = "{$accao} FROM {$tabela} WHERE {$campo} {$operador} ?";
                if (!$this->query($sql, array($valor))->erro()) {
                    return $this;
                }
            }
        }
        return false;
    }

    public function obter($tabela, $where)
    {
        return $this->acao('SELECT *', $tabela, $where);
    }

    public function eliminar($tabela, $where)
    {
        return $this->acao('DELETE', $tabela, $where);
    }

    public function inserir($tabela, $campos = array())
    {
        $chaves  = array_keys($campos);
        $valores = '';
        $x       = 1;

        foreach ($campos as $campo) {
            $valores .= '?';
            if ($x < count($campos)) {
                $valores .= ', ';
            }
            $x++;
        }

        $sql = "INSERT INTO {$tabela} (`" . implode('`, `', $chaves) . "`) VALUES ({$valores})";

        if (!$this->query($sql, $campos)->erro()) {
            return true;
        }
        return false;
    }

    public function actualizar($tabela, $id, $campos)
    {
        $set = '';
        $x   = 1;

        foreach ($campos as $nome => $valor) {
            $set .= "{$nome} = ?";
            if ($x < count($campos)) {
                $set .= ', ';
            }
            $x++;
        }

        $sql = "UPDATE {$tabela} SET {$set} WHERE id = {$id}";

        if (!$this->query($sql, $campos)->erro()) {
            return true;
        }
        return false;
    }

    public function resultados()
    {
        return $this->_resultados;
    }

    // retorna o primeiro resultado da query
    public function primeiro()
    {
        return $this->resultados()[0];
    }

    public function erro()
    {
        return $this->_erro;
    }

    public function contar()
    {
        return $this->_contagem;
    }
}
