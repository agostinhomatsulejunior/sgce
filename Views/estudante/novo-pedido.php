<?php
require_once '../../core/init.php';

$user = new User();
if (!$user->isLoggedIn() || !$user->hasPermission('user')) {
  Redirect::to('../../login.php');
}

//perfil tem de estar completo para poder pedir credencial 
$dados = $user->data();
$campos_obrigatorios = array('genero', 'bi_numero', 'bi_local', 'bi_data', 'nome_pai', 'nome_mae', 'habilitacao');
$perfil_incompleto = false;
foreach ($campos_obrigatorios as $campo) {
  if (empty($dados->$campo)) {
    $perfil_incompleto = true;
    break;
  }
}

$erro = '';

if (Input::existe()) {
  if (Token::check(Input::obter('token'))) {

    if ($perfil_incompleto) {
      $erro = 'Complete os seus dados de perfil (Configurações) antes de submeter um pedido.';
    } else {

      // validacao basica
      $validate = new Validate();
      $validation = $validate->verificar($_POST, array(
        'empresa'      => array('required' => true),
        'tipo_estagio' => array('required' => true),
      ));

      if ($validation->passou()) {
        $tipo  = Input::obter('tipo_estagio');
        $erros = array();

        // duracao, tema e area conforme o tipo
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
          if (Pedido::criar($user->data()->id, Input::obter('empresa'), $tipo, $duracao, $tema, $area)) {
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
    }
  } else {
    $erro = 'Token de segurança inválido.';
  }
}

$flash = mostrarFlash();
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
  <meta charset="utf-8" />
  <meta content="width=device-width, initial-scale=1.0" name="viewport" />
  <title>Novo Pedido - SGCE</title>
  <link href="https://fonts.googleapis.com/css2?family=Public+Sans:wght@400;500;600;700;800;900&amp;family=Inter:wght@400;500;600&amp;display=swap" rel="stylesheet" />
  <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,400..700,0..1,0&amp;display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="../coordenador/css/home.css">
  <link rel="stylesheet" href="css/novo-pedido.css">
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
      <a class="nav-link active" href="novo-pedido.php"><span class="material-symbols-outlined" style="font-variation-settings:'FILL' 1;">add_circle</span><span>Novo Pedido</span></a>
    </nav>
    <div class="sidebar-footer">
      <a class="nav-link" href="../configuracoes/configuracoes.php"><span class="material-symbols-outlined">settings</span><span>Configurações</span></a>
      <a class="nav-link" href="../configuracoes/suporte.php"><span class="material-symbols-outlined">help</span><span>Suporte</span></a>
    </div>
  </aside>

  <main class="main-content">
    <section class="cabecalho">
      <section class="hero">
        <h2 class="section-title">Novo Pedido</h2>
        <p class="hero-subtitulo gold-underline">Preencha as informações abaixo para solicitar a validação de uma nova credencial de estágio institucional.</p>
      </section>

      <?php if (isset($flash['sucesso'])) : ?>
        <div class="mensagem-sucesso"><?php echo $flash['sucesso']; ?></div>
      <?php endif; ?>
      <?php if (!empty($erro)) : ?>
        <div class="mensagem-erro"><?php echo $erro; ?></div>
      <?php endif; ?>

      <?php if ($perfil_incompleto) : ?>
        <div class="mensagem-erro" style="display:flex; align-items:center; gap:10px;">
          <span class="material-symbols-outlined">warning</span>
          <div>
            Para submeter um pedido, precisa de completar os seus dados de perfil (Bilhete de Identidade, filiação, habilitação e género).
            <a href="../configuracoes/configuracoes.php" style="font-weight:600; text-decoration:underline;">Completar perfil agora</a>.
          </div>
        </div>
      <?php endif; ?>
    </section>


    <div class="container-pedido">
      <div class="card-formulario">
        <div class="fundo-decorativo"></div>
        <form action="" method="POST" class="container-formulario">
          <input type="hidden" name="token" value="<?php echo Token::generate(); ?>">

          <div class="grade-formulario">
            <div class="largura-total">
              <label class="rotulo" for="empresa">Nome da Empresa / Instituição</label>
              <input class="campo" id="empresa" name="empresa" placeholder="Ex: IIAM - Direcção de Ciências Animais" type="text" value="<?php echo escape(Input::obter('empresa')); ?>" required>
            </div>

            <div class="largura-total">
              <label class="rotulo" for="tipo_estagio">Tipo de Estágio</label>
              <select class="campo" id="tipo_estagio" name="tipo_estagio" onchange="alternarCamposTipo()" required>
                <option value="">-- Escolha o tipo de estágio --</option>
                <option value="profissional" <?php echo (Input::obter('tipo_estagio') == 'profissional')   ? 'selected' : ''; ?>>Estágio Profissional</option>
                <option value="recolha_dados" <?php echo (Input::obter('tipo_estagio') == 'recolha_dados')  ? 'selected' : ''; ?>>Recolha de Dados</option>
                <option value="nao_avaliativo" <?php echo (Input::obter('tipo_estagio') == 'nao_avaliativo') ? 'selected' : ''; ?>>Estágio Profissional Não Avaliativo</option>
              </select>
            </div>

            <!-- so Estagio Profissional -->
            <div class="largura-total" id="campo-area" style="display:none;">
              <label class="rotulo" for="area">Área do Estágio</label>
              <input class="campo" id="area" name="area" type="text" placeholder="Ex: produção de ovos e de frangos de corte" value="<?php echo escape(Input::obter('area')); ?>">
            </div>

            <!-- so Recolha de Dados -->
            <div class="largura-total" id="campo-tema" style="display:none;">
              <label class="rotulo" for="tema">Tema do Trabalho</label>
              <input class="campo" id="tema" name="tema" type="text" placeholder="Ex: Análise da aplicação de..." value="<?php echo escape(Input::obter('tema')); ?>">
            </div>

            <!-- so Nao Avaliativo -->
            <div class="largura-total" id="campo-duracao" style="display:none;">
              <label class="rotulo" for="duracao_num">Duração do Estágio</label>
              <div style="display:flex; gap:12px;">
                <input class="campo" id="duracao_num" name="duracao_num" type="number" min="1" placeholder="Ex: 2" style="flex:1;" value="<?php echo escape(Input::obter('duracao_num')); ?>">
                <select class="campo" id="duracao_unidade" name="duracao_unidade" style="flex:1;">
                  <option value="dias" <?php echo (Input::obter('duracao_unidade') == 'dias')  ? 'selected' : ''; ?>>dias</option>
                  <option value="meses" <?php echo (Input::obter('duracao_unidade') == 'meses') ? 'selected' : ''; ?>>meses</option>
                </select>
              </div>
            </div>
          </div>

          <div class="card-elegibilidade">
            <div class="elegibilidade-conteudo">
              <span class="elegibilidade-icone material-symbols-outlined">info</span>
              <div class="elegibilidade-texto">
                <h4>Verifique a sua elegibilidade</h4>
                <p>Certifique-se de estar elegível para o tipo de estágio que pretende. Caso contrário, o pedido será rejeitado.</p>
              </div>
            </div>
          </div>

          <div class="acoes-formulario">
            <a href="home-estudante.php" class="botao-cancelar">Cancelar</a>
            <button class="botao-submeter" type="submit" <?php echo $perfil_incompleto ? 'disabled style="opacity:.5;cursor:not-allowed;"' : ''; ?>>
              <span class="material-symbols-outlined">send</span>
              Submeter Pedido
            </button>
          </div>
        </form>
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
    function alternarCamposTipo() {
      var tipo = document.getElementById('tipo_estagio').value;
      document.getElementById('campo-area').style.display = (tipo === 'profissional') ? 'block' : 'none';
      document.getElementById('campo-tema').style.display = (tipo === 'recolha_dados') ? 'block' : 'none';
      document.getElementById('campo-duracao').style.display = (tipo === 'nao_avaliativo') ? 'block' : 'none';
    }
    document.addEventListener('DOMContentLoaded', alternarCamposTipo);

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