<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
require_once '../../core/init.php';

$user = new User();
if (!$user->isLoggedIn() || !$user->hasPermission('coordenador')) {
    Redirect::to('../../login.php');
}


$filtros = array(
    'curso'    => isset($_GET['curso']) ? trim($_GET['curso']) : '',
    'ano'      => isset($_GET['ano']) ? trim($_GET['ano']) : '',
    'pesquisa' => isset($_GET['pesquisa']) ? trim($_GET['pesquisa']) : '',
);

$estudantes = User::listarEstudantes($filtros);
$cursos     = Pedido::listarCursos();
$anos       = User::anosEstudantes();


//paginacao
$porPagina = 10;
$totalLinhas = count($estudantes); //troca linhas pelo array
$totalPaginas = max(1, (int) ceil($totalLinhas / $porPagina));

$pagina = isset($_GET['pagina']) ? (int) $_GET['pagina'] : 1;
if ($pagina < 1) $pagina = 1;
if ($pagina > $totalPaginas) $pagina = $totalPaginas;

$inicio = ($pagina - 1) * $porPagina;
$linhaPagina = array_slice($estudantes, $inicio, $porPagina); // so as rpimeiras 10 vao a tabela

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
    <title>Estudantes - SGCE</title>
    <link href="https://fonts.googleapis.com/css2?family=Public+Sans:wght@400;500;600;700;800;900&amp;family=Inter:wght@400;500;600&amp;display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,400..700,0..1,0&amp;display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/home.css">
    <link rel="stylesheet" href="css/estudantes.css">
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
            <a class="nav-link active" href="estudantes.php">
                <span class="material-symbols-outlined">group</span><span class="nav-text">Estudantes</span>
            </a>
            <a class="nav-link" href="relatorios.php">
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
                    <h2 class="gold-underline section-title">Estudantes</h2>
                    <p style="color:var(--on-surface-variant); margin-top:10px; font-size:14px;">Lista de estudantes registados no sistema.</p>
                </div>
            </div>

            <div style="max-width:1152px; margin:0 auto;">

                <!-- filtros -->
                <form method="get" action="estudantes.php" class="e-card">
                    <div class="e-filtros-grid">
                        <div class="e-campo">
                            <label for="curso">Curso</label>
                            <select name="curso" id="curso">
                                <option value="">Todos os cursos</option>
                                <?php foreach ($cursos as $c) : ?>
                                    <option value="<?php echo escape($c); ?>" <?php echo ($filtros['curso'] === $c) ? 'selected' : ''; ?>><?php echo escape($c); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="e-campo">
                            <label for="ano">Ano académico</label>
                            <select name="ano" id="ano">
                                <option value="">Todos os anos</option>
                                <?php foreach ($anos as $a) : ?>
                                    <option value="<?php echo escape($a); ?>" <?php echo ($filtros['ano'] === (string) $a) ? 'selected' : ''; ?>><?php echo escape($a); ?>º ano</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="e-campo">
                            <label for="pesquisa">Pesquisar</label>
                            <input type="text" name="pesquisa" id="pesquisa" value="<?php echo escape($filtros['pesquisa']); ?>" placeholder="Nome, código ou email...">
                        </div>
                    </div>
                    <div class="e-acoes">
                        <button type="submit" class="e-btn e-btn-azul">
                            <span class="material-symbols-outlined">filter_alt</span> Aplicar filtros
                        </button>
                        <a href="estudantes.php" class="e-btn e-btn-limpar">
                            <span class="material-symbols-outlined">restart_alt</span> Limpar
                        </a>
                    </div>
                </form>

                <!-- lista -->
                <div class="e-card">
                    <div class="e-titulo-seccao">
                        <span>Estudantes</span>
                        <span class="contagem"><?php echo count($estudantes); ?> estudante(s)</span>
                    </div>

                    <?php if (empty($estudantes)) : ?>
                        <div class="e-vazio">
                            <span class="material-symbols-outlined">group_off</span>
                            <p>Nenhum estudante corresponde aos filtros escolhidos.</p>
                        </div>
                    <?php else : ?>
                        <div style="overflow-x:auto;">
                            <table class="e-tabela">
                                <thead>
                                    <tr>
                                        <th>Nome</th>
                                        <th>Código</th>
                                        <th>Curso</th>
                                        <th>Ano</th>
                                        <th>Email</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($linhaPagina as $e) : ?>
                                        <tr>
                                            <td>
                                                <span class="e-avatar">
                                                    <span class="inicial"><?php echo escape(strtoupper(mb_substr($e['nome'], 0, 1))); ?></span>
                                                    <?php echo escape($e['nome']); ?>
                                                </span>
                                            </td>
                                            <td><?php echo escape($e['cod_estudante'] ?: '—'); ?></td>
                                            <td><?php echo escape($e['curso'] ?: '—'); ?></td>
                                            <td><?php echo $e['ano_academico'] ? escape($e['ano_academico']) . 'º' : '—'; ?></td>
                                            <td><?php echo escape($e['email'] ?: '—'); ?></td>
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

                                    <span class="pag-info">Página <?php echo $pagina; ?> de <?php echo $totalPaginas; ?> · <?php echo $totalLinhas; ?> estudante(s)</span>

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