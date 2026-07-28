<?php
require_once '../../core/init.php';

$user = new User();

if (!$user->isLoggedIn()) {
    Redirect::to('../../login.php');
}

$usuario = (array) $user->data();
$tipo = $user->hasPermission('coordenador') ? 'coordenador' : 'estudante'; // 'estudante' ou 'coordenador'

$erro = '';
if (Input::existe()) {
    if (Token::check(Input::obter('token'))) {

        // so altera a senha se o utilizador escrever uma NOVA senha
        $querMudarSenha = (Input::obter('alterar_senha') === '1');

        // regras tratadas pela classe Validate 
        $regras = array(
            'nome'  => array('required' => true, 'max' => 100),
            'email' => array('required' => true, 'email' => true, 'max' => 150),
        );

        if ($querMudarSenha) {
            $regras['senha_atual_sec']     = array('required' => true, 'min' => 6);
            $regras['nova_senha_sec']      = array('required' => true, 'min' => 6);
            $regras['confirmar_senha_sec'] = array('required' => true, 'min' => 6, 'matches' => 'nova_senha_sec');
        }

        $validate = new Validate();
        $validacao = $validate->verificar($_POST, $regras);

        if ($validacao->passou()) {

            $bi = trim(Input::obter('bi_numero'));
            if ($bi !== '' && !preg_match('/^\d{12}[A-Z]$/', $bi)) {
                $erro = 'O número do BI deve ter 12 dígitos seguidos de uma letra maiúscula (ex.: 110100000000A).';
            } elseif ($querMudarSenha && !Hash::verificar(Input::obter('senha_atual_sec'), $user->data()->password)) {
                $erro = 'A senha atual está incorreta.';
            } else {
                $campos = array(
                    'nome'        => trim(Input::obter('nome')),
                    'email'       => trim(Input::obter('email')),
                    'genero'      => Input::obter('genero'),
                    'bi_numero'   => trim(Input::obter('bi_numero')),
                    'bi_local'    => trim(Input::obter('bi_local')),
                    'bi_data'     => Input::obter('bi_data') !== '' ? Input::obter('bi_data') : null,
                    'nome_pai'    => trim(Input::obter('nome_pai')),
                    'nome_mae'    => trim(Input::obter('nome_mae')),
                    'habilitacao' => trim(Input::obter('habilitacao')),
                );
                if ($querMudarSenha) {
                    $campos['password'] = Hash::criar(Input::obter('nova_senha_sec'));
                }

                try {
                    $user->update($campos);
                    Session::flash('sucesso', 'Dados atualizados com sucesso!');
                    Session::guardar('user_nome', $campos['nome']);
                    Redirect::to('configuracoes.php');
                } catch (Exception $e) {
                    $erro = $e->getMessage();
                }
            }
        } else {
            $erro = implode('<br>', $validacao->erros());
        }
    } else {
        $erro = 'Token de segurança inválido.';
    }
}

$flash = mostrarFlash();
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0" name="viewport" />
    <title>Configurações - SGCE</title>
    <link href="https://fonts.googleapis.com/css2?family=Public+Sans:wght@400;500;600;700;800;900&amp;family=Inter:wght@400;500;600&amp;display=swap" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,400..700,0..1,0&amp;display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="../coordenador/css/home.css">
    <style>
        .cfg-msg {
            border-radius: 10px;
            padding: 12px 16px;
            font-size: 14px;
            margin-bottom: 18px;
        }

        .cfg-msg-ok {
            background: #e1f2ea;
            color: #0f6043;
            border: 1px solid #b7e3c8;
        }

        .cfg-msg-erro {
            background: #fbe1e1;
            color: #a30f0f;
            border: 1px solid #f5b5b5;
        }

        .cfg-card {
            background: var(--surface-container-lowest);
            border: 1px solid var(--surface-container);
            border-radius: 16px;
            margin-bottom: 22px;
            overflow: hidden;
        }

        .cfg-head {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 18px 22px;
            border-bottom: 1px solid var(--surface-container);
        }

        .cfg-icon {
            width: 42px;
            height: 42px;
            border-radius: 11px;
            background: var(--primary-container);
            color: var(--primary);
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .cfg-head h3 {
            font-family: var(--font-display);
            font-size: 17px;
            font-weight: 700;
            color: var(--on-surface);
        }

        .cfg-head p {
            font-size: 13px;
            color: var(--on-surface-variant);
            margin-top: 1px;
        }

        .cfg-body {
            padding: 22px;
        }

        .cfg-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 16px;
        }

        .cfg-campo label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: var(--on-surface-variant);
            margin-bottom: 6px;
        }

        .cfg-campo input {
            width: 100%;
            padding: 11px 13px;
            border: 1px solid var(--outline-variant);
            border-radius: 10px;
            background: var(--surface-container-lowest);
            color: var(--on-surface);
            font-family: var(--font-body);
            font-size: 14px;
        }

        .cfg-campo input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px var(--primary-container);
        }

        .cfg-campo input[readonly] {
            background: var(--surface-container-low);
            color: var(--on-surface-variant);
            cursor: not-allowed;
        }

        .cfg-pass {
            position: relative;
        }

        .cfg-pass input {
            padding-right: 42px;
        }

        .toggle-senha {
            position: absolute;
            top: 50%;
            right: 10px;
            transform: translateY(-50%);
            background: none;
            border: none;
            padding: 2px;
            cursor: pointer;
            color: var(--on-surface-variant);
            display: inline-flex;
        }

        .toggle-senha:hover {
            color: var(--primary);
        }

        .toggle-senha .material-symbols-outlined {
            font-size: 20px;
        }

        .cfg-switch-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            padding: 12px 0;
        }

        .cfg-switch-row+.cfg-switch-row {
            border-top: 1px solid var(--surface-container);
        }

        .cfg-switch-label {
            font-weight: 600;
            font-size: 14px;
            color: var(--on-surface);
        }

        .cfg-switch-desc {
            font-size: 13px;
            color: var(--on-surface-variant);
            margin-top: 2px;
        }

        .switch {
            position: relative;
            display: inline-block;
            width: 46px;
            height: 26px;
            flex-shrink: 0;
        }

        .switch input {
            opacity: 0;
            width: 0;
            height: 0;
        }

        .slider {
            position: absolute;
            inset: 0;
            background: var(--outline-variant);
            border-radius: 999px;
            transition: 0.2s;
            cursor: pointer;
        }

        .slider:before {
            content: "";
            position: absolute;
            height: 20px;
            width: 20px;
            left: 3px;
            bottom: 3px;
            background: #fff;
            border-radius: 50%;
            transition: 0.2s;
        }

        .switch input:checked+.slider {
            background: var(--primary);
        }

        .switch input:checked+.slider:before {
            transform: translateX(20px);
        }

        .switch input:disabled+.slider {
            opacity: 0.5;
            cursor: not-allowed;
        }

        .cfg-accoes {
            display: flex;
            justify-content: flex-end;
            margin-top: 24px;
        }

        .cfg-ativar {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            font-size: 14px;
            font-weight: 600;
            color: var(--on-surface);
            cursor: pointer;
        }

        .cfg-ativar input {
            width: 17px;
            height: 17px;
            accent-color: var(--primary);
            cursor: pointer;
        }

        #camposSenha.desativado {
            opacity: 0.5;
        }
    </style>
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
            <?php if ($tipo == 'estudante') : ?>
                <a class="nav-link" href="../estudante/home-estudante.php">
                    <span class="material-symbols-outlined">dashboard</span><span class="nav-text">Dashboard</span>
                </a>
                <a class="nav-link" href="../estudante/lista-pedido.php">
                    <span class="material-symbols-outlined">assignment</span><span class="nav-text">Meus Pedidos</span>
                </a>
                <a class="nav-link" href="../estudante/novo-pedido.php">
                    <span class="material-symbols-outlined">add_box</span><span class="nav-text">Novo Pedido</span>
                </a>
            <?php else : ?>
                <a class="nav-link" href="../coordenador/home-coordenador.php">
                    <span class="material-symbols-outlined">dashboard</span><span class="nav-text">Dashboard</span>
                </a>
                <a class="nav-link" href="../coordenador/lista-pedido.php">
                    <span class="material-symbols-outlined">description</span><span class="nav-text">Pedidos</span>
                </a>
                <a class="nav-link" href="../coordenador/estudantes.php">
                    <span class="material-symbols-outlined">group</span>
                    <span class="nav-text">Estudantes</span>
                </a>
                <a class="nav-link" href="../coordenador/relatorios.php">
                    <span class="material-symbols-outlined">summarize</span><span class="nav-text">Relatórios</span>
                </a>
            <?php endif; ?>
        </nav>
        <div class="sidebar-footer">
            <div class="sidebar-divider"></div>
            <a class="nav-link active" href="configuracoes.php">
                <span class="material-symbols-outlined">settings</span><span class="nav-text">Configurações</span>
            </a>
            <a class="nav-link" href="suporte.php">
                <span class="material-symbols-outlined">help</span><span class="nav-text">Suporte</span>
            </a>
        </div>
    </aside>

    <main class="main-content">
        <div class="main-container">
            <div class="section-header">
                <div>
                    <h2 class="gold-underline section-title">Configurações da Conta</h2>
                    <p style="color:var(--on-surface-variant); margin-top:10px; font-size:14px;">Gerencie as suas informações, notificações e segurança.</p>
                </div>
            </div>

            <div style="max-width:1152px; margin:0 auto;">
                <?php if (isset($flash['sucesso'])) : ?>
                    <div class="cfg-msg cfg-msg-ok"><?php echo $flash['sucesso']; ?></div>
                <?php endif; ?>
                <?php if (!empty($erro)) : ?>
                    <div class="cfg-msg cfg-msg-erro"><?php echo $erro; ?></div>
                <?php endif; ?>

                <form method="POST" action="" autocomplete="off">
                    <input type="hidden" name="token" value="<?php echo Token::generate(); ?>">

                    <!-- Perfil -->
                    <section class="cfg-card">
                        <div class="cfg-head">
                            <div class="cfg-icon"><span class="material-symbols-outlined">person</span></div>
                            <div>
                                <h3>Perfil do Utilizador</h3>
                                <p>Informações básicas e contacto</p>
                            </div>
                        </div>
                        <div class="cfg-body">
                            <div class="cfg-grid">
                                <div class="cfg-campo">
                                    <label>Nome Completo</label>
                                    <input type="text" name="nome" value="<?php echo escape($usuario['nome'] ?? ''); ?>" required>
                                </div>
                                <div class="cfg-campo">
                                    <label>E-mail Institucional</label>
                                    <input type="email" name="email" value="<?php echo escape($usuario['email'] ?? ''); ?>" required>
                                </div>
                            </div>
                            <?php if ($tipo === 'estudante') : ?>
                                <!-- Dados para a Credencial -->
                                <section class="cfg-card" style="margin-top: 28px;">
                                    <div class="cfg-head">
                                        <div class="cfg-icon"><span class="material-symbols-outlined">badge</span></div>
                                        <div>
                                            <h3>Dados para a Credencial</h3>
                                            <p>Usados ao emitir a sua credencial de estágio</p>
                                        </div>
                                    </div>
                                    <div class="cfg-body">
                                        <div class="cfg-grid">
                                            <div class="cfg-campo">
                                                <label>Género</label>
                                                <div style="display:flex; gap:20px; padding:10px 2px;">
                                                    <label style="display:flex; align-items:center; gap:8px; cursor:pointer; font-weight:500;">
                                                        <input type="radio" name="genero" value="M" <?php echo (($usuario['genero'] ?? '') === 'M') ? 'checked' : ''; ?>> Masculino
                                                    </label>
                                                    <label style="display:flex; align-items:center; gap:8px; cursor:pointer; font-weight:500;">
                                                        <input type="radio" name="genero" value="F" <?php echo (($usuario['genero'] ?? '') === 'F') ? 'checked' : ''; ?>> Feminino
                                                    </label>
                                                </div>
                                            </div>
                                            <div class="cfg-campo">
                                                <label>Habilitação (área de estudo / minor)</label>
                                                <input type="text" name="habilitacao" value="<?php echo escape($usuario['habilitacao'] ?? ''); ?>" placeholder="Ex: Construção e Manutenção de Edifícios">
                                            </div>
                                            <div class="cfg-campo">
                                                <label>Nº do Bilhete de Identidade</label>
                                                <input type="text" name="bi_numero" value="<?php echo escape($usuario['bi_numero'] ?? ''); ?>" placeholder="Ex: 110100000000A">
                                            </div>
                                            <div class="cfg-campo">
                                                <label>Local de emissão do BI</label>
                                                <input type="text" name="bi_local" value="<?php echo escape($usuario['bi_local'] ?? ''); ?>" placeholder="Ex: Cidade de Maputo">
                                            </div>
                                            <div class="cfg-campo">
                                                <label>Data de emissão do BI</label>
                                                <input type="date" name="bi_data" value="<?php echo escape($usuario['bi_data'] ?? ''); ?>">
                                            </div>
                                            <div class="cfg-campo">
                                                <label>Nome do Pai</label>
                                                <input type="text" name="nome_pai" value="<?php echo escape($usuario['nome_pai'] ?? ''); ?>">
                                            </div>
                                            <div class="cfg-campo">
                                                <label>Nome da Mãe</label>
                                                <input type="text" name="nome_mae" value="<?php echo escape($usuario['nome_mae'] ?? ''); ?>">
                                            </div>
                                        </div>
                                    </div>
                                </section>
                            <?php endif; ?>
                        </div>
                    </section>

                    <!-- Segurança -->
                    <section class="cfg-card">
                        <div class="cfg-head">
                            <div class="cfg-icon"><span class="material-symbols-outlined">security</span></div>
                            <div>
                                <h3>Segurança</h3>
                                <p>Marque a opção abaixo para alterar a palavra-passe</p>
                            </div>
                        </div>
                        <div class="cfg-body">
                            <label class="cfg-ativar">
                                <input type="checkbox" id="ativarSenha" name="alterar_senha" value="1" onchange="toggleCamposSenha(this)">
                                <span>Quero alterar a minha palavra-passe</span>
                            </label>

                            <div class="cfg-grid" id="camposSenha" style="margin-top:14px;">
                                <div class="cfg-campo">
                                    <label>Senha Atual</label>
                                    <div class="cfg-pass">
                                        <input type="password" name="senha_atual_sec" placeholder="********" autocomplete="off" disabled>
                                        <button type="button" class="toggle-senha" onclick="toggleSenha(this)" aria-label="Mostrar ou ocultar senha">
                                            <span class="material-symbols-outlined">visibility</span>
                                        </button>
                                    </div>
                                </div>
                                <div class="cfg-campo">
                                    <label>Nova Senha</label>
                                    <div class="cfg-pass">
                                        <input type="password" name="nova_senha_sec" placeholder="********" autocomplete="new-password" disabled>
                                        <button type="button" class="toggle-senha" onclick="toggleSenha(this)" aria-label="Mostrar ou ocultar senha">
                                            <span class="material-symbols-outlined">visibility</span>
                                        </button>
                                    </div>
                                </div>
                                <div class="cfg-campo">
                                    <label>Confirmar Nova Senha</label>
                                    <div class="cfg-pass">
                                        <input type="password" name="confirmar_senha_sec" placeholder="********" autocomplete="new-password" disabled>
                                        <button type="button" class="toggle-senha" onclick="toggleSenha(this)" aria-label="Mostrar ou ocultar senha">
                                            <span class="material-symbols-outlined">visibility</span>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </section>

                    <div class="cfg-accoes">
                        <button type="submit" class="btn-primario">
                            <span class="material-symbols-outlined">save</span> Salvar Alterações
                        </button>
                    </div>
                </form>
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
        function toggleCamposSenha(cb) {
            const grid = document.getElementById('camposSenha');
            grid.querySelectorAll('input[type="password"]').forEach(function(inp) {
                inp.disabled = !cb.checked;
                if (!cb.checked) {
                    inp.value = '';
                }
            });
            grid.classList.toggle('desativado', !cb.checked);
        }

        function toggleSenha(btn) {
            const input = btn.parentElement.querySelector('input');
            const icon = btn.querySelector('.material-symbols-outlined');
            if (input.type === 'password') {
                input.type = 'text';
                icon.textContent = 'visibility_off';
            } else {
                input.type = 'password';
                icon.textContent = 'visibility';
            }
        }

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