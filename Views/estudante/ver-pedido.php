<?php
require_once '../../core/init.php';

$user = new User();
if (!$user->isLoggedIn() || !$user->hasPermission('user')) {
  Redirect::to('../../login.php');
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
  Redirect::to(404);
}

// obter pedido, dados do estudante inclusos
$pedido = Pedido::obter($id);
if (!$pedido || $pedido['id'] != $id) {
  Redirect::to(404);
}

// verificar se o pedido pertence ao estudante logado 
// como Pedido::obter() nao retorna user_id, busca o user_id separadamente
$sql = "SELECT user_id FROM pedidos WHERE id = ?";
$result = DB::getInstancia()->query($sql, array($id));
if (!$result->contar() || $result->primeiro()->user_id != $user->data()->id) {
  Redirect::to(404);
}
$data_submissao = date('d/m/Y H:i', strtotime($pedido['created_at'] ?? 'now'));
$data_emissao = date('d/m/Y');

// tratamento conforme o genero
$trat     = ($pedido['genero'] === 'F') ? 'a Srª' : 'o Sr';
$portador = ($pedido['genero'] === 'F') ? 'portadora' : 'portador';
$filho    = ($pedido['genero'] === 'F') ? 'Filha' : 'Filho';

$meses = array(
  1 => 'Janeiro', 'Fevereiro', 'Março', 'Abril', 'Maio', 'Junho',
  'Julho', 'Agosto', 'Setembro', 'Outubro', 'Novembro', 'Dezembro'
);

// data de emissao do BI por extenso
$biExtenso = '—';
if (!empty($pedido['bi_data'])) {
  $b = strtotime($pedido['bi_data']);
  $biExtenso = date('d', $b) . ' de ' . $meses[(int) date('n', $b)] . ' de ' . date('Y', $b);
}

// data da credencial por extenso
$ts = time();
$dataExtenso = 'Maputo, aos ' . date('d', $ts) . ' de ' . $meses[(int) date('n', $ts)] . ' de ' . date('Y', $ts);

$palavraDuracao = ($pedido['tipo_estagio'] === 'recolha_dados') ? 'do trabalho' : 'do estágio';
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
  <meta charset="utf-8" />
  <meta content="width=device-width, initial-scale=1.0" name="viewport" />
  <title>Ver Pedido - SGCE</title>
  <link href="https://fonts.googleapis.com/css2?family=Public+Sans:wght@400;500;600;700;800;900&amp;family=Inter:wght@400;500;600&amp;display=swap" rel="stylesheet" />
  <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,400..700,0..1,0&amp;display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="../coordenador/css/home.css">
  <link rel="stylesheet" href="css/pedido.css">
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
    <div class="detalhes-container">
      <div class="cabecalho-pagina">
        <h1 class="gold-underline titulo-pagina">Detalhes do Pedido</h1>
        <p class="subtitulo-pagina">Consulte as informações do seu pedido de estágio.</p>
      </div>

      <?php if ($pedido['estado'] == 'submetido') : ?>
        <div class="card-informativo">
          <span class="material-symbols-outlined icone">info</span>
          <div class="texto">
            <h4>Aguardando análise do coordenador</h4>
            <p>O seu pedido foi submetido e está em análise. Não é possível editar ou alterar as informações até que receba um retorno do coordenador. Caso seja necessário corrigir algum dado, aguarde a resposta (aceitação ou rejeição).</p>
          </div>
        </div>
      <?php endif; ?>

      <div class="cartao-detalhes">
        <div class="grade-detalhes">
          <div class="campo-detalhe"><span class="rotulo-detalhe">Estudante</span><span class="valor-detalhe"><?php echo escape($pedido['nome']); ?></span></div>
          <div class="campo-detalhe"><span class="rotulo-detalhe">Código de Estudante</span><span class="valor-detalhe"><?php echo escape($pedido['cod_estudante']); ?></span></div>
          <div class="campo-detalhe"><span class="rotulo-detalhe">Curso</span><span class="valor-detalhe"><?php echo escape($pedido['curso']); ?> (<?php echo $pedido['ano_academico']; ?>º ano)</span></div>
          <div class="campo-detalhe"><span class="rotulo-detalhe">Empresa / Instituição</span><span class="valor-detalhe"><?php echo escape($pedido['empresa']); ?></span></div>
          <div class="campo-detalhe"><span class="rotulo-detalhe">Período de Estágio</span><span class="valor-detalhe"><?php echo escape($pedido['duracao']); ?></span></div>
          <div class="campo-detalhe"><span class="rotulo-detalhe">Tipo de Estágio</span><span class="valor-detalhe"><?php echo escape(Pedido::rotuloTipo($pedido['tipo_estagio'])); ?></span></div>
          <div class="campo-detalhe"><span class="rotulo-detalhe">Data de Submissão</span><span class="valor-detalhe"><?php echo $data_submissao; ?></span></div>
          <?php if ($pedido['estado'] == 'rejeitado' && !empty($pedido['motivo_rejeicao'])) : ?>
            <div class="campo-detalhe largura-total"><span class="rotulo-detalhe">Motivo da Rejeição</span><span class="valor-detalhe"><?php echo nl2br(escape($pedido['motivo_rejeicao'])); ?></span></div>
          <?php endif; ?>
        </div>
      </div>
      <div class="butao-voltar">
        <a href="lista-pedido.php" class="botao-voltar">
          <span class="material-symbols-outlined">arrow_back</span> Voltar aos Pedidos</a>
      </div>
      <?php if ($pedido['estado'] == 'rejeitado') : ?>
        <div style="margin-top:18px;">
          <a href="editar-pedido.php?id=<?php echo (int) $pedido['id']; ?>" class="botao-voltar" style="background:var(--primary); color:#fff; border-color:var(--primary);">
            <span class="material-symbols-outlined">edit</span> Corrigir e Reenviar Pedido
          </a>
        </div>
      <?php endif ?>
      <?php if ($pedido['estado'] == 'emitido') : ?>
        <div class="card-sucesso">
          <span class="material-symbols-outlined icone">check_circle</span>
          <div class="texto">
            <h4>Pedido Emitido!</h4>
            <p>Parabéns! O seu pedido foi emitido. Pode dirigir‑se à instituição para levantar a sua credencial física.</p>
          </div>
        </div>


        <div class="credencial-container" style="font-family:'Times New Roman',Times,serif; font-size:12pt; line-height:1.5;">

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

          <p style="margin-top:1.2cm; text-align:center"><?php echo $dataExtenso; ?></p>

          <div style="margin-top:1.6cm; text-align:center;">
            <p>O Chefe de Repartição de Práticas Técnico-Profissionais</p>
            <br><br>
            <p>_________________________________</p>
            <p><strong>Dr. Justino António Moiane</strong></p>
          </div>
        </div>
      <?php endif; ?>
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