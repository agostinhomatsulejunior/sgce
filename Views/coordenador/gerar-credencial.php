<?php
require_once '../../core/init.php';

$user  = new User();
if (!$user->isLoggedIn() || !$user->hasPermission('coordenador')) {
    Redirect::to('../../login.php');
}


$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$pedido = Pedido::obter($id);


//so se esxiste e ja foi emitido
if (!$pedido || $pedido['estado'] !== 'emitido') {
    Redirect::to(404);
}

//tratamento conforme o genero do estudante
$trat = ($pedido['genero'] === 'F') ? 'a Sr.ª' : 'o Sr.';
$portador = ($pedido['genero'] === 'F') ? 'portadora' : 'portador';
$filho = ($pedido['genero'] === 'F') ? 'filha' : 'filho';

//data de emissao por extenso
$meses = array(
    1 => 'Janeiro', 'Fevereiro', 'Março', 'Abril', 'Maio', 'Junho',
    'Julho', 'Agosto', 'Setembro', 'Outubro', 'Novembro', 'Dezembro'
);

$ts = time();
$dataExtenso = 'Maputo, aos ' . date('d', $st) . ' de ' . $meses[(int) date('n', $ts)] . ' de ' . date('Y', $ts);

//data do bi de emissao formatada
$biData = !empty($pedido['bi_data']) ? date('d/m/y', strtotime($pedido['bi_data'])) : '-';


//a duracao  do estagio conforme o tipo
$palavraDuracao = ($pedido['tipo_estagio'] === 'recolha_dados') ? 'do trabalho' : 'do estagio';

?>
<!DOCTYPE html>
<html lang="pt">

<head>
    <meta charset="utf-8">
    <title>Credencial - <?php echo escape($pedido['nome']); ?></title>
    <style>
        @page {
            size: A4;
            margin: 0;
        }

        body {
            font-family: "Times New Roman", Times, serif;
            font-size: 12pt;
            line-height: 1.5;
            color: #000;
            margin: 0;
            background: #e9ecf2;
            /* cinza da "mesa", so no ecra */
        }

        /* a folha A4 */
        .folha {
            width: 21cm;
            min-height: 29.7cm;
            padding: 2cm 2.5cm;
            /* as margens do documento */
            margin: 20px auto;
            background: #fff;
            box-shadow: 0 4px 18px rgba(0, 0, 0, 0.18);
            box-sizing: border-box;
        }

        /* ---- cabecalho institucional ---- */
        .cabecalho {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.4cm;
        }

        .logo-upm {
            width: 2.77cm;
            height: 1.83cm;
            object-fit: contain;
        }

        .logo-fet {
            width: 6.25cm;
            height: 1.15cm;
            object-fit: contain;
        }

        .caixa-direccao {
            width: 7.87cm;
            height: 0.91cm;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 14pt;
        }

        .linha-sombra {
            width: 16.79cm;
            height: 0.03cm;
            background: #000;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.45);
            margin: 0.15cm auto 0;
        }

        .endereco {
            font-size: 8pt;
            text-align: center;
            margin-top: 2px;
        }

        /* ---- corpo ---- */
        .corpo {
            margin-top: 1.2cm;
            text-align: justify;
        }

        .destinatario {
            margin-bottom: 1cm;
        }

        .titulo {
            text-align: center;
            font-weight: bold;
            text-decoration: none;
            letter-spacing: 1px;
            margin: 1cm 0;
            font-size: 14pt
        }

        .corpo p {
            margin: 0 0 0.5cm 0;
            text-align: justify;
        }

        .data {
            margin-top: 1.2cm;
            text-align: center;
        }

        .assinatura {
            margin-top: 1.6cm;
            text-align: center;
        }

        .assinatura .cargo {
            margin-bottom: 1.4cm;
        }

        /* espaco para assinar a mao */
        .assinatura .nome {
            font-weight: bold;
        }

        .assinatura p {
            text-align: center;
        }


        /* ---- impressao ---- */
        .barra-imprimir {
            text-align: center;
            margin: 18px 0;
        }

        .barra-imprimir button,
        .barra-imprimir a {
            font-family: Arial, sans-serif;
            font-size: 14px;
            padding: 10px 20px;
            border-radius: 8px;
            border: none;
            cursor: pointer;
            text-decoration: none;
            margin: 0 6px;
        }

        .barra-imprimir button {
            background: #255dad;
            color: #fff;
        }

        .barra-imprimir a {
            background: #e8eefd;
            color: #1b3a66;
        }

        @media print {
            body {
                background: #fff;
            }

            .barra-imprimir {
                display: none;
            }

            .folha {
                width: auto;
                min-height: auto;
                margin: 0;
                box-shadow: none;
                padding: 2cm 2.5cm;
                /* mantem as margens no papel */
            }
        }

        @media screen and (max-width: 900px) {
            .folha {
                transform: scale(0.8);
                transform-origin: top center;
            }
        }
    </style>
</head>

<body>

    <div class="barra-imprimir">
        <button onclick="window.print()">Imprimir credencial</button>
        <a href="lista-pedido.php">Voltar à lista</a>
    </div>

    <div class="folha">
        <header class="cabecalho">
            <img class="logo-upm" src="../../img/logo-upm.png" alt="UP Maputo">
            <div class="caixa-direccao">Direcção</div>
            <img class="logo-fet" src="../../img/logo-fet.png" alt="Faculdade de Engenharias e Tecnologias">
        </header>
        <div class="linha-sombra"></div>
        <div class="endereco">Campus de Lhanguene, Av. de Trabalho 2482, Tel: (+258) 822414880/860628899, Maputo - Moçambique</div>

        <main class="corpo">

            <div class="destinatario">
                À<br>
                <strong><?php echo escape($pedido['empresa']); ?></strong><br>
            </div>

            <div class="titulo">CREDENCIAL</div>

            <?php if ($pedido['tipo_estagio'] === 'profissional') : ?>
                <p>
                    Credencia-se <?php echo $trat; ?> <strong><?php echo escape($pedido['nome']); ?></strong>,
                    <?php echo $portador; ?> do Bilhete de Identidade Número <strong><?php echo escape($pedido['bi_numero']); ?></strong>,
                    emitido pelo Arquivo de Identificação Civil da <strong><?php echo escape($pedido['bi_local']); ?></strong>,
                    aos <strong><?php echo escape($biExtenso); ?></strong>,
                    <?php echo $filho; ?> de <strong><?php echo escape($pedido['nome_pai']); ?></strong>
                    e de <strong><?php echo escape($pedido['nome_mae']); ?></strong>,
                    estudante do <strong><?php echo escape($pedido['ano_academico']); ?>º ano</strong>,
                    Curso de <strong><?php echo escape($pedido['curso']); ?></strong>,
                    com Habilitação em <strong><?php echo escape($pedido['habilitacao']); ?></strong>,
                    a fim de efectuar <strong>Estágio Profissional</strong>, junto aos especialistas na área de
                    <strong><?php echo escape($pedido['cargo']); ?></strong>.
                </p>

            <?php elseif ($pedido['tipo_estagio'] === 'recolha_dados') : ?>
                <p>
                    Credencia-se <?php echo $trat; ?>. <strong><?php echo escape($pedido['nome']); ?></strong>,
                    <?php echo $portador; ?> do Bilhete de Identidade número <strong><?php echo escape($pedido['bi_numero']); ?></strong>,
                    emitido pelo Arquivo de Identificação Civil da <strong><?php echo escape($pedido['bi_local']); ?></strong>,
                    aos <strong><?php echo escape($biExtenso); ?></strong>,
                    <?php echo $filho; ?> de <strong><?php echo escape($pedido['nome_pai']); ?></strong>
                    e de <strong><?php echo escape($pedido['nome_mae']); ?></strong>,
                    estudante do <strong><?php echo escape($pedido['ano_academico']); ?>º ano</strong>,
                    Curso de <strong><?php echo escape($pedido['curso']); ?></strong>,
                    com Habilitações em <strong><?php echo escape($pedido['habilitacao']); ?></strong>,
                    a fim de efectuar <strong>a recolha de dados</strong> para elaboração de trabalho de culminação do curso,
                    com o tema: <strong><?php echo escape($pedido['tema']); ?></strong>.
                </p>

            <?php else : ?>
                <p>
                    Credencia-se <?php echo $trat; ?> <strong><?php echo escape($pedido['nome']); ?></strong>,
                    <?php echo $portador; ?> de Bilhete de Identidade Número <strong><?php echo escape($pedido['bi_numero']); ?></strong>,
                    emitido pelo Arquivo de Identificação Civil da <strong><?php echo escape($pedido['bi_local']); ?></strong>,
                    aos <strong><?php echo escape($biExtenso); ?></strong>,
                    <?php echo $filho; ?> de <strong><?php echo escape($pedido['nome_pai']); ?></strong>
                    e de <strong><?php echo escape($pedido['nome_mae']); ?></strong>,
                    estudante de <strong><?php echo escape($pedido['ano_academico']); ?>º ano</strong>,
                    Curso de <strong><?php echo escape($pedido['curso']); ?></strong>,
                    com Habilitações em <strong><?php echo escape($pedido['habilitacao']); ?></strong>,
                    a fim de efectuar <strong>Estágio Profissional Não Avaliativo</strong> nessa instituição.
                </p>
                <p style="margin-top:0.5cm;">
                    Dada a importância da componente prática em sua formação, passamos a presente credencial para a
                    realização do referido estágio, visando aprimoramento de conhecimentos práticos e contacto com o
                    ambiente profissional.
                </p>
            <?php endif; ?>

            <p>Mais se informa que a duração <?php echo $palavraDuracao; ?> é de <?php echo escape($pedido['duracao']); ?>.</p>

            <p class="data" style="text-align: center;"><?php echo $dataExtenso; ?></p>

            <div class="assinatura">
                <p>O Chefe de Repartição de Práticas Técnico-Profissionais</p>
                <p>_________________________________</p>
                <p><strong>Dr. Justino António Moiane</strong></p>
            </div>

        </main>
    </div>

</body>

</html>