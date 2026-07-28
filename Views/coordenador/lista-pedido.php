<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
require_once '../../core/init.php';

$user = new User();

if (!$user->isLoggedIn() || !$user->hasPermission('coordenador')) {
    Redirect::to('../../login.php');
}

$filtros = [];
if (!empty($_GET['estado'])) $filtros['estado'] = $_GET['estado'];
if (!empty($_GET['curso'])) $filtros['curso'] = $_GET['curso'];
$ordenacao = isset($_GET['ordenacao']) ? $_GET['ordenacao'] : 'recente';

$pedidos = Pedido::listar($filtros, $ordenacao);
$cursos = Pedido::listarCursos();

$flash = mostrarFlash();
//paginacao
$porPagina    = 10;
$totalLinhas  = count($pedidos);
$totalPaginas = max(1, (int) ceil($totalLinhas / $porPagina));

$pagina = isset($_GET['pagina']) ? (int) $_GET['pagina'] : 1;
if ($pagina < 1) $pagina = 1;
if ($pagina > $totalPaginas) $pagina = $totalPaginas;

$inicio        = ($pagina - 1) * $porPagina;
$pedidosPagina = array_slice($pedidos, $inicio, $porPagina);

// mantem os filtros no link de paginacao
$params = $_GET;
unset($params['pagina']);
$queryBase = http_build_query($params);
$queryBase = $queryBase ? $queryBase . '&' : '';
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0" name="viewport" />
    <title>Lista de Pedidos - SGCE</title>
    <link href="https://fonts.googleapis.com/css2?family=Public+Sans:wght@400;500;600;700;800;900&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,400..700,0..1,0&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="css/home.css">
    <link rel="stylesheet" href="css/lista.css">
</head>

<body>

    <header class="app-header">
        <div class="logo-area">
            <button class="menu-button" id="menuToggle">
                <span class="material-symbols-outlined">menu</span>
            </button>
            <h1 class="logo-title">SGCE</h1>
        </div>
        <div class="user-area">
            <div class="user-name">Olá, <?php echo escape($user->data()->nome); ?></div>
            <a href="../../logout.php" class="logout-button" style="text-decoration: none;">
                <span class="material-symbols-outlined">logout</span>
                Sair
            </a>
        </div>
    </header>

    <aside class="sidebar" id="sidebar">
        <nav class="nav-menu">
            <a class="nav-link" href="home-coordenador.php">
                <span class="material-symbols-outlined">dashboard</span>
                <span class="nav-text">Dashboard</span>
            </a>
            <a class="nav-link active" href="lista-pedido.php">
                <span class="material-symbols-outlined">list_alt</span>
                <span class="nav-text">Pedidos</span>
            </a>
            <a class="nav-link" href="estudantes.php">
                <span class="material-symbols-outlined">group</span><span class="nav-text">Estudantes</span>
            </a>
            <a class="nav-link" href="relatorios.php">
                <span class="material-symbols-outlined">summarize</span>
                <span class="nav-text">Relatórios</span>
            </a>
        </nav>
        <div class="sidebar-footer">
            <div class="sidebar-divider"></div>
            <a class="nav-link" href="../configuracoes/configuracoes.php">
                <span class="material-symbols-outlined">settings</span>
                <span class="nav-text">Configurações</span>
            </a>
            <a class="nav-link" href="../configuracoes/suporte.php">
                <span class="material-symbols-outlined">contact_support</span>
                <span class="nav-text">Suporte</span>
            </a>
        </div>
    </aside>

    <div class="main-content">
        <main class="main-container">
            <?php if (isset($flash['sucesso'])) : ?>
                <div style="background:#e1f2ea;color:#0f6043;border:1px solid #86efac;border-radius:8px;padding:12px 16px;margin:16px 0;font-size:14px;">
                    <?php echo escape($flash['sucesso']); ?>
                </div>
            <?php endif; ?>
            <?php if (isset($flash['erro'])) : ?>
                <div style="background:#fbe1e1;color:#a30f0f;border:1px solid #fca5a5;border-radius:8px;padding:12px 16px;margin:16px 0;font-size:14px;">
                    <?php echo $flash['erro']; ?>
                </div>
            <?php endif; ?>

            <div class="section-header">
                <div>
                    <h1 class="section-title">Lista de Pedidos</h1>
                    <p class="gold-underline" style="margin-top:8px;color:var(--text-muted);">Visualize e gerencie todos os pedidos de credencial submetidos pelos estudantes.</p>
                </div>
            </div>

            <form method="GET" class="filtros-form" action="lista-pedido.php">
                <div class="field-group">
                    <label>Estado</label>
                    <select name="estado" class="input-field">
                        <option value="">Todos</option>
                        <option value="submetido" <?php echo (isset($_GET['estado']) && $_GET['estado'] == 'submetido') ? 'selected' : ''; ?>>Submetido</option>
                        <option value="emitido" <?php echo (isset($_GET['estado']) && $_GET['estado'] == 'emitido') ? 'selected' : ''; ?>>Emitido</option>
                        <option value="rejeitado" <?php echo (isset($_GET['estado']) && $_GET['estado'] == 'rejeitado') ? 'selected' : ''; ?>>Rejeitado</option>
                    </select>
                </div>

                <div class="field-group">
                    <label>Curso</label>
                    <select name="curso" class="input-field">
                        <option value="">Todos os cursos</option>
                        <?php foreach ($cursos as $c) : ?>
                            <option value="<?php echo $c; ?>" <?php echo (isset($_GET['curso']) && $_GET['curso'] == $c) ? 'selected' : ''; ?>><?php echo $c; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="field-group">
                    <label>Ordenar</label>
                    <select name="ordenacao" class="input-field">
                        <option value="recente" <?php echo (!isset($_GET['ordenacao']) || $_GET['ordenacao'] == 'recente') ? 'selected' : ''; ?>>Mais recente</option>
                        <option value="antigo" <?php echo (isset($_GET['ordenacao']) && $_GET['ordenacao'] == 'antigo') ? 'selected' : ''; ?>>Mais antigo</option>
                        <option value="estudante_asc" <?php echo (isset($_GET['ordenacao']) && $_GET['ordenacao'] == 'estudante_asc') ? 'selected' : ''; ?>>Estudante (A-Z)</option>
                        <option value="empresa_asc" <?php echo (isset($_GET['ordenacao']) && $_GET['ordenacao'] == 'empresa_asc') ? 'selected' : ''; ?>>Empresa (A-Z)</option>
                    </select>
                </div>

                <div class="filtro-acoes">
                    <button type="submit" class="btn-primario">
                        <span class="material-symbols-outlined">filter_list</span>
                        Filtrar
                    </button>
                    <a href="lista-pedido.php" class="btn-secundario">Limpar</a>
                </div>
            </form>

            <div class="table-wrapper">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Estudante</th>
                            <th>Empresa</th>
                            <th>Cargo / Área</th>
                            <th>Tipo de Estágio</th>
                            <th>Data de Submissão</th>
                            <th>Estado</th>
                            <th style="text-align: right;">Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($pedidosPagina) > 0) : ?>
                            <?php foreach ($pedidosPagina as $pedido) : ?>
                                <?php
                                $nome = $pedido['nome'];
                                $iniciais = preg_replace('/[^A-Z]/', '', mb_strtoupper($nome));
                                $iniciais = substr($iniciais, 0, 2);
                                if (empty($iniciais)) $iniciais = mb_substr($nome, 0, 2);
                                $letra = strtoupper(substr($pedido['nome'], 0, 1));
                                $avatarClass = in_array($letra, range('A', 'M')) ? 'avatar-primary' : 'avatar-secondary';
                                $dataFormatada = !empty($pedido['created_at']) ? date('d/m/Y', strtotime($pedido['created_at'])) : '---';
                                $estadoLower = strtolower($pedido['estado']);
                                $statusTexto = ucfirst($pedido['estado']);
                                if ($estadoLower == 'submetido') $statusClass = 'status-pending';
                                elseif ($estadoLower == 'rejeitado') $statusClass = 'status-review';
                                elseif ($estadoLower == 'emitido') $statusClass = 'status-completed';
                                else $statusClass = 'status-pending';
                                ?>
                                <tr>
                                    <td>
                                        <div style="display: flex; align-items: center; gap: 0.75rem;">
                                            <div class="avatar <?php echo $avatarClass; ?>"><?php echo htmlspecialchars($iniciais); ?></div>
                                            <div style="font-weight: 600; color: var(--text-strong);"><?php echo htmlspecialchars($pedido['nome']); ?></div>
                                        </div>
                                    </td>
                                    <td style="font-weight: 500; color: var(--text-strong);"><?php echo htmlspecialchars($pedido['empresa']); ?></td>
                                    <td><?php echo htmlspecialchars($pedido['cargo']); ?></td>
                                    <td><?php echo escape(Pedido::rotuloTipo($pedido['tipo_estagio'])); ?></td>
                                    <td><?php echo $dataFormatada; ?></td>
                                    <td><span class="status-badge <?php echo $statusClass; ?>"><?php echo $statusTexto; ?></span></td>
                                    <td style="text-align: right;">
                                        <div class="action-buttons-group">
                                            <a href="ver-pedido.php?id=<?php echo $pedido['id']; ?>" class="icon-btn view" title="Ver Detalhes">
                                                <span class="material-symbols-outlined">visibility</span>
                                            </a>
                                            <?php if ($pedido['estado'] == 'submetido') : ?>
                                                <a href="rejeitar-pedido.php?id=<?php echo $pedido['id']; ?>" class="icon-btn reject" title="Rejeitar">
                                                    <span class="material-symbols-outlined">cancel</span>
                                                </a>
                                                <a href="emitir-pedido.php?id=<?php echo $pedido['id']; ?>" class="icon-btn approve" title="Emitir">
                                                    <span class="material-symbols-outlined">task_alt</span>
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else : ?>
                            <tr>
                                <td colspan="7" style="text-align: center; padding: 3rem;">
                                    <span class="material-symbols-outlined" style="font-size: 3rem; color: var(--text-muted);">inbox</span>
                                    <p style="margin-top: 1rem; color: var(--text-muted);">Ainda não existem pedidos registados.</p>
                                </td>
                            </tr>
                        <?php endif; ?>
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
                <div class="table-footer">
                    <span>A exibir <?php echo count($pedidosPagina); ?> de <?php echo $totalLinhas; ?> pedido(s)</span>
                </div>
            </div>

            <div class="info-box">
                <span class="material-symbols-outlined" style="color: var(--blue-primary); font-size: 1.5rem;">info</span>
                <div>
                    <h4 style="font-weight: 700; font-size: 0.875rem; color: var(--text-strong);">Diretrizes da FET</h4>
                    <p style="font-size: 0.875rem; color: var(--text-muted); margin-top: 0.25rem; line-height: 1.5;">
                        Certifique-se de que toda a documentação da empresa foi validada antes de emitir o termo final. Pedidos pendentes há mais de 5 dias úteis devem ser priorizados.
                    </p>
                </div>
            </div>
        </main>

        <footer class="app-footer">
            <div class="footer-content">
                <div class="copyright">© 2026 SGCE — Sistema de Gestão de Credenciais de Estágio. Todos os direitos reservados.</div>
                <nav class="footer-links">
                    <a href="#">Privacidade</a>
                    <a href="#">Termos</a>
                </nav>
            </div>
        </footer>
    </div>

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