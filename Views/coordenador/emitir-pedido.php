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

$erro = '';

if (Input::existe()) {
    if (Token::check(Input::obter('token'))) {
        if (Pedido::emitir($id)) {
            Redirect::to('gerar-credencial.php?id=' . $id);
        } else {
            Session::flash('erro', 'Não foi possível emitir o pedido.');
            Redirect::to('lista-pedido.php');
        }
    } else {
        $erro = 'Token de segurança inválido.';
    }
}

$pedido = Pedido::obter($id);
if (!$pedido) {
    Redirect::to(404);
}

// emitir() so actua sobre pedidos 'submetido'
$podeEmitir = ($pedido['estado'] === 'submetido');
?>
<!DOCTYPE html>
<html lang="pt">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Emitir Credencial - SGCE</title>
    <link href="https://fonts.googleapis.com/css2?family=Public+Sans:wght@400;500;600;700;800;900&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #255dad;
            --success: #1f7a4d;
            --success-dim: #155c39;
            --on-success: #f7fff9;
            --success-container: #b8e6cb;
            --on-success-container: #0d4427;
            --on-surface: #293344;
            --on-surface-variant: #555f72;
            --outline-variant: #a8b2c7;
            --surface: #f9f9ff;
            --surface-container-low: #f0f3ff;
            --surface-container-lowest: #ffffff;
            --warn: #8a6d12;
            --warn-container: #fdeecb;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: var(--surface);
            color: var(--on-surface);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
        }

        .cartao {
            background-color: var(--surface-container-lowest);
            border-radius: 16px;
            box-shadow: 0 10px 40px rgba(41, 51, 68, 0.08);
            width: 100%;
            max-width: 520px;
            overflow: hidden;
        }

        .cabecalho {
            background: linear-gradient(135deg, var(--success), var(--on-success-container));
            color: var(--on-success);
            padding: 24px 28px;
            display: flex;
            align-items: center;
            gap: 14px;
        }

        .cabecalho .material-symbols-outlined {
            font-size: 32px;
        }

        .cabecalho h1 {
            font-family: 'Public Sans', sans-serif;
            font-size: 22px;
            font-weight: 800;
            line-height: 1.2;
        }

        .cabecalho p {
            font-size: 13px;
            opacity: 0.9;
            margin-top: 2px;
        }

        .corpo {
            padding: 28px;
        }

        .info-pedido {
            background-color: var(--surface-container-low);
            border-radius: 12px;
            padding: 16px 18px;
            margin-bottom: 24px;
        }

        .info-linha {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 14px;
            padding: 6px 0;
        }

        .info-linha .material-symbols-outlined {
            font-size: 18px;
            color: var(--primary);
        }

        .info-linha .rotulo {
            color: var(--on-surface-variant);
            min-width: 90px;
        }

        .info-linha .valor {
            font-weight: 600;
            color: var(--on-surface);
        }

        .alerta-erro {
            background-color: rgba(159, 64, 61, 0.1);
            border: 1px solid #fe8983;
            color: #752121;
            border-radius: 10px;
            padding: 12px 16px;
            margin-bottom: 20px;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .alerta-aviso {
            background-color: var(--warn-container);
            border: 1px solid #f0d68a;
            color: var(--warn);
            border-radius: 10px;
            padding: 12px 16px;
            margin-bottom: 20px;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .confirmacao {
            font-size: 14px;
            color: var(--on-surface-variant);
            margin-bottom: 24px;
            line-height: 1.5;
        }

        .area-acoes {
            display: flex;
            gap: 12px;
            justify-content: flex-end;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            border: none;
            border-radius: 10px;
            padding: 12px 22px;
            font-family: 'Public Sans', sans-serif;
            font-weight: 600;
            font-size: 14px;
            cursor: pointer;
            text-decoration: none;
            transition: background-color 0.2s, transform 0.1s;
        }

        .btn:active {
            transform: scale(0.98);
        }

        .btn-emitir {
            background-color: var(--success);
            color: var(--on-success);
        }

        .btn-emitir:hover {
            background-color: var(--success-dim);
        }

        .btn-cancelar {
            background-color: transparent;
            color: var(--on-surface-variant);
            border: 1.5px solid var(--outline-variant);
        }

        .btn-cancelar:hover {
            background-color: var(--surface-container-low);
        }

        @media (max-width: 540px) {
            .area-acoes {
                flex-direction: column-reverse;
            }

            .btn {
                justify-content: center;
            }
        }
    </style>
</head>

<body>
    <div class="cartao">
        <div class="cabecalho">
            <span class="material-symbols-outlined">verified</span>
            <div>
                <h1>Emitir Credencial</h1>
                <p>Confirme a emissão da credencial de estágio</p>
            </div>
        </div>

        <div class="corpo">
            <div class="info-pedido">
                <div class="info-linha">
                    <span class="material-symbols-outlined">person</span>
                    <span class="rotulo">Estudante</span>
                    <span class="valor"><?php echo htmlspecialchars($pedido['nome']); ?></span>
                </div>
                <div class="info-linha">
                    <span class="material-symbols-outlined">business</span>
                    <span class="rotulo">Empresa</span>
                    <span class="valor"><?php echo htmlspecialchars($pedido['empresa']); ?></span>
                </div>
            </div>

            <?php if (!empty($erro)) : ?>
                <div class="alerta-erro">
                    <span class="material-symbols-outlined" style="font-size:18px;">error</span>
                    <?php echo htmlspecialchars($erro); ?>
                </div>
            <?php endif; ?>

            <?php if ($podeEmitir) : ?>
                <p class="confirmacao">
                    Ao confirmar, este pedido passa ao estado <strong>emitido</strong> e a credencial
                    fica disponível para o estudante. Esta ação não pode ser desfeita.
                </p>

                <form method="post" action="">
                    <input type="hidden" name="token" value="<?php echo Token::generate(); ?>">
                    <input type="hidden" name="id" value="<?php echo $pedido['id']; ?>">

                    <div class="area-acoes">
                        <a href="lista-pedido.php" class="btn btn-cancelar">
                            <span class="material-symbols-outlined" style="font-size:18px;">arrow_back</span>
                            Cancelar
                        </a>
                        <button type="submit" class="btn btn-emitir">
                            <span class="material-symbols-outlined" style="font-size:18px;">task_alt</span>
                            Confirmar Emissão
                        </button>
                    </div>
                </form>
            <?php else : ?>
                <div class="alerta-aviso">
                    <span class="material-symbols-outlined" style="font-size:18px;">info</span>
                    Este pedido está no estado "<?php echo htmlspecialchars($pedido['estado']); ?>" e só é
                    possível emitir credenciais de pedidos submetidos.
                </div>

                <div class="area-acoes">
                    <a href="lista-pedido.php" class="btn btn-cancelar">
                        <span class="material-symbols-outlined" style="font-size:18px;">arrow_back</span>
                        Voltar à lista
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>

</html>