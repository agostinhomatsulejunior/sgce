<?php
require_once '../../core/init.php';

$user = new User();

if (!$user->isLoggedIn()) {
    Redirect::to('../../login.php');
}

$tipo = $user->hasPermission('coordenador') ? 'coordenador' : 'estudante';
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Suporte - SGCE</title>
    <link href="https://fonts.googleapis.com/css2?family=Public+Sans:wght@400;500;600;700;800;900&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../coordenador/css/home.css">
    <link rel="stylesheet" href="css/suporte.css">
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
            <?php if ($tipo == 'estudante') : ?>
                <a class="nav-link" href="../estudante/home-estudante.php">
                    <span class="material-symbols-outlined">dashboard</span>
                    <span>Dashboard</span>
                </a>
                <a class="nav-link" href="../estudante/lista-pedido.php">
                    <span class="material-symbols-outlined">assignment</span>
                    <span>Meus Pedidos</span>
                </a>
                <a class="nav-link" href="../estudante/novo-pedido.php">
                    <span class="material-symbols-outlined">add_box</span>
                    <span>Novo Pedido</span>
                </a>
            <?php else : ?>
                <a class="nav-link" href="../coordenador/home-coordenador.php">
                    <span class="material-symbols-outlined">dashboard</span>
                    <span>Dashboard</span>
                </a>
                <a class="nav-link" href="../coordenador/lista-pedido.php">
                    <span class="material-symbols-outlined">description</span>
                    <span>Pedidos</span>
                </a>
                <a class="nav-link" href="../coordenador/estudantes.php">
                    <span class="material-symbols-outlined">group</span>
                    <span class="nav-text">Estudantes</span>
                </a>
                <a class="nav-link" href="../coordenador/relatorios.php">
                    <span class="material-symbols-outlined">summarize</span>
                    <span class="nav-text">Relatórios</span>
                </a>
            <?php endif; ?>
        </nav>
        <div class="sidebar-footer">
            <a class="nav-link" href="configuracoes.php">
                <span class="material-symbols-outlined">settings</span>
                <span>Configurações</span>
            </a>
            <a class="nav-link active" href="suporte.php">
                <span class="material-symbols-outlined">help</span>
                <span>Suporte</span>
            </a>
        </div>
    </aside>

    <div class="main-content">
        <main class="main-container">
            <div class="section-header">
                <h2 class="gold-underline section-title">Suporte e Ajuda</h2>
                <p>Estamos aqui para ajudar.</p>
            </div>

            <div class="cards-grid" style="margin-top: 2rem;">
                <div class="stat-card">
                    <div class="card-header">
                        <div class="card-icon"><span class="material-symbols-outlined">mail</span></div>
                    </div>
                    <p class="card-label">Email</p>
                    <p>suporte@sgce.gov.mz</p>
                </div>
                <div class="stat-card">
                    <div class="card-header">
                        <div class="card-icon"><span class="material-symbols-outlined">call</span></div>
                    </div>
                    <p class="card-label">Telefone</p>
                    <p>+258 84 123 4567</p>
                </div>
                <div class="stat-card">
                    <div class="card-header">
                        <div class="card-icon"><span class="material-symbols-outlined">schedule</span></div>
                    </div>
                    <p class="card-label">Horário</p>
                    <p>Segunda a Sexta, 8h – 17h</p>
                </div>
            </div>

            <h3 style="margin-top: 2rem;">Perguntas Frequentes - <?php echo ($tipo == 'estudante') ? 'Estudante' : 'Coordenador'; ?></h3>

            <?php if ($tipo == 'estudante') : ?>
                <div class="config-card">
                    <div class="config-card-header" onclick="toggleCard(this)">
                        <div class="config-card-title">
                            <div class="icon-circle"><span class="material-symbols-outlined">schedule</span></div>
                            <div><strong>Quanto tempo demora a análise do pedido?</strong></div>
                        </div>
                        <span class="material-symbols-outlined chevron-icon">expand_more</span>
                    </div>
                    <div class="config-card-content">
                        <p>A análise pode levar até 5 dias úteis, dependendo da disponibilidade do coordenador. Receberá uma notificação quando o estado for alterado.</p>
                    </div>
                </div>

                <div class="config-card">
                    <div class="config-card-header" onclick="toggleCard(this)">
                        <div class="config-card-title">
                            <div class="icon-circle"><span class="material-symbols-outlined">edit</span></div>
                            <div><strong>Posso editar um pedido depois de submetido?</strong></div>
                        </div>
                        <span class="material-symbols-outlined chevron-icon">expand_more</span>
                    </div>
                    <div class="config-card-content">
                        <p>Não, após submetido o pedido fica bloqueado para edição. Se for necessário corrigir algo, aguarde a rejeição do coordenador, que permitirá a edição.</p>
                    </div>
                </div>

                <div class="config-card">
                    <div class="config-card-header" onclick="toggleCard(this)">
                        <div class="config-card-title">
                            <div class="icon-circle"><span class="material-symbols-outlined">notifications_active</span></div>
                            <div><strong>Como sei que o meu pedido foi emitido?</strong></div>
                        </div>
                        <span class="material-symbols-outlined chevron-icon">expand_more</span>
                    </div>
                    <div class="config-card-content">
                        <p>O estado do pedido mudará para 'emitido' e receberá uma mensagem no dashboard. Além disso, poderá visualizar a credencial na página de detalhes.</p>
                    </div>
                </div>

                <div class="config-card">
                    <div class="config-card-header" onclick="toggleCard(this)">
                        <div class="config-card-title">
                            <div class="icon-circle"><span class="material-symbols-outlined">event</span></div>
                            <div><strong>Qual o prazo para levantar a credencial após emissão?</strong></div>
                        </div>
                        <span class="material-symbols-outlined chevron-icon">expand_more</span>
                    </div>
                    <div class="config-card-content">
                        <p>Após a emissão, tem 30 dias para levantar a credencial física na secretaria da faculdade.</p>
                    </div>
                </div>

                <div class="config-card">
                    <div class="config-card-header" onclick="toggleCard(this)">
                        <div class="config-card-title">
                            <div class="icon-circle"><span class="material-symbols-outlined">cancel</span></div>
                            <div><strong>É possível cancelar um pedido submetido?</strong></div>
                        </div>
                        <span class="material-symbols-outlined chevron-icon">expand_more</span>
                    </div>
                    <div class="config-card-content">
                        <p>Não é possível cancelar. Se o pedido for rejeitado, poderá editá-lo; se for emitido, o cancelamento só pode ser solicitado ao coordenador por email.</p>
                    </div>
                </div>

                <div class="config-card">
                    <div class="config-card-header" onclick="toggleCard(this)">
                        <div class="config-card-title">
                            <div class="icon-circle"><span class="material-symbols-outlined">attach_file</span></div>
                            <div><strong>Preciso anexar documentos ao pedido?</strong></div>
                        </div>
                        <span class="material-symbols-outlined chevron-icon">expand_more</span>
                    </div>
                    <div class="config-card-content">
                        <p>Sim, é necessário anexar o plano de estágio e a declaração da empresa. Consulte os modelos disponíveis no menu 'Ver Modelos'.</p>
                    </div>
                </div>

            <?php else : ?>

                <div class="config-card">
                    <div class="config-card-header" onclick="toggleCard(this)">
                        <div class="config-card-title">
                            <div class="icon-circle"><span class="material-symbols-outlined">task_alt</span></div>
                            <div><strong>Como posso emitir uma credencial?</strong></div>
                        </div>
                        <span class="material-symbols-outlined chevron-icon">expand_more</span>
                    </div>
                    <div class="config-card-content">
                        <p>Na lista de pedidos, clique no ícone de 'task_alt' ao lado do pedido submetido. O estado passará a 'emitido' e o estudante será notificado.</p>
                    </div>
                </div>

                <div class="config-card">
                    <div class="config-card-header" onclick="toggleCard(this)">
                        <div class="config-card-title">
                            <div class="icon-circle"><span class="material-symbols-outlined">cancel</span></div>
                            <div><strong>Um pedido emitido pode ser cancelado?</strong></div>
                        </div>
                        <span class="material-symbols-outlined chevron-icon">expand_more</span>
                    </div>
                    <div class="config-card-content">
                        <p>Sim, se for necessário, pode alterar manualmente o estado no banco de dados (não disponível na interface). Recomenda-se contatar o suporte técnico.</p>
                    </div>
                </div>

                <div class="config-card">
                    <div class="config-card-header" onclick="toggleCard(this)">
                        <div class="config-card-title">
                            <div class="icon-circle"><span class="material-symbols-outlined">info</span></div>
                            <div><strong>Existe limite de pedidos pendentes por estudante?</strong></div>
                        </div>
                        <span class="material-symbols-outlined chevron-icon">expand_more</span>
                    </div>
                    <div class="config-card-content">
                        <p>Sim, cada estudante pode ter no máximo 3 pedidos em estado 'submetido' simultaneamente. Ao exceder, o sistema bloqueia novos pedidos.</p>
                    </div>
                </div>

                <div class="config-card">
                    <div class="config-card-header" onclick="toggleCard(this)">
                        <div class="config-card-title">
                            <div class="icon-circle"><span class="material-symbols-outlined">report</span></div>
                            <div><strong>Como rejeitar um pedido com justificativa?</strong></div>
                        </div>
                        <span class="material-symbols-outlined chevron-icon">expand_more</span>
                    </div>
                    <div class="config-card-content">
                        <p>Clique no ícone de 'cancel' na lista de pedidos, preencha o motivo e confirme. O estudante receberá a justificativa.</p>
                    </div>
                </div>

                <div class="config-card">
                    <div class="config-card-header" onclick="toggleCard(this)">
                        <div class="config-card-title">
                            <div class="icon-circle"><span class="material-symbols-outlined">edit</span></div>
                            <div><strong>É possível editar um pedido já emitido?</strong></div>
                        </div>
                        <span class="material-symbols-outlined chevron-icon">expand_more</span>
                    </div>
                    <div class="config-card-content">
                        <p>Não, pedidos emitidos são finais. Caso necessário, o estudante deve solicitar novo pedido.</p>
                    </div>
                </div>

                <div class="config-card">
                    <div class="config-card-header" onclick="toggleCard(this)">
                        <div class="config-card-title">
                            <div class="icon-circle"><span class="material-symbols-outlined">bar_chart</span></div>
                            <div><strong>Onde posso gerir relatórios de pedidos?</strong></div>
                        </div>
                        <span class="material-symbols-outlined chevron-icon">expand_more</span>
                    </div>
                    <div class="config-card-content">
                        <p>Na lista de pedidos, pode filtrar por estado e exportar os dados através do botão 'Exportar Relatório'.</p>
                    </div>
                </div>

            <?php endif; ?>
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
        function toggleCard(header) {
            const card = header.closest('.config-card');
            if (card) card.classList.toggle('open');
        }

        const menuToggle = document.getElementById('menuToggle');
        const sidebar = document.getElementById('sidebar');
        if (menuToggle && sidebar) {
            menuToggle.addEventListener('click', () => sidebar.classList.toggle('open'));
        }
    </script>
</body>

</html>