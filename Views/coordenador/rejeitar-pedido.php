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
        $motivo = trim(Input::obter('motivo_rejeicao'));
        if (empty($motivo)) {
            $erro = 'O motivo da rejeição é obrigatório.';
        } else {
            if (Pedido::rejeitar($id, $motivo)) {
                Session::flash('sucesso', "Pedido #$id rejeitado com sucesso.");
                Redirect::to('lista-pedido.php');
            } else {
                $erro = 'Erro ao rejeitar pedido. Tente novamente.';
            }
        }
    } else {
        $erro = 'Token de segurança inválido.';
    }
}

$pedido = Pedido::obter($id);
if (!$pedido) {
    Redirect::to(404);
}
?>
<!DOCTYPE html>
<html lang="pt">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rejeitar Pedido - SGCE</title>
    <link href="https://fonts.googleapis.com/css2?family=Public+Sans:wght@400;500;600;700;800;900&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #255dad;
            --primary-dim: #1151a0;
            --on-primary: #f7f7ff;
            --error: #9f403d;
            --error-container: #fe8983;
            --on-error-container: #752121;
            --on-surface: #293344;
            --on-surface-variant: #555f72;
            --outline: #717b8f;
            --outline-variant: #a8b2c7;
            --surface: #f9f9ff;
            --surface-container-low: #f0f3ff;
            --surface-container-lowest: #ffffff;
            --surface-container-high: #e0e8fb;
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
            background: linear-gradient(135deg, var(--error), var(--on-error-container));
            color: var(--on-primary);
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
            border: 1px solid var(--error-container);
            color: var(--on-error-container);
            border-radius: 10px;
            padding: 12px 16px;
            margin-bottom: 20px;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .grupo-campo {
            margin-bottom: 24px;
        }

        .grupo-campo label {
            display: block;
            font-family: 'Public Sans', sans-serif;
            font-weight: 600;
            font-size: 14px;
            margin-bottom: 8px;
            color: var(--on-surface);
        }

        .grupo-campo textarea {
            width: 100%;
            border: 1.5px solid var(--outline-variant);
            border-radius: 10px;
            padding: 12px 14px;
            font-family: 'Inter', sans-serif;
            font-size: 14px;
            color: var(--on-surface);
            resize: vertical;
            min-height: 110px;
            transition: border-color 0.2s, box-shadow 0.2s;
        }

        .grupo-campo textarea:focus {
            outline: none;
            border-color: var(--error);
            box-shadow: 0 0 0 3px rgba(159, 64, 61, 0.12);
        }

        .grupo-campo .ajuda {
            font-size: 12px;
            color: var(--on-surface-variant);
            margin-top: 6px;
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

        .btn-rejeitar {
            background-color: var(--error);
            color: var(--on-primary);
        }

        .btn-rejeitar:hover {
            background-color: var(--on-error-container);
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
            <span class="material-symbols-outlined">cancel</span>
            <div>
                <h1>Rejeitar Pedido</h1>
                <p>Indique o motivo para o estudante poder corrigir</p>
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

            <form method="post" action="">
                <input type="hidden" name="token" value="<?php echo Token::generate(); ?>">
                <input type="hidden" name="id" value="<?php echo $pedido['id']; ?>">

                <div class="grupo-campo">
                    <label for="motivo_rejeicao">Motivo da rejeição</label>
                    <textarea id="motivo_rejeicao" name="motivo_rejeicao" rows="4" required placeholder="Descreva por que o pedido está a ser rejeitado..."></textarea>
                    <p class="ajuda">Esta mensagem será mostrada ao estudante.</p>
                </div>

                <div class="area-acoes">
                    <a href="lista-pedido.php" class="btn btn-cancelar">
                        <span class="material-symbols-outlined" style="font-size:18px;">arrow_back</span>
                        Cancelar
                    </a>
                    <button type="submit" class="btn btn-rejeitar">
                        <span class="material-symbols-outlined" style="font-size:18px;">cancel</span>
                        Confirmar Rejeição
                    </button>
                </div>
            </form>
        </div>
    </div>
</body>

</html>