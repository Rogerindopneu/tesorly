<?php
ob_start();
session_start();
require_once "funcoes.php";

$erroLogin = '';

if (isset($_POST['enviar'])) {
    $email = trim($_POST['email'] ?? '');
    $senha = $_POST['senha'] ?? '';

    $sucesso = login($conexao, $email, $senha);

    if ($sucesso === true) {
        header("Location: app/index.php");
        exit;
    } else {
        $erroLogin = 'E-mail ou senha incorretos. Tente novamente.';
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Entrar - NEXORA</title>
    <link rel="icon" href="nexora-logo/nexora-logo/favicon.ico" sizes="any">
    <link rel="icon" type="image/svg+xml" href="nexora-logo/nexora-logo/svg/icone-cor-fundo-claro.svg">
    <link rel="apple-touch-icon" sizes="180x180" href="nexora-logo/nexora-logo/png/app-icone/app-icone-azul-180px.png">
    <link rel="stylesheet" href="css/style.css">
    <style>
        .login_body {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background-color: #F8FAFC;
            padding: 24px 16px;
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            color: #0F172A;
        }

        .login_card_box {
            background-color: #FFFFFF;
            border: 1px solid #CBD5E1;
            border-radius: 18px;
            width: 100%;
            max-width: 420px;
            padding: 36px 30px;
            display: flex;
            flex-direction: column;
            box-shadow: 0 10px 25px -5px rgba(15, 23, 42, 0.08), 0 8px 10px -6px rgba(15, 23, 42, 0.04);
        }

        .login_brand_header {
            text-align: center;
            margin-bottom: 24px;
        }

        .login_brand_logo {
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: transform 0.2s ease;
        }

        .login_brand_logo:hover {
            transform: translateY(-1px);
        }

        .login_brand_logo_img {
            height: 36px;
            width: auto;
            display: block;
        }

        .login_subtitle {
            font-size: 0.9rem;
            color: #475569;
            margin-top: 10px;
        }

        .login_alerta_erro {
            background-color: #FEF2F2;
            border: 1px solid #FCA5A5;
            color: #B91C1C;
            font-size: 0.85rem;
            font-weight: 600;
            padding: 10px 14px;
            border-radius: 10px;
            margin-bottom: 18px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .login_label {
            font-size: 0.84rem;
            color: #334155;
            margin-bottom: 6px;
            margin-top: 14px;
            font-weight: 600;
            display: block;
        }

        .login_label:first-of-type {
            margin-top: 0;
        }

        .login_input {
            background-color: #F8FAFC;
            border: 1.5px solid #CBD5E1;
            border-radius: 10px;
            padding: 12px 14px;
            font-size: 0.95rem;
            color: #0F172A;
            outline: none;
            width: 100%;
            box-sizing: border-box;
            transition: all 0.2s ease;
        }

        .login_input:focus {
            background-color: #FFFFFF;
            border-color: #0284C7;
            box-shadow: 0 0 0 3px rgba(2, 132, 199, 0.15);
        }

        /* Wrapper do campo de senha com botão do olho */
        .login_campo_senha_wrap {
            position: relative;
            width: 100%;
            display: flex;
            align-items: center;
        }

        .login_campo_senha_wrap .login_input {
            padding-right: 44px;
        }

        .login_btn_olho {
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            background: transparent;
            border: none;
            cursor: pointer;
            padding: 6px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #64748B;
            border-radius: 6px;
            transition: color 0.18s ease, background 0.18s ease;
            -webkit-tap-highlight-color: transparent;
        }

        .login_btn_olho:hover,
        .login_btn_olho:focus-visible {
            color: #0284C7;
            background: #F1F5F9;
            outline: none;
        }

        .login_btn_olho svg {
            width: 20px;
            height: 20px;
            display: block;
        }

        .login_button {
            background-color: #0284C7;
            color: #FFFFFF;
            border: none;
            border-radius: 10px;
            padding: 13px;
            font-size: 0.98rem;
            font-weight: 700;
            cursor: pointer;
            margin-top: 22px;
            width: 100%;
            transition: background-color 0.2s ease, transform 0.15s ease;
        }

        .login_button:hover {
            background-color: #0369A1;
            transform: translateY(-1px);
        }

        .login_button:active {
            transform: translateY(0);
        }

        .login_rodape_links {
            margin-top: 22px;
            text-align: center;
            font-size: 0.88rem;
            color: #475569;
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .login_rodape_links a {
            color: #0284C7;
            font-weight: 600;
            text-decoration: none;
        }

        .login_rodape_links a:hover {
            text-decoration: underline;
        }

        .link_voltar_home {
            color: #64748B !important;
            font-size: 0.82rem;
            font-weight: 500 !important;
        }
    </style>
</head>
<body class="login_body">

    <div class="login_card_box">
        <div class="login_brand_header">
            <a href="index.php" class="login_brand_logo" aria-label="NEXORA">
                <img src="nexora-logo/nexora-logo/svg/horizontal-cor-fundo-claro.svg" alt="NEXORA" class="login_brand_logo_img">
            </a>
            <p class="login_subtitle">Acesse sua conta para continuar</p>
        </div>

        <?php if (!empty($erroLogin)): ?>
            <div class="login_alerta_erro" role="alert">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                <span><?= htmlspecialchars($erroLogin) ?></span>
            </div>
        <?php endif; ?>

        <form method="POST" action="login.php">
            <label class="login_label" for="email">E-mail:</label>
            <input type="email" id="email" name="email" required autocomplete="email" class="login_input" placeholder="seu@email.com">

            <label class="login_label" for="senha">Senha:</label>
            <div class="login_campo_senha_wrap">
                <input type="password" name="senha" required id="senha" class="login_input" placeholder="Sua senha de acesso" autocomplete="current-password">
                <button type="button" id="btn_toggle_senha_login" class="login_btn_olho" aria-label="Mostrar ou ocultar senha" title="Mostrar ou ocultar senha">
                    <!-- Ícone Olho Aberto -->
                    <svg class="icone_olho_aberto" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                        <circle cx="12" cy="12" r="3"></circle>
                    </svg>
                    <!-- Ícone Olho Fechado (com traço) -->
                    <svg class="icone_olho_fechado" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="display: none;">
                        <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path>
                        <line x1="1" y1="1" x2="23" y2="23"></line>
                    </svg>
                </button>
            </div>

            <button type="submit" name="enviar" class="login_button">Entrar no NEXORA</button>

            <div class="login_rodape_links">
                <p>Ainda não tem conta? <a href="usuarios/cadastrosuser.php">Cadastre-se</a></p>
                <a href="index.php" class="link_voltar_home">← Voltar para a página inicial</a>
            </div>
        </form>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function () {
        const btnToggle = document.getElementById('btn_toggle_senha_login');
        const inputSenha = document.getElementById('senha');
        if (btnToggle && inputSenha) {
            btnToggle.addEventListener('click', function (e) {
                e.preventDefault();
                const ehPassword = (inputSenha.type === 'password');
                inputSenha.type = ehPassword ? 'text' : 'password';

                const olhoAberto = btnToggle.querySelector('.icone_olho_aberto');
                const olhoFechado = btnToggle.querySelector('.icone_olho_fechado');
                if (olhoAberto && olhoFechado) {
                    olhoAberto.style.display = ehPassword ? 'none' : 'block';
                    olhoFechado.style.display = ehPassword ? 'block' : 'none';
                }
            });
        }
    });
    </script>
</body>
</html>
