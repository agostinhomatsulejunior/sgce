<?php
ini_set('display_erros', 1);
error_reporting(E_ALL);
require_once '../../core/init.php';

$user = new User();

if (!$user->isLoggedIn() || !$user->hasPermission('coordenador')) {
    Redirect::to('../../login.php');
}

$contagens = Pedido::contarPorEstado();
$submetidos = $contagens['submetido'] ?? 0;
$rejeitados = $contagens['rejeitado'] ?? 0;
$emitidos = $contagens['emitido'] ?? 0;

// atividades recentes = ultimos pedidos (Pedido::listar ja vem ordenado do mais recente)
$atividades = array_slice(Pedido::listar(), 0, 4);
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Painel do Coordenador - SGCE</title>
    <link href="https://fonts.googleapis.com/css2?family=Public+Sans:wght@400;500;600;700;800;900&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,400..700,0..1,0&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/home.css">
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
            <a class="nav-link active" href="home-coordenador.php">
                <span class="material-symbols-outlined" style="font-variation-settings: 'FILL' 1;">dashboard</span>
                <span class="nav-text">Dashboard</span>
            </a>
            <a class="nav-link" href="lista-pedido.php">
                <span class="material-symbols-outlined">description</span>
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
            <section>
                <div class="section-header">
                    <div>
                        <h2 class="section-title">Painel do Coordenador</h2>
                        <p class="gold-underline" style="margin-top: 8px; color: var(--on-surface-variant);">Gerencie os pedidos de credencial de estágio, acompanhe os estados e emita documentos.</p>
                    </div>
                    <div class="button-group">
                        <a href="lista-pedido.php" class="primary-button" style="text-decoration: none;">
                            <span class="material-symbols-outlined">visibility</span>
                            Ver Pedidos
                        </a>
                    </div>
                </div>

                <div class="cards-grid">
                    <div class="stat-card">
                        <div class="card-header">
                            <div class="card-icon">
                                <span class="material-symbols-outlined">assignment</span>
                            </div>
                            <span class="card-badge">Mês Atual</span>
                        </div>
                        <p class="card-label">Pedidos Submetidos</p>
                        <h3 class="card-value"><?php echo $submetidos; ?></h3>
                        <div class="trend-up">
                            <span class="material-symbols-outlined">trending_up</span>
                            <span>Aguardando análise</span>
                        </div>
                    </div>

                    <div class="stat-card error-card">
                        <div class="card-header">
                            <div class="card-icon bg-error-container text-on-error-container">
                                <span class="material-symbols-outlined">block</span>
                            </div>
                            <span class="card-badge">Revisão</span>
                        </div>
                        <p class="card-label">Pedidos Rejeitados</p>
                        <h3 class="card-value"><?php echo $rejeitados; ?></h3>
                        <div class="trend-error">
                            <span class="material-symbols-outlined">report</span>
                            <span>Correções pendentes</span>
                        </div>
                    </div>

                    <div class="stat-card success-card">
                        <div class="card-header">
                            <div class="card-icon bg-emerald-100 text-emerald-700">
                                <span class="material-symbols-outlined">verified</span>
                            </div>
                            <span class="card-badge">Finalizado</span>
                        </div>
                        <p class="card-label">Pedidos Emitidos</p>
                        <h3 class="card-value"><?php echo $emitidos; ?></h3>
                        <div class="trend-up">
                            <span class="material-symbols-outlined">done_all</span>
                            <span>Credenciais emitidas</span>
                        </div>
                    </div>
                </div>
            </section>

            <div class="middle-grid">
                <div class="recent-activities">
                    <div class="section-header-inline">
                        <h3 class="section-subtitle">Atividades Recentes</h3>
                        <a href="lista-pedido.php" class="link-button" style="text-decoration: none;">Ver tudo</a>
                    </div>
                    <div class="activity-list">
                        <?php if (empty($atividades)) : ?>
                            <div class="activity-item bg-surface-container-lowest rounded-t-xl rounded-b-xl">
                                <div class="activity-left">
                                    <div class="activity-details">
                                        <p>Sem atividades recentes</p>
                                        <small>Ainda não há pedidos submetidos.</small>
                                    </div>
                                </div>
                            </div>
                        <?php else : ?>
                            <?php
                            $rotEstado = array('submetido' => 'Submetido', 'emitido' => 'Emitido', 'rejeitado' => 'Rejeitado');
                            $totalAtiv = count($atividades);
                            foreach ($atividades as $i => $a) :
                                $classe = 'activity-item ' . (($i % 2 === 0) ? 'bg-surface-container-lowest' : 'bg-surface-container-low');
                                if ($i === 0) {
                                    $classe .= ' rounded-t-xl';
                                }
                                if ($i === $totalAtiv - 1) {
                                    $classe .= ' rounded-b-xl';
                                }

                                $ts  = strtotime($a['created_at']);
                                $dia = date('Y-m-d', $ts);
                                if ($dia === date('Y-m-d')) {
                                    $quando = date('H:i', $ts);
                                } elseif ($dia === date('Y-m-d', strtotime('-1 day'))) {
                                    $quando = 'Ontem';
                                } else {
                                    $quando = date('d/m', $ts);
                                }
                            ?>
                                <div class="<?php echo $classe; ?>">
                                    <div class="activity-left">
                                        <div class="activity-time"><?php echo $quando; ?></div>
                                        <div class="activity-details">
                                            <p><?php echo escape($a['nome']); ?></p>
                                            <small><?php echo escape($a['empresa']); ?></small>
                                        </div>
                                    </div>
                                    <span class="status-badge status-<?php echo escape($a['estado']); ?>"><?php echo escape(mb_strtoupper($rotEstado[$a['estado']] ?? $a['estado'])); ?></span>
                                </div>
                            <?php endforeach; ?>

                        <?php endif; ?>
                    </div>
                </div>


                <div class="quick-resources">
                    <h3 class="section-subtitle" style="padding-left: 8px;">Recursos Rápidos</h3>
                    <div class="resources-card">
                        <div class="resource-item">
                            <span class="material-symbols-outlined resource-icon">analytics</span>
                            <div>
                                <a class="resource-title" href="relatorios.php">Relatórios</a>
                                <p class="resource-desc">Exportar métricas mensais</p>
                            </div>
                        </div>
                        <div class="resource-item">
                            <span class="material-symbols-outlined resource-icon">groups</span>
                            <div>
                                <a class="resource-title" href="estudantes.php">Alunos Ativos</a>
                                <p class="resource-desc">Base de dados cadastrados</p>
                            </div>
                        </div>
                    </div>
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