<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
require_once __DIR__ . '/core/init.php';

// se o utilizador ja estiver logado, redireciona para o index
$user = new User();
if ($user->isLoggedIn()) {
    Redirect::to('index.php');
}

$erro = '';

if (Input::existe()) {
    // verifica o token csrf
    if (Token::check(Input::obter('token'))) {

        $validate = new Validate();
        $validation = $validate->verificar($_POST, array(
            'email' => array('required' => true),
            'senha' => array('required' => true)
        ));

        if ($validation->passou()) {
            $user = new User();
            $remember = (Input::obter('remember') === 'on') ? true : false;
            $login = $user->login(Input::obter('email'), Input::obter('senha'), $remember);

            if ($login) {
                // redireciona para o index
                if ($login) {
                    Redirect::to('index.php');
                }
            } else {
                $erro = 'Email ou palavra-passe invalidos.';
            }
        } else {
            $erro = implode('<br>', $validation->erros());
        }
    } else {
        $erro = 'Token de seguranca invalido. Tente novamente.';
    }
}

// obtem mensagens flash 
$flash = mostrarFlash();
?>
<!DOCTYPE html>
<html lang="pt">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - SGCE</title>
    <link href="https://fonts.googleapis.com/css2?family=Public+Sans:wght@400;500;600;700;800;900&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,400..700,0..1,0&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="Views/auth/auth.css">
</head>

<body>
    <div class="auth-card">

        <!-- lateral -->
        <div class="auth-side">
            <div class="side-logo">
                <div class="logo-mark"><span class="material-symbols-outlined">badge</span></div>
                <div class="logo-text">
                    <div class="t1">SGCE</div>
                    <div class="t2">UP-Maputo</div>
                </div>
            </div>
            <div class="side-main">
                <h2>Sistema de Gestão de Credenciais de Estágio</h2>
                <div class="gold-line"></div>
                <p>Submissão, análise e emissão das credenciais de estágio dos estudantes da Universidade Pedagógica de Maputo.</p>
            </div>
            <div class="side-footer">
                <span class="material-symbols-outlined">shield</span>
                Acesso institucional · FET 2026
            </div>
        </div>

        <!-- formulario -->
        <div class="auth-form-area">
            <div class="form-head">
                <h1>Entrar</h1>
                <p>Aceda com as suas credenciais institucionais.</p>
                <div class="gold-line"></div>
            </div>

            <?php if (!empty($erro)) : ?>
                <div class="mensagem-erro"><?php echo $erro; ?></div>
            <?php endif; ?>
            <?php if (isset($flash['sucesso'])) : ?>
                <div class="mensagem-sucesso"><?php echo $flash['sucesso']; ?></div>
            <?php endif; ?>
            <?php if (isset($flash['erro'])) : ?>
                <div class="mensagem-erro"><?php echo $flash['erro']; ?></div>
            <?php endif; ?>

            <form action="" method="POST">
                <input type="hidden" name="token" value="<?php echo Token::generate(); ?>">

                <div class="field-group">
                    <label class="field-label" for="email">Email</label>
                    <div class="input-wrapper">
                        <span class="material-symbols-outlined input-icon">mail</span>
                        <input class="input-field" id="email" name="email" type="email" placeholder="seuemail@up.ac.mz" value="<?php echo escape(Input::obter('email')); ?>">
                    </div>
                </div>

                <div class="field-group">
                    <label class="field-label" for="senha">Palavra-passe</label>
                    <div class="input-wrapper">
                        <span class="material-symbols-outlined input-icon">lock</span>
                        <input class="input-field" id="senha" name="senha" type="password" placeholder="••••••••" style="padding-right:44px;">
                        <span class="material-symbols-outlined toggle-senha" onclick="alternarSenha('senha', this)">visibility</span>
                    </div>
                </div>

                <div class="row-between">
                    <label class="remember">
                        <input type="checkbox" name="remember" id="remember"> Lembrar-me
                    </label>
                    <a href="#" class="link-senha">Esqueceu a senha?</a>
                </div>

                <button class="btn-primary" type="submit">Entrar <span class="material-symbols-outlined">arrow_forward</span></button>
            </form>

            <div class="form-foot">
                Não tem conta? <a href="register.php">Criar conta</a>
            </div>
        </div>

    </div>

    <script>
        function alternarSenha(idCampo, icone) {
            const campo = document.getElementById(idCampo);
            if (campo.type === 'password') {
                campo.type = 'text';
                icone.textContent = 'visibility_off';
            } else {
                campo.type = 'password';
                icone.textContent = 'visibility';
            }
        }
    </script>
</body>

</html>