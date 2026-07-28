<?php

class Pedido
{

    // cria um novo pedido
    public static function criar($user_id, $empresa, $tipo_estagio, $duracao, $tema = null, $area = null)
    {
        return DB::getInstancia()->inserir('pedidos', array(
            'user_id'      => $user_id,
            'empresa'      => $empresa,
            'tipo_estagio' => $tipo_estagio,
            'duracao'      => $duracao,
            'tema'         => $tema,
            'cargo'        => $area,
            'estado'       => 'submetido'
        ));
    }

    // atualiza um pedido, apenas se rejeitado e do estudante
    public static function atualizar($id, $user_id, $empresa, $cargo, $duracao, $tipo_estagio, $tema = null, $area = null)
    {
        // verifica se o pedido pertence ao usuario e esta rejeitado
        $pedido = self::obterParaEdicao($id, $user_id);
        if (!$pedido) {
            throw new Exception('Pedido nao encontrado ou nao pode ser editado.');
        }

        $sql = "UPDATE pedidos
                SET empresa = ?, cargo = ?, duracao = ?, tipo_estagio = ?, tema= ?, cargo= ?, estado = 'submetido'
                WHERE id = ? AND user_id = ? AND estado = 'rejeitado'";
        $resultado = DB::getInstancia()->query($sql, array($empresa, $cargo, $duracao, $tipo_estagio, $tema, $area, $id, $user_id));
        return !$resultado->erro();
    }

    // rejeitar pedido 
    public static function rejeitar($id, $motivo)
    {
        $sql = "UPDATE pedidos SET estado = 'rejeitado', motivo_rejeicao = ? WHERE id = ? AND estado = 'submetido'";
        $resultado = DB::getInstancia()->query($sql, array($motivo, $id));
        return !$resultado->erro();
    }

    // emitir pedido 
    public static function emitir($id)
    {
        $sql = "UPDATE pedidos SET estado = 'emitido' WHERE id = ? AND estado = 'submetido'";
        $resultado = DB::getInstancia()->query($sql, array($id));
        return !$resultado->erro();
    }

    // obter detalhes de um pedido, com dados do estudante
    public static function obter($id)
    {
        $sql = "SELECT p.id, p.empresa, p.cargo, p.tipo_estagio, p.duracao, p.tema, p.estado, p.motivo_rejeicao, p.created_at,
                       u.nome, u.cod_estudante, u.curso, u.ano_academico,
                       u.genero, u.bi_numero, u.bi_local, u.bi_data, u.nome_pai, u.nome_mae, u.habilitacao
                FROM pedidos p
                INNER JOIN utilizadores u ON p.user_id = u.id
                WHERE p.id = ?";
        $resultado = DB::getInstancia()->query($sql, array($id));
        if ($resultado->contar()) {
            return (array) $resultado->primeiro();
        }
        return null;
    }

    // obter pedido para edicao, apenas se rejeitado
    public static function obterParaEdicao($id, $user_id)
    {
        $sql = "SELECT id, empresa, cargo, duracao, tipo_estagio, tema, estado, motivo_rejeicao, created_at
                FROM pedidos
                WHERE id = ? AND user_id = ? AND estado = 'rejeitado'";
        $resultado = DB::getInstancia()->query($sql, array($id, $user_id));
        if ($resultado->contar()) {
            return (array) $resultado->primeiro();
        }
        return null;
    }

    // listar pedidos com filtros 
    public static function listar($filtros = array(), $ordenacao = 'recente')
    {
        $sql = "SELECT p.id, u.nome, p.empresa, p.cargo, p.tipo_estagio, p.created_at, p.estado
                FROM pedidos p
                INNER JOIN utilizadores u ON p.user_id = u.id
                WHERE 1=1";
        $params = array();

        if (!empty($filtros['estado'])) {
            $sql .= " AND p.estado = ?";
            $params[] = $filtros['estado'];
        }
        if (!empty($filtros['curso'])) {
            $sql .= " AND u.curso = ?";
            $params[] = $filtros['curso'];
        }
        if (!empty($filtros['data_inicio'])) {
            $sql .= " AND DATE(p.created_at) >= ?";
            $params[] = $filtros['data_inicio'];
        }
        if (!empty($filtros['data_fim'])) {
            $sql .= " AND DATE(p.created_at) <= ?";
            $params[] = $filtros['data_fim'];
        }

        switch ($ordenacao) {
            case 'antigo':
                $sql .= " ORDER BY p.id ASC";
                break;
            case 'estudante_asc':
                $sql .= " ORDER BY u.nome ASC";
                break;
            case 'empresa_asc':
                $sql .= " ORDER BY p.empresa ASC";
                break;
            default:
                $sql .= " ORDER BY p.id DESC";
                break;
        }

        $resultado = DB::getInstancia()->query($sql, $params);
        return array_map(function ($row) {
            return (array) $row;
        }, $resultado->resultados());
    }

    // listar pedidos de um estudante
    public static function listarPorEstudante($user_id)
    {
        $sql = "SELECT id, empresa, cargo, duracao, tipo_estagio, estado, created_at, motivo_rejeicao
                FROM pedidos
                WHERE user_id = ?
                ORDER BY created_at DESC";
        $resultado = DB::getInstancia()->query($sql, array($user_id));
        return array_map(function ($row) {
            return (array) $row;
        }, $resultado->resultados());
    }

    // contar pedidos por estado 
    public static function contarPorEstado()
    {
        $sql = "SELECT estado, COUNT(*) as total FROM pedidos GROUP BY estado";
        $resultado = DB::getInstancia()->query($sql);
        $contagens = array('submetido' => 0, 'rejeitado' => 0, 'emitido' => 0);
        foreach ($resultado->resultados() as $row) {
            if (isset($contagens[$row->estado])) {
                $contagens[$row->estado] = $row->total;
            }
        }
        return $contagens;
    }

    // contar pedidos por estado para um estudante
    public static function contarPorEstadoEstudante($user_id)
    {
        $sql = "SELECT estado, COUNT(*) as total FROM pedidos WHERE user_id = ? GROUP BY estado";
        $resultado = DB::getInstancia()->query($sql, array($user_id));
        $contagens = array('total' => 0, 'submetido' => 0, 'emitido' => 0, 'rejeitado' => 0);
        foreach ($resultado->resultados() as $row) {
            $contagens[$row->estado] = $row->total;
            $contagens['total'] += $row->total;
        }
        return $contagens;
    }

    // listar cursos distintos, para filtros
    public static function listarCursos()
    {
        $sql = "SELECT DISTINCT curso FROM utilizadores WHERE curso IS NOT NULL AND curso != '' ORDER BY curso";
        $resultado = DB::getInstancia()->query($sql);
        $cursos = array();
        foreach ($resultado->resultados() as $row) {
            $cursos[] = $row->curso;
        }
        return $cursos;
    }

    // rotulo legivel de um tipo de estagio
    public static function rotuloTipo($tipo)
    {
        $rotulos = array(
            'profissional'   => 'Estágio Profissional',
            'recolha_dados'  => 'Recolha de Dados',
            'nao_avaliativo' => 'Estágio Profissional Não Avaliativo',
        );
        return isset($rotulos[$tipo]) ? $rotulos[$tipo] : $tipo;
    }

    // linhas do relatorio, com os filtros do coordenador aplicados.
    public static function relatorio($filtros = array())
    {
        $sql = "SELECT p.id, u.nome, u.cod_estudante, u.curso,
                       p.empresa, p.cargo, p.tipo_estagio, p.estado,
                       p.duracao, p.created_at
                FROM pedidos p
                INNER JOIN utilizadores u ON p.user_id = u.id
                WHERE 1=1";
        $params = array();

        if (!empty($filtros['curso'])) {
            $sql .= " AND u.curso = ?";
            $params[] = $filtros['curso'];
        }
        if (!empty($filtros['tipo_estagio'])) {
            $sql .= " AND p.tipo_estagio = ?";
            $params[] = $filtros['tipo_estagio'];
        }
        if (!empty($filtros['estado'])) {
            $sql .= " AND p.estado = ?";
            $params[] = $filtros['estado'];
        }
        if (!empty($filtros['data_inicio'])) {
            $sql .= " AND DATE(p.created_at) >= ?";
            $params[] = $filtros['data_inicio'];
        }

        $sql .= " ORDER BY p.created_at DESC";

        $resultado = DB::getInstancia()->query($sql, $params);
        return array_map(function ($row) {
            return (array) $row;
        }, $resultado->resultados());
    }

    // resumo calculado a partir das linhas ja obtidas
    public static function estatisticasRelatorio($linhas)
    {
        $stats = array(
            'total'      => count($linhas),
            'por_estado' => array('submetido' => 0, 'emitido' => 0, 'rejeitado' => 0),
            'por_tipo'   => array('profissional' => 0, 'recolha_dados' => 0, 'nao_avaliativo' => 0),
            'por_curso'  => array(),
        );

        foreach ($linhas as $linha) {
            if (isset($stats['por_estado'][$linha['estado']])) {
                $stats['por_estado'][$linha['estado']]++;
            }
            if (isset($stats['por_tipo'][$linha['tipo_estagio']])) {
                $stats['por_tipo'][$linha['tipo_estagio']]++;
            }
            $curso = (!empty($linha['curso'])) ? $linha['curso'] : 'Sem curso';
            if (!isset($stats['por_curso'][$curso])) {
                $stats['por_curso'][$curso] = 0;
            }
            $stats['por_curso'][$curso]++;
        }

        arsort($stats['por_curso']);
        return $stats;
    }

    // converte um periodo na data inicial (>=). 'tudo'/desconhecido = sem limite.
    public static function periodoParaData($periodo)
    {
        switch ($periodo) {
            case 'semana':
                return date('Y-m-d', strtotime('monday this week'));
            case 'mes':
                return date('Y-m-01');
            case 'semestre':
                return (date('n') <= 6) ? date('Y-01-01') : date('Y-07-01');
            case 'ano':
                return date('Y-01-01');
            default:
                return null;
        }
    }
}
