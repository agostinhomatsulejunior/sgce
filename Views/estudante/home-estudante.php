<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
require_once '../../core/init.php';

$user = new User();

// verifica login e permissao
if (!$user->isLoggedIn() || !$user->hasPermission('user')) {
  Redirect::to('../../login.php');
}

$user_id = $user->data()->id;

// obtem pedidos recentes 
$pedidos = Pedido::listarPorEstudante($user_id);
$pedidos_recentes = array_slice($pedidos, 0, 5);

// contagens
$totais = Pedido::contarPorEstadoEstudante($user_id);

$flash = mostrarFlash();
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
  <meta charset="utf-8" />
  <meta content="width=device-width, initial-scale=1.0" name="viewport" />
  <title>Dashboard do Estudante - SGCE</title>
  <link href="https://fonts.googleapis.com/css2?family=Public+Sans:wght@400;500;600;700;800;900&amp;family=Inter:wght@400;500;600&amp;display=swap" rel="stylesheet" />
  <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,400..700,0..1,0&amp;display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="../coordenador/css/home.css">
  <link rel="stylesheet" href="css/dashboard.css">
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


  <aside class="sidebar">
    <nav class="nav-menu">
      <a class="nav-link active" href="home-estudante.php">
        <span class="material-symbols-outlined">dashboard</span>
        <span>Dashboard</span>
      </a>
      <a class="nav-link" href="lista-pedido.php">
        <span class="material-symbols-outlined">assignment</span>
        <span>Meus Pedidos</span>
      </a>
      <a class="nav-link" href="novo-pedido.php">
        <span class="material-symbols-outlined">add_box</span>
        <span>Novo Pedido</span>
      </a>
    </nav>
    <div class="sidebar-footer">
      <a class="nav-link" href="../configuracoes/configuracoes.php">
        <span class="material-symbols-outlined">settings</span>
        <span>Configurações</span>
      </a>
      <a class="nav-link" href="../configuracoes/suporte.php">
        <span class="material-symbols-outlined">help</span>
        <span>Suporte</span>
      </a>
    </div>
  </aside>

  <main class="main-content">
    <div class="container-dashboard">
      <?php if (isset($flash['sucesso'])) : ?>
        <div class="mensagem-sucesso"><?php echo $flash['sucesso']; ?></div>
      <?php endif; ?>
      <?php if (isset($flash['erro'])) : ?>
        <div class="mensagem-erro"><?php echo $flash['erro']; ?></div>
      <?php endif; ?>

      <section class="hero">
        <h2 class="section-title">Dashboard do Estudante</h2>
        <p class="gold-underline hero-subtitulo">Gerencie suas credenciais de estágio e acompanhe seus processos de homologação acadêmica em tempo real.</p>
      </section>

      <div class="grade-cards">
        <div class="card-acoes-rapidas">
          <div>
            <h3 class="card-titulo">Ações rápidas</h3>
            <p class="card-descricao">Inicie um novo processo de credenciamento enviando a documentação da empresa e o plano de estágio.</p>
          </div>
          <div class="grupo-botoes">
            <a href="novo-pedido.php" class="btn-primario">
              <span class="material-symbols-outlined">add</span>
              Novo Pedido
            </a>
            <button class="btn-secundario">Ver Modelos</button>
          </div>
        </div>

        <div class="resumo-cards">
          <div class="resumo-card resumo-borda-total">
            <div class="resumo-icon resumo-icon-total"><span class="material-symbols-outlined">description</span></div>
            <div class="resumo-info">
              <div class="resumo-valor"><?php echo $totais['total']; ?></div>
              <div class="resumo-rotulo">Total de Pedidos</div>
            </div>
          </div>
          <div class="resumo-card resumo-borda-pendente">
            <div class="resumo-icon resumo-icon-pendente"><span class="material-symbols-outlined">schedule</span></div>
            <div class="resumo-info">
              <div class="resumo-valor"><?php echo $totais['submetido']; ?></div>
              <div class="resumo-rotulo">Pendentes</div>
            </div>
          </div>
          <div class="resumo-card resumo-borda-emitido">
            <div class="resumo-icon resumo-icon-emitido"><span class="material-symbols-outlined">task_alt</span></div>
            <div class="resumo-info">
              <div class="resumo-valor"><?php echo $totais['emitido']; ?></div>
              <div class="resumo-rotulo">Emitidos</div>
            </div>
          </div>
          <div class="resumo-card resumo-borda-rejeitado">
            <div class="resumo-icon resumo-icon-rejeitado"><span class="material-symbols-outlined">cancel</span></div>
            <div class="resumo-info">
              <div class="resumo-valor"><?php echo $totais['rejeitado']; ?></div>
              <div class="resumo-rotulo">Rejeitados</div>
            </div>
          </div>
        </div>
      </div>

      <section class="secao-tabela">
        <div class="cabecalho-tabela">
          <h3 class="titulo-tabela">Meus Pedidos Recentes</h3>
          <div><span class="etiqueta-filtro">Últimos pedidos</span></div>
        </div>
        <div class="wrapper-tabela">
          <table class="tabela-dados">
            <thead>
              <tr>
                <th>Empresa</th>
                <th>Data</th>
                <th>Estado</th>
                <th style="text-align:right;">Ações</th>
              </tr>
            </thead>
            <tbody>
              <?php if (count($pedidos_recentes) > 0) : ?>
                <?php foreach ($pedidos_recentes as $pedido) : ?>
                  <?php
                  $data_formatada = !empty($pedido['created_at']) ? date('d/m/Y', strtotime($pedido['created_at'])) : '---';
                  $estado = $pedido['estado'];
                  $badgeClass = '';
                  if ($estado == 'submetido') $badgeClass = 'status-submetido';
                  elseif ($estado == 'emitido') $badgeClass = 'status-emitido';
                  elseif ($estado == 'rejeitado') $badgeClass = 'status-rejeitado';
                  ?>
                  <tr>
                    <td>
                      <div class="celula-empresa">
                        <div class="icone-empresa"><span class="material-symbols-outlined" style="font-size:1rem;">corporate_fare</span></div>
                        <span class="nome-empresa"><?php echo escape($pedido['empresa']); ?></span>
                      </div>
                    </td>
                    <td><?php echo $data_formatada; ?></td>
                    <td><span class="status-badge <?php echo $badgeClass; ?>"><?php echo ucfirst($estado); ?></span></td>
                    <td style="text-align:right;">
                      <?php if ($estado == 'rejeitado') : ?>
                        <a href="editar-pedido.php?id=<?php echo $pedido['id']; ?>" class="botao-acao" title="Editar">
                          <span class="material-symbols-outlined">edit</span>
                        </a>
                      <?php else : ?>
                        <a href="ver-pedido.php?id=<?php echo $pedido['id']; ?>" class="botao-acao" title="Visualizar">
                          <span class="material-symbols-outlined">visibility</span>
                        </a>
                      <?php endif; ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php else : ?>
                <tr>
                  <td colspan="4" style="text-align:center;padding:3rem;">
                    <span class="material-symbols-outlined" style="font-size:3rem;color:var(--outline);">inbox</span>
                    <p style="margin-top:1rem;">Ainda não existem pedidos submetidos.</p>
                    <a href="novo-pedido.php" class="btn-primario" style="margin-top:1rem;display:inline-block;">Criar Primeiro Pedido</a>
                  </td>
                </tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </section>

      <section>
        <div class="card-lembrete">
          <div class="conteudo-lembrete">
            <div class="icone-lembrete"><span class="material-symbols-outlined">info</span></div>
            <div class="texto-lembrete">
              <h4>Verifique a sua elegibilidade</h4>
              <p>Certifique-se de estar elegível para o tipo de estágio que pretende. Caso contrário, o pedido será rejeitado.</p>
            </div>
          </div>
          <!--<button class="link-lembrete">Saber mais</button>-->
        </div>
      </section>
    </div>
    <footer class="app-footer">
      <div class="footer-content">
        <div class="copyright">© 2026 SGCE — Sistema de Gestão de Credenciais de Estágio. Todos os direitos reservados.</div>
        <nav class="footer-links"><a href="#">Privacidade</a> <a href="#">Termos</a></nav>
      </div>
    </footer>
  </main>

  <script>
    const menuToggle = document.getElementById('menuToggle');
    const sidebar = document.querySelector('.sidebar');
    if (menuToggle && sidebar) {
      menuToggle.addEventListener('click', function() {
        sidebar.classList.toggle('open');
      });
    }
  </script>

</body>

</html>