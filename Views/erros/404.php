<!DOCTYPE html>
<html lang="pt">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Página não encontrada — SGCE</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            background: #ffffff;
            color: #1a2634;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
        }

        .conteudo {
            text-align: center;
            max-width: 420px;
        }

        .codigo {
            font-size: 96px;
            font-weight: 700;
            line-height: 1;
            color: #255dad;
            letter-spacing: -2px;
        }

        h1 {
            font-size: 22px;
            font-weight: 600;
            margin-top: 16px;
        }

        p {
            color: #6b7280;
            font-size: 15px;
            line-height: 1.6;
            margin-top: 10px;
        }

        .accoes {
            margin-top: 28px;
            display: flex;
            gap: 12px;
            justify-content: center;
            flex-wrap: wrap;
        }

        .btn {
            display: inline-block;
            padding: 10px 20px;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 500;
            text-decoration: none;
            transition: background 0.15s, border-color 0.15s;
        }

        .btn-principal {
            background: #255dad;
            color: #ffffff;
        }

        .btn-principal:hover {
            background: #1d4a8c;
        }

        .btn-secundario {
            color: #374151;
            border: 1px solid #d1d5db;
        }

        .btn-secundario:hover {
            border-color: #9ca3af;
        }
    </style>
</head>

<body>
    <div class="conteudo">
        <div class="codigo">404</div>
        <h1>Página não encontrada</h1>
        <p>O endereço que procura não existe ou foi movido.</p>
        <div class="accoes">
            <a href="../../index.php" class="btn btn-principal">Voltar ao início</a>
            <a href="javascript:history.back()" class="btn btn-secundario">Voltar atrás</a>
        </div>
    </div>
</body>

</html>