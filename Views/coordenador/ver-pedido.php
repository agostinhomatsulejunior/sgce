<?php
require_once '../../core/init.php';

$user = new User();

if (!$user->isLoggedIn() || !$user->hasPermission('coordenador')) {
    Redirect::to('../../login.php');
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    Redirect::to(404);
}

$pedido = Pedido::obter($id);
if (!$pedido) {
    Redirect::to(404);
}

$data_emissao = date('d/m/Y');
$statusText = ucfirst($pedido['estado']);
$statusDotClass = '';
if ($pedido['estado'] == 'submetido') $statusDotClass = 'background-color: var(--error-container);';
elseif ($pedido['estado'] == 'emitido') $statusDotClass = 'background-color: #10b981;';
elseif ($pedido['estado'] == 'rejeitado') $statusDotClass = 'background-color: var(--error);';

//tratamenti do genero
$trat = ($pedido['genero'] === 'F') ? 'a Srª' : 'o Sr';
$portador = ($pedido['genero'] === 'F') ? 'portadora' : 'portador';
$filho = ($pedido['genero'] === 'F') ? 'filha' : 'filho';

//data de emissao do bi
$meses = array(
    1 => 'Janeiro', 'Fevereiro', 'Março', 'Abril', 'Maio', 'Junho',
    'Julho', 'Agosto', 'Setembro', 'Outubro', 'Novembro', 'Dezembro'
);
$biExtenso = '-';
if (!empty($pedido['bi_data'])) {
    $b = strtotime($pedido['bi_data']);
    $biExtenso = date('d', $b) . ' de ' . $meses[(int) date('n', $ts)] . ' de ' . date('Y', $ts);
}

//data da credencial
$ts = time();
$dataExtenso = 'Maputo, aos ' . date('d', $ts) . ' de ' . $meses[(int) date('n', $ts)] . ' de ' . date('Y', $ts);

//duracao do estagio/trabalho,para recolha de dados
$palavraDuracao = ($pedido['tipo_estagio'] === 'recolha_dados') ? 'do trabalho' : 'do estágio';
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0" name="viewport" />
    <title>Ver Pedido - SGCE</title>
    <link href="https://fonts.googleapis.com/css2?family=Public+Sans:wght@400;500;600;700;800;900&amp;family=Inter:wght@300;400;500;600;700&amp;display=swap" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="css/home.css">
    <link rel="stylesheet" href="css/ver-pedido.css">
</head>

<body>

    <header class="app-header">
        <div class="logo-area">
            <button class="menu-button" id="menuToggle">
                <span class="material-symbols-outlined">menu</span>
            </button>
            <span class="logo-title">SGCE</span>
        </div>
        <div class="user-area">
            <div class="user-name">Olá, <?php echo escape($user->data()->nome); ?></div>
            <a href="../../logout.php" class="logout-button" style="text-decoration: none;">
                <span class="material-symbols-outlined">logout</span>
                Sair
            </a>
        </div>
    </header>

    <aside class="sidebar">
        <nav class="nav-menu">
            <a class="nav-link" href="home-coordenador.php">
                <span class="material-symbols-outlined">dashboard</span>
                Dashboard
            </a>
            <a class="nav-link active" href="lista-pedido.php">
                <span class="material-symbols-outlined">description</span>
                Pedidos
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
                Configurações
            </a>
            <a class="nav-link" href="../configuracoes/suporte.php">
                <span class="material-symbols-outlined">help</span>
                Suporte
            </a>
        </div>
    </aside>

    <div class="main-content">
        <main class="main-contentainer">
            <div class="content-wrapper">
                <div class="two-columns">
                    <div class="left-column">
                        <h1 class="gold-underline page-title">Detalhes do Pedido</h1>
                        <div class="info-card">
                            <div class="info-grid">
                                <div class="info-field">
                                    <span class="info-label">Estudante</span>
                                    <span class="info-value"><?php echo htmlspecialchars($pedido['nome']); ?></span>
                                </div>
                                <div class="info-field">
                                    <span class="info-label">Matrícula</span>
                                    <span class="info-value"><?php echo htmlspecialchars($pedido['cod_estudante']); ?></span>
                                </div>
                                <div class="info-field" style="grid-column: span 2;">
                                    <span class="info-label">Curso</span>
                                    <span class="info-value"><?php echo htmlspecialchars($pedido['curso']); ?> (<?php echo $pedido['ano_academico']; ?>º ano)</span>
                                </div>
                                <div class="info-field">
                                    <span class="info-label">Empresa</span>
                                    <span class="info-value"><?php echo htmlspecialchars($pedido['empresa']); ?></span>
                                </div>
                                <div class="info-field">
                                    <span class="info-label">Duração</span>
                                    <span class="info-value"><?php echo htmlspecialchars($pedido['duracao']); ?></span>
                                </div>
                                <div class="info-field">
                                    <span class="info-label">Tipo</span>
                                    <span class="info-value"><?php echo escape(Pedido::rotuloTipo($pedido['tipo_estagio'])); ?></span>
                                </div>
                                <div class="info-field">
                                    <span class="info-label">Estado</span>
                                    <div class="status-indicator">
                                        <span class="status-dot" style="<?php echo $statusDotClass; ?>"></span>
                                        <span class="info-value"><?php echo $statusText; ?></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="right-column">
                        <div class="actions-card">
                            <h3 class="actions-title">
                                <span class="material-symbols-outlined">settings</span>
                                Ações Disponíveis
                            </h3>

                            <?php if ($pedido['estado'] == 'submetido') : ?>
                                <a href="emitir-pedido.php?id=<?php echo (int) $pedido['id']; ?>" class="btn-primary">
                                    <span class="material-symbols-outlined">check_circle</span>
                                    Emitir Credencial
                                </a>
                                <a href="rejeitar-pedido.php?id=<?php echo (int) $pedido['id']; ?>" class="btn-outline-danger">
                                    <span class="material-symbols-outlined">cancel</span>
                                    Rejeitar Pedido
                                </a>

                            <?php elseif ($pedido['estado'] == 'emitido') : ?>
                                <div class="aviso-accoes aviso-ok">
                                    <span class="material-symbols-outlined">task_alt</span>
                                    <div>
                                        <strong>Credencial emitida</strong>
                                        <p>Não há ações disponíveis para este pedido.</p>
                                    </div>
                                </div>
                                <a href="gerar-credencial.php?id=<?php echo (int) $pedido['id']; ?>" class="btn-primary">
                                    <span class="material-symbols-outlined">print</span>
                                    Imprimir Credencial
                                </a>

                            <?php else : ?>
                                <div class="aviso-accoes aviso-erro">
                                    <span class="material-symbols-outlined">cancel</span>
                                    <div>
                                        <strong>Pedido rejeitado</strong>
                                        <p>Não há ações disponíveis para este pedido.</p>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <a href="lista-pedido.php" class="btn-voltar">
                                <span class="material-symbols-outlined">arrow_back</span>
                                Voltar
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <section class="preview-section">
                <div class="preview-header">
                    <h2 class="preview-title">Pré-visualização da Credencial</h2>
                    <div class="preview-divider"></div>
                </div>
                <div class="credential-card">
                    <div class="credential-content" style="font-family:'Times New Roman',Times,serif; font-size:12pt; line-height:1.5;">

                        <!-- cabecalho institucional -->
                        <div style="display:flex; align-items:center; justify-content:space-between; gap:0.4cm;">
                            <img src="../../img/logo-upm.png" alt="UP Maputo" style="width:2.77cm; height:1.83cm; object-fit:contain;">
                            <div style="width:7.87cm; height:0.91cm; display:flex; align-items:center; justify-content:center; font-weight:bold; font-size:14pt;">Direcção</div>
                            <img src="../../img/logo-fet.png" alt="FET" style="width:6.25cm; height:1.15cm; object-fit:contain;">
                        </div>
                        <div style="width:100%; height:0.03cm; background:#000; box-shadow:0 1px 2px rgba(0,0,0,0.45); margin:0.15cm 0 0;"></div>
                        <div style="font-size:8pt; text-align:center; margin-top:2px;">
                            Campus de Lhanguene, Av. de Trabalho 2482, Tel: (+258) 822414880/860628899, Maputo - Moçambique
                        </div>

                        <!-- destinatario -->
                        <div style="margin:1.2cm 0 1cm;">
                            <strong>À</strong><br>
                            <strong><?php echo strtoupper(escape($pedido['empresa'])); ?></strong>
                        </div>

                        <div style="text-align:center; font-weight:bold; font-size:14pt; margin:1cm 0;">CREDENCIAL</div>

                        <div style="text-align:justify;">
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

                            <p style="margin-top:0.5cm;">Mais se informa que a duração <?php echo $palavraDuracao; ?> será de <strong><?php echo escape($pedido['duracao']); ?></strong>.</p>
                        </div>

                        <p style="margin-top:1.2cm; text-align:center;"><?php echo $dataExtenso; ?></p>

                        <div style="margin-top:1.6cm; text-align:center;">
                            <p>O Chefe de Repartição de Práticas Técnico-Profissionais</p>
                            <br><br>
                            <p>_________________________________</p>
                            <p><strong>Dr. Justino António Moiane</strong></p>
                        </div>
                    </div>
            </section>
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