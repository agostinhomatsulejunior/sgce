<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once '../../core/init.php';

$user = new User();
if (!$user->isLoggedIn() || !$user->hasPermission('user')) {
  Redirect::to('../../login.php');
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
  Redirect::to(404);
}

// carregar pedido para edicao 
$pedido = Pedido::obterParaEdicao($id, $user->data()->id);
if (!$pedido) {
  Redirect::to(404);
}

$erro = '';
$sucesso = '';

// processar atualizacao
if (Input::existe()) {
  if (Token::check(Input::obter('token'))) {
    // validacao basica com Validate
    $validate = new Validate();
    $validation = $validate->verificar($_POST, array(
      'empresa'      => array('required' => true),
      'tipo_estagio' => array('required' => true),
    ));

    if ($validation->passou()) {
      $tipo  = Input::obter('tipo_estagio');
      $erros = array();

      // duracao e tema conforme o tipo
      $duracao = '';
      $tema    = null;
      $area    = null;

      if ($tipo === 'profissional') {
        $duracao = '3 meses';
        $area = trim(Input::obter('area'));
        if ($area === '') {
          $erros[] = 'Indique a área do estágio.';
        }
      } elseif ($tipo === 'recolha_dados') {
        $duracao = '28 dias';
        $tema = trim(Input::obter('tema'));
        if ($tema === '') {
          $erros[] = 'Indique o tema do trabalho.';
        }
      } elseif ($tipo === 'nao_avaliativo') {
        $num     = (int) Input::obter('duracao_num');
        $unidade = Input::obter('duracao_unidade');
        if ($num < 1) {
          $erros[] = 'Indique a duração do estágio.';
        }
        if (!in_array($unidade, array('dias', 'meses'))) {
          $erros[] = 'Escolha a unidade da duração.';
        }
        $duracao = $num . ' ' . $unidade;
      } else {
        $erros[] = 'Escolha um tipo de estágio válido.';
      }

      if (empty($erros)) {
        if (Pedido::atualizar($id, $user->data()->id, Input::obter('empresa'), $tipo, $duracao, $tema, $area)) {
          Session::flash('sucesso', 'Pedido submetido com sucesso!');
          Redirect::to('home-estudante.php');
        } else {
          $erro = 'Erro ao submeter pedido. Tente novamente.';
        }
      } else {
        $erro = implode('<br>', $erros);
      }
    } else {
      $erro = implode('<br>', $validation->erros());
    }
  } else {
    $erro = 'Token de segurança inválido.';
  }
}

$data_submissao = date('d/m/Y', strtotime($pedido['created_at']));
$flash = mostrarFlash();
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
  <meta charset="utf-8" />
  <meta content="width=device-width, initial-scale=1.0" name="viewport" />
  <title>Editar Pedido - SGCE</title>
  <link href="https://fonts.googleapis.com/css2?family=Public+Sans:wght@400;500;600;700;800;900&amp;family=Inter:wght@300;400;500;600;700&amp;display=swap" rel="stylesheet" />
  <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,400..700,0..1,0&amp;display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="../coordenador/css/home.css">
  <link rel="stylesheet" href="css/editar.css">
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


  <aside class="sidebar" id="sidebar">
    <nav class="nav-menu">
      <a class="nav-link" href="home-estudante.php"><span class="material-symbols-outlined">dashboard</span><span>Dashboard</span></a>
      <a class="nav-link" href="lista-pedido.php"><span class="material-symbols-outlined">assignment</span><span>Meus Pedidos</span></a>
      <a class="nav-link" href="novo-pedido.php"><span class="material-symbols-outlined">add_box</span><span>Novo Pedido</span></a>
    </nav>
    <div class="sidebar-footer">
      <a class="nav-link" href="../configuracoes/configuracoes.php"><span class="material-symbols-outlined">settings</span><span>Configurações</span></a>
      <a class="nav-link" href="../configuracoes/suporte.php"><span class="material-symbols-outlined">help</span><span>Suporte</span></a>
    </div>
  </aside>

  <main class="main-content">
    <div class="container-edicao">
      <section class="hero">
        <h2 class="section-title">Editar Pedido</h2>
        <p class="hero-subtitulo gold-underline">Actualize os dados do pedido que foi rejeitado e submeta-o novamente para análise.</p>
      </section>

      <?php if (isset($flash['sucesso'])) : ?>
        <div class="mensagem-sucesso"><?php echo $flash['sucesso']; ?></div>
      <?php endif; ?>
      <?php if (!empty($erro)) : ?>
        <div class="mensagem-erro"><?php echo $erro; ?></div>
      <?php endif; ?>

      <div class="card-aviso">
        <span class="material-symbols-outlined icone">warning</span>
        <div class="texto">
          <h4>Pedido rejeitado</h4>
          <p>
            <?php if (!empty($pedido['motivo_rejeicao'])) : ?>
              Motivo: <?php echo nl2br(escape($pedido['motivo_rejeicao'])); ?>
            <?php else : ?>
              Este pedido foi rejeitado. Corrija as informações abaixo e submeta novamente.
            <?php endif; ?>
          </p>
        </div>
      </div>

      <div class="grid-edicao">
        <div class="cartao-formulario">
          <form action="" method="POST">
            <input type="hidden" name="token" value="<?php echo Token::generate(); ?>">
            <input type="hidden" name="id" value="<?php echo $pedido['id']; ?>">

            <div class="grade-campos">
              <div class="campo-largura-total">
                <div class="grupo-campo">
                  <label class="rotulo-campo" for="empresa">Nome da Empresa / Instituição</label>
                  <input class="input-campo" id="empresa" name="empresa" type="text" value="<?php echo escape($pedido['empresa']); ?>">
                </div>
              </div>
              <div class="campo-largura-total">
                <div class="grupo-campo">
                  <label class="rotulo-campo" for="tipo_estagio">Tipo de Estágio</label>
                  <select class="input-campo" id="tipo_estagio" name="tipo_estagio" onchange="alternarCamposTipo()">
                    <option value="">-- Escolha o tipo de estágio --</option>
                    <option value="profissional" <?php echo (Input::obter('tipo_estagio') == 'profissional')  ? 'selected' : ''; ?>>Estágio Profissional</option>
                    <option value="recolha_dados" <?php echo (Input::obter('tipo_estagio') == 'recolha_dados') ? 'selected' : ''; ?>>Recolha de Dados</option>
                    <option value="nao_avaliativo" <?php echo (Input::obter('tipo_estagio') == 'nao_avaliativo') ? 'selected' : ''; ?>>Estágio Profissional Não Avaliativo</option>
                  </select>
                </div>
              </div>
              <!-- so para Profissional-->
              <div class="largura-total" id="campo-area" style="display:none;">
                <label class="rotulo" for="area">Área do Estágio</label>
                <input class="campo" id="area" name="area" type="text" placeholder="Ex: produção de ovos e de frangos de corte" value="<?php echo escape($pedido['cargo'] ?? ''); ?>">
              </div>

              <!-- so para Recolha de Dados -->
              <div class="largura-total" id="campo-tema" style="display:none;">
                <label class="rotulo" for="tema">Tema do Trabalho</label>
                <input class="campo" id="tema" name="tema" type="text" placeholder="Ex: Análise da aplicação de..." value="<?php echo escape(Input::obter('tema')); ?>">
              </div>

              <!-- so para Nao Avaliativo -->
              <div class="largura-total" id="campo-duracao" style="display:none;">
                <label class="rotulo" for="duracao_num">Duração do Estágio</label>
                <div style="display:flex; gap:12px;">
                  <input class="campo" id="duracao_num" name="duracao_num" type="number" min="1" placeholder="Ex: 2" style="flex:1;" value="<?php echo escape(Input::obter('duracao_num')); ?>">
                  <select class="campo" id="duracao_unidade" name="duracao_unidade" style="flex:1;">
                    <option value="dias">dias</option>
                    <option value="meses">meses</option>
                  </select>
                </div>
              </div>
            </div>

            <div class="acoes-formulario">
              <a href="home-estudante.php" class="botao-cancelar">Cancelar</a>
              <button type="submit" class="botao-salvar">
                <span class="material-symbols-outlined">save</span>
                Guardar Alterações
              </button>
            </div>
          </form>
        </div>

        <div>
          <div class="card-lateral">
            <h4>Status do Pedido</h4>
            <div class="status-indicador">
              <span class="status-ponto rejeitado"></span>
              <span class="texto-status">Rejeitado</span>
            </div>
            <p class="data-submissao">Submetido originalmente em <?php echo $data_submissao; ?></p>
            <p class="texto-ajuda">Após corrigir os dados, o pedido será reenviado para análise do coordenador.</p>
          </div>

          <div class="dica-card">
            <div class="icone-dica">
              <span class="material-symbols-outlined">info</span>
              <span class="dica-titulo">Dica do Curador</span>
            </div>
            <p>Certifique-se de que as datas coincidem com o calendário escolar e que a empresa está activa para evitar nova rejeição.</p>
          </div>
        </div>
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
    const sidebar = document.getElementById('sidebar');
    if (menuToggle && sidebar) {
      menuToggle.addEventListener('click', function() {
        sidebar.classList.toggle('open');
      });
    }

    function alternarCamposTipo() {
      var tipo = document.getElementById('tipo_estagio').value;
      document.getElementById('campo-area').style.display = (tipo === 'profissional') ? 'block' : 'none';
      document.getElementById('campo-tema').style.display = (tipo === 'recolha_dados') ? 'block' : 'none';
      document.getElementById('campo-duracao').style.display = (tipo === 'nao_avaliativo') ? 'block' : 'none';
    }
    document.addEventListener('DOMContentLoaded', alternarCamposTipo);
  </script>

</body>

</html>