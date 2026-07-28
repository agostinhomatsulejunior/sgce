<?php

class User
{

    private $_db,
        $_data,
        $_sessionName,
        $_cookieName,
        $_isLoggedIn;


    //construte que carrega um user da sessao ou por id/username
    public function __construct($user = null)
    {
        $this->_db = DB::getInstancia();
        $this->_sessionName = Config::obter('session/session_name');
        $this->_cookieName = Config::obter('remember/cookie_name');

        //se nao for passado um user especifico, tenta reccaregar da sessao
        if (!$user) {
            if (Session::existe($this->_sessionName)) {
                $user = Session::obter($this->_sessionName);
                if ($this->find($user)) {
                    $this->_isLoggedIn = true;
                }
            }
        } else {
            $this->find($user);
        }
    }

    //ria  um novo user, recebe um array com os campos da bd
    public function create($fields = array())
    {
        if (!$this->_db->inserir('utilizadores', $fields)) {
            throw new Exception('Houve um problma ao criar a conta.');
        }
    }

    //encontra o user pelo id ou email e carrega os seus dados
    public function find($user = null)
    {
        if ($user) {
            //se for numerico, procura pelo id, se nao, procura pelo email
            $field = (is_numeric($user)) ? 'id' : 'email';
            $data = $this->_db->obter('utilizadores', array($field, '=', $user));

            if ($data->contar()) {
                $this->_data = $data->primeiro();
                return true;
            }
        }
        return false;
    }

    public function login($email = null, $password = null, $remember = false)
    {
        //loginautomatico via cookie
        if (!$email && !$password && $this->exists()) {
            Session::guardar($this->_sessionName, $this->data()->id);
            return true;
        }

        //login normal com credenciais
        $user = $this->find($email);
        if ($user) {
            //verifica a senha usando bcrypt
            if (Hash::verificar($password, $this->data()->password)) {
                Session::guardar($this->_sessionName, $this->data()->id);

                if ($remember) {
                    $hash = Hash::unico();
                    $hashCheck = $this->_db->obter('users_session', array('user_id', '=', $this->data()->id));

                    if (!$hashCheck->contar()) {
                        $this->_db->inserir('users_session', array(
                            'user_id' => $this->data()->id,
                            'hash' => $hash
                        ));
                    } else {
                        $hash = $hashCheck->primeiro()->hash;
                    }

                    Cookie::put($this->_cookieName, $hash, Config::obter('remember/cookie_expiry'));
                }
                return true;
            }
        }
        return false;
    }

    //verificar se o user esiste
    public function exists()
    {
        return !empty($this->_data);
    }

    public function logout()
    {
        if ($this->exists()) {
            $this->_db->eliminar('users_session', array('user_id', '=', $this->data()->id));
        }
        Session::eliminar($this->_sessionName);
        Cookie::delete($this->_cookieName);
    }

    public function update($fields = array(), $id = null)
    {
        if (!$id && $this->isLoggedIn()) {
            $id = $this->data()->id;
        }

        if (!$this->_db->actualizar('utilizadores', $id, $fields)) {
            throw new Exception('Houve um problema ao actuliazar os dados.');
        }

        //recarega os dados apos a actulizacao
        $this->find($id);
    }

    //retorna o objecto user
    public function data()
    {
        return $this->_data;
    }

    public function isLoggedIn()
    {
        return $this->_isLoggedIn;
    }

    //verifica se um usar tem um permissao especifica
    public function hasPermission($key)
    {
        $group = $this->_db->obter('grupos', array('id', '=', $this->data()->groupId));

        if ($group->contar()) {
            $permissions = json_decode($group->primeiro()->permissions, true);


            //verifica se o json e valido e a chave esiste com valor true
            if (json_last_error() === JSON_ERROR_NONE && isset($permissions[$key]) && $permissions[$key] === true) {
                return true;
            }
        }
        return false;
    }

    //listagem de estudantes para o coordenador 
    public static function listarEstudantes($filtros = array())
    {
        $sql = "SELECT id, nome, email, cod_estudante, curso, ano_academico
                FROM utilizadores
                WHERE groupId = 1";
        $params = array();

        if (!empty($filtros['curso'])) {
            $sql .= " AND curso = ?";
            $params[] = $filtros['curso'];
        }
        if (!empty($filtros['ano'])) {
            $sql .= " AND ano_academico = ?";
            $params[] = $filtros['ano'];
        }
        if (!empty($filtros['pesquisa'])) {
            $sql .= " AND (nome LIKE ? OR email LIKE ? OR cod_estudante LIKE ?)";
            $termo = '%' . $filtros['pesquisa'] . '%';
            $params[] = $termo;
            $params[] = $termo;
            $params[] = $termo;
        }

        $sql .= " ORDER BY nome ASC";

        $resultado = DB::getInstancia()->query($sql, $params);
        return array_map(function ($row) {
            return (array) $row;
        }, $resultado->resultados());
    }

    // anos academicos distintos dos estudantes, para o filtro
    public static function anosEstudantes()
    {
        $sql = "SELECT DISTINCT ano_academico FROM utilizadores
                WHERE groupId = 1 AND ano_academico IS NOT NULL AND ano_academico != ''
                ORDER BY ano_academico";
        $resultado = DB::getInstancia()->query($sql);
        $anos = array();
        foreach ($resultado->resultados() as $row) {
            $anos[] = $row->ano_academico;
        }
        return $anos;
    }
}
