<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
require_once '../../core/init.php';

$user = new User();
if (!$user->isLoggedIn() || !$user->hasPermission('coordenador')) {
    Redirect::to('../../login.php');
}

require_once RAIZ . '/lib/fpdf/fpdf.php';

$periodo = isset($_GET['periodo']) ? $_GET['periodo'] : 'tudo';
$curso   = isset($_GET['curso']) ? trim($_GET['curso']) : '';
$tipo    = isset($_GET['tipo_estagio']) ? trim($_GET['tipo_estagio']) : '';
$estado  = isset($_GET['estado']) ? trim($_GET['estado']) : '';

$filtros = array(
    'curso'        => $curso,
    'tipo_estagio' => $tipo,
    'estado'       => $estado,
    'data_inicio'  => Pedido::periodoParaData($periodo),
);

$linhas = Pedido::relatorio($filtros);
$stats  = Pedido::estatisticasRelatorio($linhas);

$rotuloTipo = array(
    'profissional'   => 'Estágio Profissional',
    'recolha_dados'  => 'Recolha de Dados',
    'nao_avaliativo' => 'Estágio Profissional Não Avaliativo',
);
$rotuloEstado = array('submetido' => 'Submetido', 'emitido' => 'Emitido', 'rejeitado' => 'Rejeitado');
$rotuloPeriodo = array(
    'semana'   => 'Esta semana',
    'mes'      => 'Este mês',
    'semestre' => 'Este semestre',
    'ano'      => 'Este ano',
    'tudo'     => 'Todo o período',
);

// texto UTF-8 -> Latin-1, usado no nucleo do FPDF
function pdf_tx($s)
{
    return iconv('UTF-8', 'ISO-8859-1//TRANSLIT//IGNORE', (string) $s);
}

// corta o texto para caber na largura dada
function pdf_ajusta($pdf, $s, $larguraMax)
{
    $s = pdf_tx($s);
    if ($pdf->GetStringWidth($s) <= $larguraMax - 2) {
        return $s;
    }
    while (strlen($s) > 1 && $pdf->GetStringWidth($s . '...') > $larguraMax - 2) {
        $s = substr($s, 0, -1);
    }
    return $s . '...';
}

// titulo de seccao com filete por baixo
function seccao($pdf, $titulo)
{
    list($r, $g, $b) = Tema::rgb('texto');
    $pdf->SetTextColor($r, $g, $b);
    $pdf->SetFont('Times', 'B', 11);
    $pdf->Cell(0, 6, pdf_tx(strtoupper($titulo)), 0, 1, 'L');

    list($r, $g, $b) = Tema::rgb('linha_leve');
    $pdf->SetDrawColor($r, $g, $b);
    $y = $pdf->GetY();
    $pdf->Line(10, $y, 200, $y);
    $pdf->Ln(3);
}

class RelatorioPDF extends FPDF
{
    // cabecalho institucional, igual ao da credencial
    function Header()
    {
        // logotipos (medidas da credencial, cm -> mm)
        $this->Image(RAIZ . '/img/logo-upm.png', 21.1, 8, 27.7, 18.3);
        $this->Image(RAIZ . '/img/logo-fet.png', 126.4, 11.4, 62.5, 11.5);

        // caixa "Direccao"
        list($r, $g, $b) = Tema::rgb('texto');
        $this->SetTextColor($r, $g, $b);
        $this->SetFont('Times', 'B', 14);
        $this->SetXY(48.8, 12.5);
        $this->Cell(77.6, 9.1, pdf_tx('Direcção'), 0, 0, 'C');

        // filete com sombra (duas linhas)
        list($r, $g, $b) = Tema::rgb('linha');
        $this->SetDrawColor($r, $g, $b);
        $this->SetLineWidth(0.4);
        $this->Line(21.1, 28.5, 188.9, 28.5);

        list($r, $g, $b) = Tema::rgb('linha_leve');
        $this->SetDrawColor($r, $g, $b);
        $this->SetLineWidth(0.2);
        $this->Line(21.1, 29.1, 188.9, 29.1);

        // endereco institucional
        list($r, $g, $b) = Tema::rgb('suave');
        $this->SetTextColor($r, $g, $b);
        $this->SetFont('Times', '', 8);
        $this->SetXY(10, 29.6);
        $this->Cell(190, 4, pdf_tx('Campus de Lhanguene, Av. de Trabalho 2482, Tel: (+258) 822414880/860628899, Maputo - Moçambique'), 0, 0, 'C');

        $this->SetTextColor(0, 0, 0);
        $this->SetY(38);
    }

    function Footer()
    {
        $this->SetY(-16);
        list($r, $g, $b) = Tema::rgb('linha_leve');
        $this->SetDrawColor($r, $g, $b);
        $this->SetLineWidth(0.2);
        $this->Line(10, $this->GetY(), 200, $this->GetY());

        list($r, $g, $b) = Tema::rgb('suave');
        $this->SetTextColor($r, $g, $b);
        $this->SetFont('Times', '', 8);
        $this->SetXY(10, $this->GetY() + 1.5);
        $this->Cell(95, 5, pdf_tx('SGCE - Sistema de Gestão de Credenciais de Estágio'), 0, 0, 'L');
        $this->Cell(95, 5, pdf_tx('Página ' . $this->PageNo() . ' de {nb}   ·   Gerado em ' . date('d/m/Y H:i')), 0, 0, 'R');
    }
}

$cols = array(
    'id'      => array('Nº', 12),
    'nome'    => array('Estudante', 40),
    'curso'   => array('Curso', 28),
    'empresa' => array('Empresa', 38),
    'tipo'    => array('Tipo', 26),
    'estado'  => array('Estado', 24),
    'data'    => array('Submetido', 22),
);

function cabecalhoTabela($pdf, $cols)
{
    list($r, $g, $b) = Tema::rgb('fundo');
    $pdf->SetFillColor($r, $g, $b);
    list($r, $g, $b) = Tema::rgb('texto');
    $pdf->SetTextColor($r, $g, $b);
    list($r, $g, $b) = Tema::rgb('linha_leve');
    $pdf->SetDrawColor($r, $g, $b);

    $pdf->SetFont('Times', 'B', 9);
    foreach ($cols as $c) {
        $pdf->Cell($c[1], 7, pdf_tx($c[0]), 'B', 0, 'L', true);
    }
    $pdf->Ln(7);
}

// desenha um grupo de barras. $itens = array(array(rotulo, valor, nomeCorTema), ...)
function blocoBarras($pdf, $titulo, $itens)
{
    $maximo = 1;
    foreach ($itens as $it) {
        if ($it[1] > $maximo) $maximo = $it[1];
    }

    list($r, $g, $b) = Tema::rgb('suave');
    $pdf->SetTextColor($r, $g, $b);
    $pdf->SetFont('Times', 'B', 9.5);
    $pdf->Cell(0, 6, pdf_tx($titulo), 0, 1, 'L');

    $xRotulo    = 10;
    $xBarra     = 52;
    $larguraMax = 120;
    $altura     = 5;

    foreach ($itens as $it) {
        // nao deixa a barra cair em cima do rodape
        if ($pdf->GetY() > 250) {
            $pdf->AddPage();
        }
        $y = $pdf->GetY();

        // rotulo
        list($r, $g, $b) = Tema::rgb('texto');
        $pdf->SetTextColor($r, $g, $b);
        $pdf->SetFont('Times', '', 9);
        $pdf->SetXY($xRotulo, $y);
        $pdf->Cell(40, $altura, pdf_ajusta($pdf, $it[0], 40), 0, 0, 'L');

        // trilho
        list($r, $g, $b) = Tema::rgb('fundo');
        $pdf->SetFillColor($r, $g, $b);
        $pdf->Rect($xBarra, $y + 0.6, $larguraMax, $altura - 1.2, 'F');

        // barra
        $larguraBarra = ($maximo > 0) ? ($it[1] / $maximo) * $larguraMax : 0;
        if ($larguraBarra > 0) {
            list($r, $g, $b) = Tema::rgb($it[2]);
            $pdf->SetFillColor($r, $g, $b);
            $pdf->Rect($xBarra, $y + 0.6, $larguraBarra, $altura - 1.2, 'F');
        }

        // valor
        list($r, $g, $b) = Tema::rgb('texto');
        $pdf->SetTextColor($r, $g, $b);
        $pdf->SetFont('Times', 'B', 9);
        $pdf->SetXY($xBarra + $larguraMax + 2, $y);
        $pdf->Cell(12, $altura, (string) $it[1], 0, 1, 'L');
    }
    $pdf->Ln(2);
}

$pdf = new RelatorioPDF('P', 'mm', 'A4');
$pdf->AliasNbPages();
$pdf->SetAutoPageBreak(false);
$pdf->SetMargins(10, 10, 10);
$pdf->AddPage();

//  titulo 
list($r, $g, $b) = Tema::rgb('texto');
$pdf->SetTextColor($r, $g, $b);
$pdf->SetFont('Times', 'B', 15);
$pdf->Cell(0, 8, pdf_tx('RELATÓRIO DE PEDIDOS DE CREDENCIAIS DE ESTÁGIO'), 0, 1, 'C');
$pdf->Ln(5);

//  ambito (filtros aplicados) 
seccao($pdf, 'Âmbito do relatório');

$ambito = array(
    array('Período',         $rotuloPeriodo[$periodo] ?? 'Todo o período'),
    array('Curso',           $curso  !== '' ? $curso : 'Todos os cursos'),
    array('Tipo de estágio', $tipo   !== '' ? ($rotuloTipo[$tipo] ?? $tipo) : 'Todos os tipos'),
    array('Estado',          $estado !== '' ? ($rotuloEstado[$estado] ?? $estado) : 'Todos os estados'),
);
foreach ($ambito as $a) {
    list($r, $g, $b) = Tema::rgb('suave');
    $pdf->SetTextColor($r, $g, $b);
    $pdf->SetFont('Times', '', 9.5);
    $pdf->Cell(40, 5.5, pdf_tx($a[0] . ':'), 0, 0, 'L');

    list($r, $g, $b) = Tema::rgb('texto');
    $pdf->SetTextColor($r, $g, $b);
    $pdf->SetFont('Times', 'B', 9.5);
    $pdf->Cell(0, 5.5, pdf_ajusta($pdf, $a[1], 150), 0, 1, 'L');
}
$pdf->Ln(4);

//  resumo 
seccao($pdf, 'Resumo');

$total  = (int) $stats['total'];
$resumo = array(
    array('Total de pedidos', $total,                            null),
    array('Submetidos',       $stats['por_estado']['submetido'], 'submetido'),
    array('Emitidos',         $stats['por_estado']['emitido'],   'emitido'),
    array('Rejeitados',       $stats['por_estado']['rejeitado'], 'rejeitado'),
);

list($r, $g, $b) = Tema::rgb('fundo');
$pdf->SetFillColor($r, $g, $b);
list($r, $g, $b) = Tema::rgb('texto');
$pdf->SetTextColor($r, $g, $b);
list($r, $g, $b) = Tema::rgb('linha_leve');
$pdf->SetDrawColor($r, $g, $b);
$pdf->SetFont('Times', 'B', 9);
$pdf->Cell(90, 7, pdf_tx('Indicador'),  'B', 0, 'L', true);
$pdf->Cell(30, 7, pdf_tx('Quantidade'), 'B', 0, 'R', true);
$pdf->Cell(70, 7, pdf_tx('% do total'), 'B', 1, 'R', true);

foreach ($resumo as $i => $rl) {
    $pct = ($total > 0) ? round(($rl[1] / $total) * 100) . '%' : '-';

    list($r, $g, $b) = Tema::rgb('texto');
    $pdf->SetTextColor($r, $g, $b);
    $pdf->SetFont('Times', ($i === 0) ? 'B' : '', 9.5);
    $pdf->Cell(90, 6.5, pdf_tx($rl[0]), 0, 0, 'L');

    if ($rl[2]) {
        list($r, $g, $b) = Tema::rgb($rl[2]);
        $pdf->SetTextColor($r, $g, $b);
    }
    $pdf->SetFont('Times', 'B', 9.5);
    $pdf->Cell(30, 6.5, (string) $rl[1], 0, 0, 'R');

    list($r, $g, $b) = Tema::rgb('suave');
    $pdf->SetTextColor($r, $g, $b);
    $pdf->SetFont('Times', '', 9.5);
    $pdf->Cell(70, 6.5, pdf_tx($i === 0 ? '100%' : $pct), 0, 1, 'R');
}
$pdf->Ln(5);

//  distribuicao 
seccao($pdf, 'Distribuição');

// por estado 
blocoBarras($pdf, 'Por estado', array(
    array('Submetido', $stats['por_estado']['submetido'], 'submetido'),
    array('Emitido',   $stats['por_estado']['emitido'],   'emitido'),
    array('Rejeitado', $stats['por_estado']['rejeitado'], 'rejeitado'),
));

// por tipo (neutro: a informacao esta no comprimento da barra)
blocoBarras($pdf, 'Por tipo de estágio', array(
    array('Profissional',   $stats['por_tipo']['profissional'],   'barra'),
    array('Recolha Dados',  $stats['por_tipo']['recolha_dados'],  'barra'),
    array('Não Avaliativo', $stats['por_tipo']['nao_avaliativo'], 'barra'),
));

// por curso (neutro)
if (!empty($stats['por_curso'])) {
    $itensCurso = array();
    foreach ($stats['por_curso'] as $nomeCurso => $qtd) {
        $itensCurso[] = array($nomeCurso, $qtd, 'barra');
    }
    blocoBarras($pdf, 'Por curso', $itensCurso);
}

//  detalhe 
if ($pdf->GetY() > 240) {
    $pdf->AddPage();
} else {
    $pdf->Ln(3);
}
seccao($pdf, 'Detalhe dos pedidos');
cabecalhoTabela($pdf, $cols);

if (empty($linhas)) {
    list($r, $g, $b) = Tema::rgb('suave');
    $pdf->SetTextColor($r, $g, $b);
    $pdf->SetFont('Times', 'I', 10);
    $pdf->Ln(4);
    $pdf->Cell(0, 8, pdf_tx('Nenhum pedido corresponde aos filtros escolhidos.'), 0, 1, 'C');
} else {
    $alt = false;
    list($br, $bg, $bb) = Tema::rgb('zebra');
    list($tr, $tg, $tb) = Tema::rgb('texto');

    foreach ($linhas as $l) {
        if ($pdf->GetY() > 265) {
            $pdf->AddPage();
            cabecalhoTabela($pdf, $cols);
        }

        $pdf->SetFillColor($br, $bg, $bb);
        $pdf->SetTextColor($tr, $tg, $tb);
        $pdf->SetFont('Times', '', 9);

        $tipoTxt   = $rotuloTipo[$l['tipo_estagio']] ?? $l['tipo_estagio'];
        $estadoTxt = $rotuloEstado[$l['estado']] ?? $l['estado'];
        $dataTxt   = $l['created_at'] ? date('d/m/Y', strtotime($l['created_at'])) : '-';

        $pdf->Cell($cols['id'][1],      6.5, (string) $l['id'], 0, 0, 'L', $alt);
        $pdf->Cell($cols['nome'][1],    6.5, pdf_ajusta($pdf, $l['nome'], $cols['nome'][1]), 0, 0, 'L', $alt);
        $pdf->Cell($cols['curso'][1],   6.5, pdf_ajusta($pdf, $l['curso'], $cols['curso'][1]), 0, 0, 'L', $alt);
        $pdf->Cell($cols['empresa'][1], 6.5, pdf_ajusta($pdf, $l['empresa'], $cols['empresa'][1]), 0, 0, 'L', $alt);
        $pdf->Cell($cols['tipo'][1],    6.5, pdf_ajusta($pdf, $tipoTxt, $cols['tipo'][1]), 0, 0, 'L', $alt);

        // o estado e o unico sitio da tabela com cor
        list($er, $eg, $eb) = Tema::rgb($l['estado']);
        $pdf->SetTextColor($er, $eg, $eb);
        $pdf->SetFont('Times', 'B', 9);
        $pdf->Cell($cols['estado'][1], 6.5, pdf_tx($estadoTxt), 0, 0, 'L', $alt);

        $pdf->SetTextColor($tr, $tg, $tb);
        $pdf->SetFont('Times', '', 9);
        $pdf->Cell($cols['data'][1], 6.5, pdf_tx($dataTxt), 0, 1, 'L', $alt);

        $alt = !$alt;
    }
}

$nomeFicheiro = 'relatorio-pedidos-' . date('Y-m-d') . '.pdf';
$pdf->Output('D', $nomeFicheiro);
