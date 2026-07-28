<?php
require_once '../../core/init.php';

$user = new User();
if (!$user->isLoggedIn() || !$user->hasPermission('user')) {
  Redirect::to('../../login.php');
}

$pedidos = Pedido::listarPorEstudante($user->data()->id);
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
  <meta charset="utf-8" />
  <meta content="width=device-width, initial-scale=1.0" name="viewport" />
  <title>Meus Pedidos - SGCE</title>
  <link href="https://fonts.googleapis.com/css2?family=Public+Sans:wght@400;500;600;700;800;900&amp;family=Inter:wght@400;500;600&amp;display=swap" rel="stylesheet" />
  <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,400..700,0..1,0&amp;display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="../coordenador/css/home.css">
  <link rel="stylesheet" href="css/lista-estudante.css">
</head>

<body>

  <header class="app-header">
    <div class="logo-area">
      <button class="menu-button" id="menuToggle"><span class="material-symbols-outlined">menu</span></button>
      <h1 class="logo-title">SGCE</h1>
    </div>
    <div class="user-area">
      <div class="user-name">Olá, <?php echo escape($user->data()->nome); ?></div>
      <a href="../../logout.php" class="logout-button" style="text-decoration:none;">
        <span class="material-symbols-outlined">logout</span> Sair
      </a>
    </div>
  </header>


  <aside class="sidebar">
    <nav class="nav-menu">
      <a class="nav-link" href="home-estudante.php"><span class="material-symbols-outlined">dashboard</span><span>Dashboard</span></a>
      <a class="nav-link active" href="lista-pedido.php"><span class="material-symbols-outlined">assignment</span><span>Meus Pedidos</span></a>
      <a class="nav-link" href="novo-pedido.php"><span class="material-symbols-outlined">add_box</span><span>Novo Pedido</span></a>
    </nav>
    <div class="sidebar-footer">
      <a class="nav-link" href="../configuracoes/configuracoes.php"><span class="material-symbols-outlined">settings</span><span>Configurações</span></a>
      <a class="nav-link" href="../configuracoes/suporte.php"><span class="material-symbols-outlined">help</span><span>Suporte</span></a>
    </div>
  </aside>

  <main class="main-content">
    <div class="container-dashboard">
      <section class="hero">
        <h2 class="section-title">Meus Pedidos</h2>
        <p class="hero-subtitulo gold-underline">Lista completa de todos os seus pedidos de estágio.</p>
      </section>


      <div class="pedidos-grid">
        <?php if (count($pedidos) > 0) : ?>
          <?php foreach ($pedidos as $pedido) : ?>
            <?php
            $estado = $pedido['estado'];
            if ($estado == 'submetido') $badgeClass = 'status-submetido';
            elseif ($estado == 'emitido') $badgeClass = 'status-emitido';
            elseif ($estado == 'rejeitado') $badgeClass = 'status-rejeitado';
            else $badgeClass = 'status-submetido';
            ?>
            <div class="pedido-card">
              <div class="card-top">
                <div class="card-top-row">
                  <div>
                    <h3 class="card-empresa"><?php echo escape($pedido['empresa']); ?></h3>
                    <p class="card-cargo"><?php echo escape($pedido['cargo']); ?></p>
                  </div>
                  <span class="status-badge <?php echo $badgeClass; ?>"><?php echo ucfirst($estado); ?></span>
                </div>
              </div>
              <div class="card-body">
                <div class="card-detalhe"><span class="material-symbols-outlined">category</span> Tipo: <strong><?php echo escape(Pedido::rotuloTipo($pedido['tipo_estagio'])); ?></strong></div>
                <div class="card-detalhe"><span class="material-symbols-outlined">event</span> Período: <strong><?php echo escape($pedido['duracao']); ?></strong></div>
                <?php if ($estado == 'rejeitado' && !empty($pedido['motivo_rejeicao'])) : ?>
                  <div class="card-motivo"><span class="label">Motivo da rejeição:</span> <?php echo escape($pedido['motivo_rejeicao']); ?></div>
                <?php endif; ?>
              </div>
              <div class="card-foot">
                <a href="ver-pedido.php?id=<?php echo $pedido['id']; ?>" class="card-btn card-btn-ver">
                  <span class="material-symbols-outlined">visibility</span> Ver
                </a>
                <?php if ($estado == 'rejeitado') : ?>
                  <a href="editar-pedido.php?id=<?php echo $pedido['id']; ?>" class="card-btn card-btn-editar">
                    <span class="material-symbols-outlined">edit</span> Editar e reenviar
                  </a>
                <?php endif; ?>
              </div>
            </div>
          <?php endforeach; ?>
        <?php else : ?>
          <div class="lista-vazia">
            <span class="material-symbols-outlined">inbox</span>
            <p style="margin-top:1rem;color:var(--text-muted);">Ainda não tem pedidos registados.</p>
            <a href="novo-pedido.php" class="btn-primario" style="margin-top:1rem;display:inline-block;">Criar Primeiro Pedido</a>
          </div>
        <?php endif; ?>
      </div>
    </div>
    <footer class="app-footer">
      <div class="footer-content">
        <div class="copyright">© 2026 SGCE — Sistema de Gestão de Credenciais de Estágio. Todos os direitos reservados.</div>
        <nav class="footer-links"><a href="#">Privacidade</a><a href="#">Termos</a></nav>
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