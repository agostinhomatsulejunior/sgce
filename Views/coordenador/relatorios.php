<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
require_once '../../core/init.php';

$user = new User();
if (!$user->isLoggedIn() || !$user->hasPermission('coordenador')) {
    Redirect::to('../../login.php');
}

// filtros vindos do formulario 
$filtros_raw = array(
    'periodo'      => isset($_GET['periodo']) ? $_GET['periodo'] : 'tudo',
    'curso'        => isset($_GET['curso']) ? trim($_GET['curso']) : '',
    'tipo_estagio' => isset($_GET['tipo_estagio']) ? trim($_GET['tipo_estagio']) : '',
    'estado'       => isset($_GET['estado']) ? trim($_GET['estado']) : '',
);

$filtros = array(
    'curso'        => $filtros_raw['curso'],
    'tipo_estagio' => $filtros_raw['tipo_estagio'],
    'estado'       => $filtros_raw['estado'],
    'data_inicio'  => Pedido::periodoParaData($filtros_raw['periodo']),
);

$linhas = Pedido::relatorio($filtros);
$stats  = Pedido::estatisticasRelatorio($linhas);
$cursos = Pedido::listarCursos();

// rotulos
$rotuloTipo = array(
    'profissional'   => 'Estágio Profissional',
    'recolha_dados'  => 'Recolha de Dados',
    'nao_avaliativo' => 'Estágio Profissional Não Avaliativo',
);
$rotuloEstado = array(
    'submetido' => 'Submetido',
    'emitido' => 'Emitido',
    'rejeitado' => 'Rejeitado'
);
$rotuloPeriodo = array(
    'semana'   => 'Esta semana',
    'mes'      => 'Este mês',
    'semestre' => 'Este semestre',
    'ano'      => 'Este ano',
    'tudo'     => 'Todo o período',
);

$queryPdf = http_build_query($filtros_raw);

// dados dos graficos 
$maxEstado = max(1, $stats['por_estado']['submetido'], $stats['por_estado']['emitido'], $stats['por_estado']['rejeitado']);
$maxTipo = max(1, $stats['por_tipo']['profissional'], $stats['por_tipo']['recolha_dados'], $stats['por_tipo']['nao_avaliativo']);
$maxCurso  = !empty($stats['por_curso']) ? max($stats['por_curso']) : 1;

$grafEstado = array(
    array('Submetido', $stats['por_estado']['submetido'], '#8a6608'),
    array('Emitido',   $stats['por_estado']['emitido'],   '#0f6043'),
    array('Rejeitado', $stats['por_estado']['rejeitado'], 'var(--error)'),
);
$grafTipo = array(
    array('Profissional',    $stats['por_tipo']['profissional'],   'var(--primary)'),
    array('Recolha Dados',   $stats['por_tipo']['recolha_dados'],  'var(--gold-deep)'),
    array('Não Avaliativo',  $stats['por_tipo']['nao_avaliativo'], '#0f6043'),
);

//paginacao
$porPagina = 10;
$totalLinhas = count($linhas); //troca linhas pelo array
$totalPaginas = max(1, (int) ceil($totalLinhas / $porPagina));

$pagina = isset($_GET['pagina']) ? (int) $_GET['pagina'] : 1;
if ($pagina < 1) $pagina = 1;
if ($pagina > $totalPaginas) $pagina = $totalPaginas;

$inicio = ($pagina - 1) * $porPagina;
$linhaPagina = array_slice($linhas, $inicio, $porPagina); // so as rpimeiras 10 vao a tabla

//mnatem os filtros no link de paginacao
$params = $_GET;
unset($params['pagina']);
$queryBase = http_build_query($params);
$queryBase = $queryBase ? $queryBase . '&' : '';
?>
<!DOCTYPE html>
<html lang="pt">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Relatórios - SGCE</title>
    <link href="https://fonts.googleapis.com/css2?family=Public+Sans:wght@400;500;600;700;800;900&amp;family=Inter:wght@400;500;600&amp;display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,400..700,0..1,0&amp;display=swap" rel="stylesheet">
    <!-- CSS do sistema -->
    <link rel="stylesheet" href="css/home.css">
    <style>
        .r-card {
            background: var(--surface-container-lowest);
            border: 1px solid var(--surface-container);
            border-radius: 16px;
            padding: 20px;
            margin-bottom: 22px;
        }

        .r-filtros-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(170px, 1fr));
            gap: 16px;
            align-items: end;
        }

        .r-campo label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: var(--on-surface-variant);
            margin-bottom: 6px;
        }

        .r-campo select {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid var(--outline-variant);
            border-radius: 9px;
            background: var(--surface-container-lowest);
            color: var(--on-surface);
            font-family: var(--font-body);
            font-size: 14px;
        }

        .r-campo select:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px var(--primary-container);
        }

        .r-acoes {
            display: flex;
            gap: 10px;
            margin-top: 18px;
            flex-wrap: wrap;
        }

        .r-btn {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            border: none;
            border-radius: 9px;
            padding: 11px 20px;
            font-family: var(--font-display);
            font-weight: 600;
            font-size: 14px;
            cursor: pointer;
            text-decoration: none;
        }

        .r-btn .material-symbols-outlined {
            font-size: 19px;
        }

        .r-btn-azul {
            background: var(--primary);
            color: var(--on-primary);
        }

        .r-btn-azul:hover {
            background: var(--primary-dim);
        }

        .r-btn-pdf {
            background: var(--btn-navy);
            color: #fff;
        }

        .r-btn-pdf:hover {
            background: var(--gold-deep);
        }

        .r-resumo {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 14px;
            margin-bottom: 22px;
        }

        .r-stat {
            background: var(--surface-container-lowest);
            border: 1px solid var(--surface-container);
            border-left: 4px solid var(--primary);
            border-radius: 12px;
            padding: 18px;
        }

        .r-stat .rotulo {
            font-size: 13px;
            color: var(--on-surface-variant);
            font-weight: 500;
        }

        .r-stat .valor {
            font-family: var(--font-display);
            font-size: 32px;
            font-weight: 800;
            margin-top: 6px;
            line-height: 1;
            color: var(--on-surface);
        }

        .r-stat.is-submetido {
            border-left-color: var(--gold-deep);
        }

        .r-stat.is-emitido {
            border-left-color: #0f6043;
        }

        .r-stat.is-rejeitado {
            border-left-color: var(--error);
        }

        .r-graf-grupos {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
            gap: 28px;
        }

        .r-graf-titulo {
            font-family: var(--font-display);
            font-weight: 700;
            font-size: 15px;
            margin-bottom: 14px;
            color: var(--on-surface);
        }

        .r-linha {
            display: grid;
            grid-template-columns: 96px 1fr 28px;
            align-items: center;
            gap: 10px;
            margin-bottom: 10px;
        }

        .r-rotulo {
            font-size: 13px;
            color: var(--on-surface-variant);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .r-trilho {
            height: 12px;
            background: var(--surface-container-low);
            border-radius: 999px;
            overflow: hidden;
        }

        .r-barra {
            height: 100%;
            border-radius: 999px;
            transition: width 0.4s ease;
            min-width: 2px;
        }

        .r-valor-g {
            font-size: 13px;
            font-weight: 700;
            color: var(--on-surface);
            text-align: right;
        }

        .r-titulo-seccao {
            font-family: var(--font-display);
            font-weight: 700;
            font-size: 18px;
            margin-bottom: 12px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            color: var(--on-surface);
        }

        .r-titulo-seccao .contagem {
            font-size: 13px;
            font-weight: 500;
            color: var(--on-surface-variant);
        }

        .r-tabela {
            width: 100%;
            border-collapse: collapse;
            font-size: 14px;
        }

        .r-tabela thead th {
            text-align: left;
            padding: 11px 12px;
            background: var(--surface-container-low);
            color: var(--on-surface-variant);
            font-weight: 600;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.03em;
        }

        .r-tabela tbody td {
            padding: 11px 12px;
            border-bottom: 1px solid var(--surface-container);
            color: var(--on-surface);
        }

        .r-tabela tbody tr:hover {
            background: var(--surface-container-low);
        }

        .r-vazio {
            text-align: center;
            padding: 40px 20px;
            color: var(--on-surface-variant);
        }

        .r-vazio .material-symbols-outlined {
            font-size: 40px;
            color: var(--outline-variant);
        }
    </style>
</head>

<body>

    <header class="app-header">
        <div class="logo-area">
            <button class="menu-button" id="menuToggle"><span class="material-symbols-outlined">menu</span></button>
            <h1 class="logo-title">SGCE</h1>
        </div>
        <div class="user-area">
            <span class="user-name">Olá, <?php echo escape($user->data()->nome); ?></span>
            <a href="../../logout.php" class="logout-button" style="text-decoration:none;">
                <span class="material-symbols-outlined">logout</span> Sair
            </a>
        </div>
    </header>

    <aside class="sidebar" id="sidebar">
        <nav class="nav-menu">
            <a class="nav-link" href="home-coordenador.php">
                <span class="material-symbols-outlined">dashboard</span><span class="nav-text">Dashboard</span>
            </a>
            <a class="nav-link" href="lista-pedido.php">
                <span class="material-symbols-outlined">description</span><span class="nav-text">Pedidos</span>
            </a>
            <a class="nav-link" href="estudantes.php">
                <span class="material-symbols-outlined">group</span><span class="nav-text">Estudantes</span>
            </a>
            <a class="nav-link active" href="relatorios.php">
                <span class="material-symbols-outlined">summarize</span><span class="nav-text">Relatórios</span>
            </a>
        </nav>
        <div class="sidebar-footer">
            <div class="sidebar-divider"></div>
            <a class="nav-link" href="../configuracoes/configuracoes.php">
                <span class="material-symbols-outlined">settings</span><span class="nav-text">Configurações</span>
            </a>
            <a class="nav-link" href="../configuracoes/suporte.php">
                <span class="material-symbols-outlined">help</span><span class="nav-text">Suporte</span>
            </a>
        </div>
    </aside>

    <main class="main-content">
        <div class="main-container">
            <div class="section-header">
                <div>
                    <h2 class="gold-underline section-title">Relatórios</h2>
                    <p style="color:var(--on-surface-variant); margin-top:10px; font-size:14px;">Filtre os pedidos de estágio e exporte o relatório em PDF.</p>
                </div>
            </div>

            <div style="max-width:1152px; margin:0 auto;">

                <!-- filtros -->
                <form method="get" action="relatorios.php" class="r-card">
                    <div class="r-filtros-grid">
                        <div class="r-campo">
                            <label for="periodo">Período</label>
                            <select name="periodo" id="periodo">
                                <?php foreach ($rotuloPeriodo as $valor => $texto) : ?>
                                    <option value="<?php echo $valor; ?>" <?php echo ($filtros_raw['periodo'] === $valor) ? 'selected' : ''; ?>><?php echo $texto; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="r-campo">
                            <label for="curso">Curso</label>
                            <select name="curso" id="curso">
                                <option value="">Todos os cursos</option>
                                <?php foreach ($cursos as $c) : ?>
                                    <option value="<?php echo escape($c); ?>" <?php echo ($filtros_raw['curso'] === $c) ? 'selected' : ''; ?>><?php echo escape($c); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="r-campo">
                            <label for="tipo_estagio">Tipo de estágio</label>
                            <select name="tipo_estagio" id="tipo_estagio">
                                <option value="">Todos os tipos</option>
                                <?php foreach ($rotuloTipo as $valor => $texto) : ?>
                                    <option value="<?php echo $valor; ?>" <?php echo ($filtros_raw['tipo_estagio'] === $valor) ? 'selected' : ''; ?>><?php echo $texto; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="r-campo">
                            <label for="estado">Estado</label>
                            <select name="estado" id="estado">
                                <option value="">Todos os estados</option>
                                <?php foreach ($rotuloEstado as $valor => $texto) : ?>
                                    <option value="<?php echo $valor; ?>" <?php echo ($filtros_raw['estado'] === $valor) ? 'selected' : ''; ?>><?php echo $texto; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="r-acoes">
                        <button type="submit" class="r-btn r-btn-azul">
                            <span class="material-symbols-outlined">filter_alt</span> Aplicar filtros
                        </button>
                        <a href="gerar-relatorio.php?<?php echo escape($queryPdf); ?>" class="r-btn r-btn-pdf">
                            <span class="material-symbols-outlined">picture_as_pdf</span> Baixar PDF
                        </a>
                    </div>
                </form>

                <!-- resumo -->
                <div class="r-resumo">
                    <div class="r-stat">
                        <div class="rotulo">Total de pedidos</div>
                        <div class="valor"><?php echo $stats['total']; ?></div>
                    </div>
                    <div class="r-stat is-submetido">
                        <div class="rotulo">Submetidos</div>
                        <div class="valor"><?php echo $stats['por_estado']['submetido']; ?></div>
                    </div>
                    <div class="r-stat is-emitido">
                        <div class="rotulo">Emitidos</div>
                        <div class="valor"><?php echo $stats['por_estado']['emitido']; ?></div>
                    </div>
                    <div class="r-stat is-rejeitado">
                        <div class="rotulo">Rejeitados</div>
                        <div class="valor"><?php echo $stats['por_estado']['rejeitado']; ?></div>
                    </div>
                </div>

                <!-- graficos de distribuicao -->
                <div class="r-card">
                    <div class="r-graf-grupos">
                        <div>
                            <div class="r-graf-titulo">Por estado</div>
                            <?php foreach ($grafEstado as $b) : $pct = round(($b[1] / $maxEstado) * 100); ?>
                                <div class="r-linha">
                                    <span class="r-rotulo"><?php echo $b[0]; ?></span>
                                    <div class="r-trilho">
                                        <div class="r-barra" style="width:<?php echo $pct; ?>%; background:<?php echo $b[2]; ?>;"></div>
                                    </div>
                                    <span class="r-valor-g"><?php echo $b[1]; ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <div>
                            <div class="r-graf-titulo">Por tipo de estágio</div>
                            <?php foreach ($grafTipo as $b) : $pct = round(($b[1] / $maxTipo) * 100); ?>
                                <div class="r-linha">
                                    <span class="r-rotulo"><?php echo $b[0]; ?></span>
                                    <div class="r-trilho">
                                        <div class="r-barra" style="width:<?php echo $pct; ?>%; background:<?php echo $b[2]; ?>;"></div>
                                    </div>
                                    <span class="r-valor-g"><?php echo $b[1]; ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <?php if (!empty($stats['por_curso'])) : ?>
                            <div>
                                <div class="r-graf-titulo">Por curso</div>
                                <?php foreach ($stats['por_curso'] as $nomeCurso => $qtd) : $pct = round(($qtd / $maxCurso) * 100); ?>
                                    <div class="r-linha">
                                        <span class="r-rotulo"><?php echo escape($nomeCurso); ?></span>
                                        <div class="r-trilho">
                                            <div class="r-barra" style="width:<?php echo $pct; ?>%; background:var(--primary);"></div>
                                        </div>
                                        <span class="r-valor-g"><?php echo $qtd; ?></span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- pre-visualizacao -->
                <div class="r-card">
                    <div class="r-titulo-seccao">
                        <span>Pré-visualização</span>
                        <span class="contagem"><?php echo count($linhas); ?> registo(s) · <?php echo $rotuloPeriodo[$filtros_raw['periodo']] ?? 'Período'; ?></span>
                    </div>

                    <?php if (empty($linhas)) : ?>
                        <div class="r-vazio">
                            <span class="material-symbols-outlined">search_off</span>
                            <p>Nenhum pedido corresponde aos filtros escolhidos.</p>
                        </div>
                    <?php else : ?>
                        <div style="overflow-x:auto;">
                            <table class="r-tabela">
                                <thead>
                                    <tr>
                                        <th>Id</th>
                                        <th>Estudante</th>
                                        <th>Curso</th>
                                        <th>Empresa</th>
                                        <th>Tipo</th>
                                        <th>Estado</th>
                                        <th>Submetido</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($linhaPagina as $linha) : ?>
                                        <tr>
                                            <td><?php echo (int) $linha['id']; ?></td>
                                            <td><?php echo escape($linha['nome']); ?></td>
                                            <td><?php echo escape($linha['curso']); ?></td>
                                            <td><?php echo escape($linha['empresa']); ?></td>
                                            <td><?php echo escape($rotuloTipo[$linha['tipo_estagio']] ?? $linha['tipo_estagio']); ?></td>
                                            <td><span class="status-badge status-<?php echo escape($linha['estado']); ?>"><?php echo escape($rotuloEstado[$linha['estado']] ?? $linha['estado']); ?></span></td>
                                            <td><?php echo $linha['created_at'] ? date('d/m/Y', strtotime($linha['created_at'])) : '—'; ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                            <?php if ($totalPaginas > 1) : ?>
                                <div class="paginacao">
                                    <?php if ($pagina > 1) : ?>
                                        <a class="pag-btn" href="?<?php echo $queryBase; ?>pagina=<?php echo $pagina - 1; ?>">
                                            <span class="material-symbols-outlined">chevron_left</span> Anterior
                                        </a>
                                    <?php else : ?>
                                        <span class="pag-btn desativado"><span class="material-symbols-outlined">chevron_left</span> Anterior</span>
                                    <?php endif; ?>

                                    <span class="pag-info">Página <?php echo $pagina; ?> de <?php echo $totalPaginas; ?> · <?php echo $totalLinhas; ?> registo(s)</span>

                                    <?php if ($pagina < $totalPaginas) : ?>
                                        <a class="pag-btn" href="?<?php echo $queryBase; ?>pagina=<?php echo $pagina + 1; ?>">
                                            Seguinte <span class="material-symbols-outlined">chevron_right</span>
                                        </a>
                                    <?php else : ?>
                                        <span class="pag-btn desativado">Seguinte <span class="material-symbols-outlined">chevron_right</span></span>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>

            </div>
        </div>

        <footer class="app-footer">
            <div class="footer-content">
                <div class="copyright">© 2026 SGCE — Sistema de Gestão de Credenciais de Estágio.</div>
                <nav class="footer-links">
                    <a href="#">Privacidade</a>
                    <a href="#">Termos</a>
                </nav>
            </div>
        </footer>
    </main>

    <script>
        const menuToggle = document.getElementById('menuToggle');
        const sidebar = document.getElementById('sidebar');
        if (menuToggle && sidebar) {
            menuToggle.addEventListener('click', function() {
                sidebar.classList.toggle('open');
            });
        }
    </script>
</body>

</html>