<?php
require_once __DIR__ . '/core/init.php';

$user = new User();
if ($user->isLoggedIn()) {
    Redirect::to('index.php');
}

$erro_registo = '';

if (Input::existe()) {
    if (!Token::check(Input::obter('token'))) {
        $erro_registo = 'Token de segurança inválido. Recarregue a página e tente novamente.';
    } else {
        // Token válido, processa o registo
        $validate = new Validate();
        $validation = $validate->verificar($_POST, array(
            'nome' => array('required' => true, 'min' => 2, 'max' => 100),
            'email' => array('required' => true, 'email' => true, 'unique' => 'utilizadores'),
            'senha' => array('required' => true, 'min' => 8),
            'genero' => array('required' => true),
            'confirmar_senha' => array('required' => true, 'matches' => 'senha'),
            'cod_estudante' => array('required' => true, 'min' => 11, 'max' => 13, 'unique' => 'utilizadores'),
            'curso' => array('required' => true),
            'ano_academico' => array('required' => true, 'min' => 1, 'max' => 5)
        ));

        if ($validation->passou()) {
            $email = Input::obter('email');
            $senha = Input::obter('senha');
            $erros = array();

            // validacoees extras
            if (!preg_match('/\@up\.ac\.mz$/', $email)) {
                $erros[] = 'O email deve ser do domínio @up.ac.mz';
            }
            if (!preg_match('/[A-Z]/', $senha)) {
                $erros[] = 'A senha deve conter pelo menos uma letra maiúscula.';
            }
            if (!preg_match('/[^a-zA-Z0-9]/', $senha)) {
                $erros[] = 'A senha deve conter pelo menos um caractere especial.';
            }

            if (empty($erros)) {
                try {
                    $user = new User();
                    $user->create(array(
                        'nome' => Input::obter('nome'),
                        'email' => $email,
                        'genero' => Input::obter('genero'),
                        'password' => Hash::criar($senha),
                        'cod_estudante' => Input::obter('cod_estudante'),
                        'curso' => Input::obter('curso'),
                        'ano_academico' => Input::obter('ano_academico'),
                        'groupId' => 1
                    ));
                    Session::flash('sucesso', 'Conta criada com sucesso! Faça login.');
                    Redirect::to('login.php');
                } catch (Exception $e) {
                    $erro_registo = 'Erro ao criar conta: ' . $e->getMessage();
                }
            } else {
                $erro_registo = implode('<br>', $erros);
            }
        } else {
            $erro_registo = implode('<br>', $validation->erros());
        }
    }
}

// mensagens flash vindas de redireccionamentos 
$flash = mostrarFlash();
// o erro de registo e desta mesma requisicao: mostra-se directamente, sem passar pela sessao
if (!empty($erro_registo)) {
    $flash['erro_registo'] = $erro_registo;
}

// Valores para os selects 
$ano_selecionado = Input::obter('ano_academico');
$curso_selecionado = Input::obter('curso');
?>
<!DOCTYPE html>
<html lang="pt">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Criar Conta - SGCE</title>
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
                <h2>Crie a sua conta de estudante</h2>
                <div class="gold-line"></div>
                <p>Registe-se para submeter e acompanhar os seus pedidos de credencial de estágio na Universidade Pedagógica de Maputo.</p>
            </div>
            <div class="side-footer">
                <span class="material-symbols-outlined">shield</span>
                Acesso institucional · FET 2026
            </div>
        </div>

        <!-- formulario -->
        <div class="auth-form-area">
            <div class="form-head">
                <h1>Criar conta</h1>
                <p>Preencha os seus dados institucionais.</p>
                <div class="gold-line"></div>
            </div>

            <?php if (isset($flash['erro_registo'])) : ?>
                <div class="mensagem-erro"><?php echo $flash['erro_registo']; ?></div>
            <?php endif; ?>
            <?php if (isset($flash['sucesso'])) : ?>
                <div class="mensagem-sucesso"><?php echo $flash['sucesso']; ?></div>
            <?php endif; ?>
            <?php if (isset($flash['erro'])) : ?>
                <div class="mensagem-erro"><?php echo $flash['erro']; ?></div>
            <?php endif; ?>

            <form action="" method="POST">
                <input type="hidden" name="token" value="<?php echo Token::generate(); ?>">

                <div class="field-group full">
                    <label class="field-label" for="nome">Nome Completo</label>
                    <div class="input-wrapper">
                        <span class="material-symbols-outlined input-icon">person</span>
                        <input class="input-field" id="nome" name="nome" placeholder="Ex: Agostinho Matsule Junior" type="text" value="<?php echo escape(Input::obter('nome')); ?>" />
                    </div>
                </div>
                <div class="field-group full">
                    <label class="field-label">Género</label>
                    <div style="display:flex; gap:24px; padding:6px 2px;">
                        <label style="display:flex; align-items:center; gap:8px; cursor:pointer;">
                            <input type="radio" name="genero" value="M" <?php echo (Input::obter('genero') === 'M') ? 'checked' : ''; ?>> Masculino
                        </label>
                        <label style="display:flex; align-items:center; gap:8px; cursor:pointer;">
                            <input type="radio" name="genero" value="F" <?php echo (Input::obter('genero') === 'F') ? 'checked' : ''; ?>> Feminino
                        </label>
                    </div>
                </div>

                <div class="field-group full">
                    <label class="field-label" for="email">Email</label>
                    <div class="input-wrapper">
                        <span class="material-symbols-outlined input-icon">mail</span>
                        <input class="input-field validar" data-tipo="email" id="email" name="email" placeholder="agostinho.estudante@up.ac.mz" type="email" value="<?php echo escape(Input::obter('email')); ?>" />
                    </div>
                    <small class="msg-ajuda" data-para="email" style="display:none;">Use o seu email academico, terminado em @up.ac.mz</small>
                </div>

                <div class="grid2">
                    <div class="field-group">
                        <label class="field-label" for="senha">Palavra-passe</label>
                        <div class="input-wrapper">
                            <span class="material-symbols-outlined input-icon">lock</span>
                            <input class="input-field validar" data-tipo="senha" id="senha" name="senha" placeholder="••••••••" type="password" />
                            <span class="material-symbols-outlined toggle-senha" onclick="alternarSenha('senha', this)">visibility</span>
                        </div>
                    </div>
                    <div class="field-group">
                        <label class="field-label" for="confirmar_senha">Confirmar</label>
                        <div class="input-wrapper">
                            <span class="material-symbols-outlined input-icon">lock</span>
                            <input class="input-field validar" data-tipo="confirmar" id="confirmar_senha" name="confirmar_senha" placeholder="••••••••" type="password" />
                            <span class="material-symbols-outlined toggle-senha" onclick="alternarSenha('confirmar_senha', this)">visibility</span>
                        </div>
                    </div>
                </div>

                <ul id="requisitos-senha" style="display:none;">
                    <li data-req="min"><span class="material-symbols-outlined">radio_button_unchecked</span> Pelo menos 8 caracteres</li>
                    <li data-req="letra"><span class="material-symbols-outlined">radio_button_unchecked</span> Pelo menos 1 letra</li>
                    <li data-req="especial"><span class="material-symbols-outlined">radio_button_unchecked</span> Pelo menos 1 caractere especial</li>
                </ul>

                <div class="grid2" style="margin-top:18px;">
                    <div class="field-group">
                        <label class="field-label" for="cod_estudante">Codigo de Estudante</label>
                        <div class="input-wrapper">
                            <span class="material-symbols-outlined input-icon">badge</span>
                            <input class="input-field validar" data-tipo="cod" id="cod_estudante" name="cod_estudante" placeholder="01.3456.2024" type="text" value="<?php echo escape(Input::obter('cod_estudante')); ?>" />
                        </div>
                        <small class="msg-ajuda" data-para="cod" style="display:none;">Formato esperado: xx.xxxx.xxxx (ex: 01.3456.2024)</small>
                    </div>
                    <div class="field-group">
                        <label class="field-label" for="ano_academico">Ano Académico</label>
                        <div class="input-wrapper">
                            <span class="material-symbols-outlined input-icon">calendar_today</span>
                            <select class="input-field" id="ano_academico" name="ano_academico">
                                <option value="">-- Escolha o ano --</option>
                                <?php for ($i = 1; $i <= 5; $i++) : ?>
                                    <option value="<?php echo $i; ?>" <?php echo ($ano_selecionado == $i) ? 'selected' : ''; ?>>
                                        <?php echo $i; ?>º Ano
                                    </option>
                                <?php endfor; ?>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="field-group full">
                    <label class="field-label" for="curso">Curso</label>
                    <div class="input-wrapper">
                        <span class="material-symbols-outlined input-icon">school</span>
                        <select class="input-field" id="curso" name="curso">
                            <option value="">-- Escolha um curso --</option>
                            <?php
                            $cursos = array(
                                'Licenciatura em Design e Multimédia',
                                'Licenciatura em Educação Visual e Geometria Descritiva',
                                'Licenciatura em Engenharia Agronómica',
                                'Licenciatura em Engenharia de Construção Civil',
                                'Licenciatura em Engenharia Electrónica e Telecomunicações',
                                'Licenciatura em Informática',
                                'Licenciatura em Informática Aplicada',
                                'Licenciatura em Tecnologia e Segurança de Alimentos'
                            );
                            foreach ($cursos as $curso) : ?>
                                <option value="<?php echo $curso; ?>" <?php echo ($curso_selecionado == $curso) ? 'selected' : ''; ?>>
                                    <?php echo $curso; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <button class="btn-primary" type="submit">Criar conta <span class="material-symbols-outlined">arrow_forward</span></button>
            </form>

            <div class="form-foot">
                Já tem conta? <a href="login.php">Entrar</a>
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

        /*
        document.addEventListener('DOMContentLoaded', function() {
            const regras = {
                email: v => /^[^@\s]+@[^@\s]+\.up\.ac\.mz$/.test(v),
                cod: v => /^\d{2}\.\d{4}\.\d{4}$/.test(v),
                senha: v => v.length >= 8 && /[A-Za-z]/.test(v) && /[^A-Za-z0-9]/.test(v),
                confirmar: v => v === document.getElementById('senha').value && v.length > 0
            };

            document.querySelectorAll('.validar').forEach(campo => {
                const tipo = campo.dataset.tipo;
                const wrapper = campo.closest('.input-wrapper');
                let tocado = false;

                campo.addEventListener('focus', () => {
                    tocado = true;
                    if (tipo === 'senha') document.getElementById('requisitos-senha').style.display = 'block';
                });

                campo.addEventListener('input', () => {
                    if (!tocado) return;
                    const valido = regras[tipo](campo.value);
                    wrapper.classList.toggle('valido', valido);
                    wrapper.classList.toggle('invalido', !valido);

                    const ajuda = document.querySelector('.msg-ajuda[data-para="' + tipo + '"]');
                    if (ajuda) ajuda.style.display = valido ? 'none' : 'block';

                    if (tipo === 'senha') {
                        const v = campo.value;
                        marcarReq('min', v.length >= 8);
                        marcarReq('letra', /[A-Za-z]/.test(v));
                        marcarReq('especial', /[^A-Za-z0-9]/.test(v));
                    }
                });
            });

            function marcarReq(req, ok) {
                const li = document.querySelector('#requisitos-senha li[data-req="' + req + '"]');
                if (!li) return;
                li.classList.toggle('cumprido', ok);
                li.querySelector('.material-symbols-outlined').textContent = ok ? 'check_circle' : 'radio_button_unchecked';
            }
        });
        */
    </script>
</body>

</html>