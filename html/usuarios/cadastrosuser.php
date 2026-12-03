<!DOCTYPE html>
<html lang="pt-BR" class="html-cadastro">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cadastro · NEXORA por rogf.software</title>

    <!-- Fontes Sofisticadas de Alta Performance -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="../css/style.css">

    <style>
        :root {
            --bg-principal: #F8FAFC;
            --bg-card: #FFFFFF;
            --bg-card-secundario: #F1F5F9;
            --borda: #CBD5E1;
            --texto-principal: #0F172A;
            --texto-secundario: #475569;
            --destaque-primario: #0284C7;
            --destaque-primario-hover: #0369A1;
            --destaque-secundario: #334155;
            --destaque-secundario-hover: #1E293B;
            --sucesso: #10B981;
            --erro: #EF4444;
            --fonte-principal: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
            --fonte-sofisticada: 'Space Grotesk', sans-serif;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body.body-cadastro {
            min-height: 100vh;
            background-color: var(--bg-principal);
            font-family: var(--fonte-principal);
            color: var(--texto-principal);
            display: flex;
            align-items: stretch;
            position: relative;
            overflow-x: hidden;
            -webkit-font-smoothing: antialiased;
        }

        /* ===== Botão de voltar flutuante ===== */
        .butao_cadastro {
            position: fixed;
            top: 24px;
            left: 24px;
            z-index: 100;
        }

        .butao_cadastro a {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: #FFFFFF;
            color: var(--texto-secundario);
            border: 1px solid var(--borda);
            padding: 9px 18px;
            border-radius: 999px;
            font-weight: 600;
            font-size: 0.88rem;
            text-decoration: none;
            box-shadow: 0 4px 12px rgba(15, 23, 42, 0.06);
            transition: all 0.2s ease;
        }

        .butao_cadastro a:hover {
            background: #FFFFFF;
            color: var(--destaque-primario);
            border-color: var(--destaque-primario);
            transform: translateX(-3px);
            box-shadow: 0 6px 16px rgba(2, 132, 199, 0.15);
        }

        /* ===== Coluna Visual Lateral (Desktop) ===== */
        .coluna_visual_cadastro {
            flex: 1 1 45%;
            max-width: 540px;
            min-height: 100vh;
            position: relative;
            background: #0F172A;
            overflow: hidden;
            display: flex;
            align-items: flex-end;
            padding: 48px;
        }

        .foto_cadastro {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
            opacity: 0.65;
            filter: contrast(1.05);
        }

        .visual_overlay_gradiente {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(180deg, rgba(15, 23, 42, 0.2) 0%, rgba(15, 23, 42, 0.85) 100%);
            z-index: 1;
        }

        .visual_info_box {
            position: relative;
            z-index: 2;
            color: #FFFFFF;
        }

        .visual_tag_empresa {
            font-family: var(--fonte-sofisticada);
            display: inline-block;
            font-size: 0.85rem;
            font-weight: 700;
            color: #38BDF8;
            letter-spacing: 0.05em;
            text-transform: uppercase;
            margin-bottom: 8px;
        }

        .visual_titulo_empresa {
            font-size: 1.8rem;
            font-weight: 800;
            line-height: 1.25;
            letter-spacing: -0.025em;
            color: #F8FAFC;
            margin-bottom: 8px;
        }

        .visual_desc_empresa {
            font-size: 0.95rem;
            line-height: 1.5;
            color: #94A3B8;
        }

        /* ===== Coluna Principal do Formulário ===== */
        .coluna_form_cadastro {
            flex: 1 1 55%;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 56px 24px;
            background-color: var(--bg-principal);
        }

        /* Card do Formulário */
        .form_cadastro {
            background-color: var(--bg-card);
            border: 1px solid var(--borda);
            border-radius: 20px;
            width: 100%;
            max-width: 440px;
            padding: 36px 32px 32px;
            display: flex;
            flex-direction: column;
            box-shadow: 0 10px 25px -5px rgba(15, 23, 42, 0.08), 0 8px 10px -6px rgba(15, 23, 42, 0.04);
            position: relative;
        }

        .header_card_cadastro {
            text-align: center;
            margin-bottom: 22px;
        }

        .brand_logo_wrap {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 12px;
            text-decoration: none;
        }

        .brand_icon_box {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 30px;
            height: 30px;
            border-radius: 7px;
            background: var(--destaque-primario);
            color: #FFFFFF;
            box-shadow: 0 2px 8px rgba(2, 132, 199, 0.35);
        }

        .brand_name_cadastro {
            font-family: var(--fonte-sofisticada);
            font-size: 1.25rem;
            font-weight: 700;
            letter-spacing: -0.035em;
            color: var(--texto-principal);
        }

        .brand_name_cadastro span {
            color: var(--destaque-primario);
        }

        .titulo_card_cadastro {
            color: var(--texto-principal);
            font-size: 1.7rem;
            font-weight: 800;
            letter-spacing: -0.025em;
            margin-bottom: 4px;
        }

        .subtitulo_card_cadastro {
            color: var(--texto-secundario);
            font-size: 0.88rem;
        }

        /* Banner de Alerta do Formulário */
        .alerta_validacao_topo {
            display: none;
            background: #FEF2F2;
            border: 1px solid #FCA5A5;
            color: #B91C1C;
            padding: 11px 14px;
            border-radius: 10px;
            font-size: 0.85rem;
            font-weight: 600;
            margin-bottom: 18px;
            animation: fadeIn 0.25s ease;
        }

        /* ===== Bloco de cada Campo ===== */
        .form-content-cadastro {
            display: flex;
            flex-direction: column;
            margin-bottom: 14px;
            position: relative;
        }

        .label-cadastro {
            font-size: 0.84rem;
            color: var(--destaque-secundario);
            margin-bottom: 6px;
            font-weight: 600;
        }

        /* ===== Inputs com feedback visual ===== */
        .input-cadastro {
            background-color: var(--bg-principal);
            border: 1.5px solid var(--borda);
            border-radius: 10px;
            padding: 11px 14px;
            font-size: 0.94rem;
            color: var(--texto-principal);
            font-family: var(--fonte-principal);
            outline: none;
            width: 100%;
            transition: all 0.2s ease;
        }

        .input-cadastro:focus {
            background-color: #FFFFFF;
            border-color: var(--destaque-primario);
            box-shadow: 0 0 0 3px rgba(2, 132, 199, 0.15);
        }

        .input-cadastro.valido {
            border-color: var(--destaque-primario) !important;
            background-color: #FFFFFF;
        }

        .input-cadastro.invalido {
            border-color: var(--erro) !important;
            background-color: #FEF2F2;
        }

        /* Wrap de senha com botão de visualização em ícone SVG de olhinho */
        .senha_wrap {
            position: relative;
            display: flex;
            align-items: center;
            width: 100%;
        }

        .senha_wrap input {
            padding-right: 44px;
        }

        .btn_toggle_senha {
            position: absolute;
            right: 8px;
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

        .btn_toggle_senha:hover {
            color: var(--destaque-primario);
            background: rgba(2, 132, 199, 0.08);
        }

        /* Mensagens de validação instantânea */
        .msg_campo {
            font-size: 0.78rem;
            font-weight: 600;
            margin-top: 4px;
            display: none;
            align-items: center;
            gap: 5px;
            animation: fadeIn 0.2s ease;
        }

        .msg_campo.ativa {
            display: inline-flex;
        }

        .msg_campo.erro {
            color: var(--erro);
        }

        .msg_campo.sucesso {
            color: var(--sucesso);
        }

        /* ===== Requisitos e Força da Senha ===== */
        .box_seguranca_senha {
            background: var(--bg-card-secundario);
            border: 1px solid var(--borda);
            border-radius: 12px;
            padding: 12px 14px;
            margin: 6px 0 14px;
        }

        .topo_forca_senha {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 6px;
        }

        .label_forca_titulo {
            font-size: 0.76rem;
            color: var(--texto-secundario);
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }

        .status_forca_texto {
            font-size: 0.8rem;
            font-weight: 700;
        }

        /* Barra de Força da Senha */
        .trilha_forca_senha {
            height: 5px;
            background: #CBD5E1;
            border-radius: 999px;
            overflow: hidden;
            margin-bottom: 10px;
        }

        .preenchimento_forca_senha {
            height: 100%;
            width: 0%;
            border-radius: 999px;
            transition: all 0.3s ease;
        }

        /* Checklist estilizado de regras */
        .lista_regras_senha {
            list-style: none;
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .item_regra_senha {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 0.79rem;
            font-weight: 600;
            color: var(--texto-secundario);
            transition: color 0.2s ease;
        }

        .icone_regra {
            width: 17px;
            height: 17px;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 0.65rem;
            font-weight: 900;
            background: #E2E8F0;
            color: #64748B;
            transition: all 0.25s ease;
            flex-shrink: 0;
        }

        /* Regra cumprida */
        .item_regra_senha.valido {
            color: #047857;
        }

        .item_regra_senha.valido .icone_regra {
            background: #10B981;
            color: #FFFFFF;
            box-shadow: 0 0 6px rgba(16, 185, 129, 0.4);
            transform: scale(1.05);
        }

        /* Regra inválida / pendente */
        .item_regra_senha.invalido {
            color: #B91C1C;
        }

        .item_regra_senha.invalido .icone_regra {
            background: #FEE2E2;
            color: #EF4444;
        }

        /* ===== Checkbox Empresário ===== */
        .box_checkbox_emp {
            display: flex;
            align-items: center;
            gap: 9px;
            margin: 4px 0 18px;
        }

        .box_checkbox_emp input[type="checkbox"] {
            width: 18px;
            height: 18px;
            accent-color: var(--destaque-primario);
            cursor: pointer;
        }

        .box_checkbox_emp label {
            font-size: 0.88rem;
            color: var(--texto-principal);
            font-weight: 600;
            cursor: pointer;
        }

        /* ===== Rodapé de Login ===== */
        .registro-cadastro {
            text-align: center;
            margin-bottom: 16px;
        }

        .login-cadastro {
            font-size: 0.88rem;
            color: var(--texto-secundario);
        }

        .login-cadastro a {
            color: var(--destaque-primario);
            font-weight: 700;
            text-decoration: none;
            transition: color 0.15s ease;
        }

        .login-cadastro a:hover {
            color: var(--destaque-primario-hover);
            text-decoration: underline;
        }

        /* ===== Botão Submit ===== */
        .submit-cadastro {
            background: var(--destaque-primario);
            color: #FFFFFF;
            border: none;
            border-radius: 10px;
            padding: 13px;
            font-size: 0.98rem;
            font-weight: 700;
            font-family: var(--fonte-principal);
            cursor: pointer;
            box-shadow: 0 4px 12px rgba(2, 132, 199, 0.25);
            transition: all 0.2s ease;
            width: 100%;
        }

        .submit-cadastro:hover {
            background: var(--destaque-primario-hover);
            transform: translateY(-1px);
            box-shadow: 0 6px 16px rgba(2, 132, 199, 0.35);
        }

        .submit-cadastro:active {
            transform: translateY(0);
        }

        /* Animação de tremor para erro de envio */
        @keyframes shakeForm {
            0%, 100% { transform: translateX(0); }
            20%, 60% { transform: translateX(-8px); }
            40%, 80% { transform: translateX(8px); }
        }

        .form_shake {
            animation: shakeForm 0.4s ease;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-3px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* Responsividade */
        @media (max-width: 960px) {
            .coluna_visual_cadastro {
                display: none;
            }
            .coluna_form_cadastro {
                flex: 1 1 100%;
                padding: 76px 18px 40px;
            }
            .form_cadastro {
                padding: 28px 22px;
            }
        }
    </style>
</head>
<body class="body-cadastro">

    <!-- Botão de Voltar -->
    <div class="butao_cadastro">
        <a href="../index.php">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                <line x1="19" y1="12" x2="5" y2="12"></line>
                <polyline points="12 19 5 12 12 5"></polyline>
            </svg>
            Voltar ao início
        </a>
    </div>

    <!-- Coluna Lateral com Imagem Conceitual -->
    <aside class="coluna_visual_cadastro" aria-hidden="true">
        <img src="../imagens/cabelo.png" alt="Espaço NEXORA" class="foto_cadastro">
        <div class="visual_overlay_gradiente"></div>
        <div class="visual_info_box">
            <span class="visual_tag_empresa">Plataforma NEXORA</span>
            <h2 class="visual_titulo_empresa">Gestão e estética em harmonia.</h2>
            <p class="visual_desc_empresa">Conectamos os melhores profissionais da beleza aos seus clientes de forma rápida, inteligente e profissional.</p>
        </div>
    </aside>

    <!-- Coluna com o Formulário de Cadastro -->
    <main class="coluna_form_cadastro">
        <form action="../saves/save_user.php" method="post" id="form" class="form_cadastro" enctype="multipart/form-data" novalidate>
            <div class="header_card_cadastro">
                <a href="../index.php" class="brand_logo_wrap">
                    <span class="brand_icon_box" aria-hidden="true">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="16 18 22 12 16 6"></polyline>
                            <polyline points="8 6 2 12 8 18"></polyline>
                        </svg>
                    </span>
                    <span class="brand_name_cadastro">rogf<span>.software</span></span>
                </a>
                <h1 class="titulo_card_cadastro">Criar Conta</h1>
                <p class="subtitulo_card_cadastro">Junte-se à plataforma <strong>NEXORA</strong></p>
            </div>

            <!-- Banner de erro caso tente enviar inválido -->
            <div id="alerta_erro_topo" class="alerta_validacao_topo" role="alert"></div>

            <!-- Campo Nome Completo -->
            <div class="form-content-cadastro">
                <label for="name" class="label-cadastro">Nome Completo</label>
                <input type="text" id="name" name="nome" class="input-cadastro" placeholder="Ex: Maria Silva" required autocomplete="name">
                <span id="msg_nome" class="msg_campo"></span>
            </div>

            <!-- Campo Email -->
            <div class="form-content-cadastro">
                <label for="email" class="label-cadastro">E-mail</label>
                <input type="email" id="email" name="email" class="input-cadastro" placeholder="Ex: maria@email.com" required autocomplete="email">
                <span id="msg_email" class="msg_campo"></span>
            </div>

            <!-- Campo Telefone com Máscara Dinâmica (Suporta 8 e 9 dígitos: (62) 98765-4321) -->
            <div class="form-content-cadastro">
                <label for="telefone" class="label-cadastro">Telefone / WhatsApp</label>
                <input type="tel" id="telefone" name="telefone" maxlength="15" class="input-cadastro" placeholder="(62) 98765-4321" required autocomplete="tel">
                <span id="msg_telefone" class="msg_campo"></span>
            </div>

            <!-- Campo Foto de perfil -->
            <div class="form-content-cadastro">
                <label for="prod_fotos" class="label-cadastro">Foto de perfil (opcional)</label>
                <input type="file" id="prod_fotos" name="prod_fotos" accept="image/jpeg,image/png,image/webp" class="input-cadastro">
            </div>

            <!-- Campo Senha com botão de olhinho SVG -->
            <div class="form-content-cadastro" style="margin-bottom: 6px;">
                <label for="senha" class="label-cadastro">Senha</label>
                <div class="senha_wrap">
                    <input type="password" id="senha" name="senha" class="input-cadastro" placeholder="Crie uma senha forte" required autocomplete="new-password">
                    <button type="button" id="btn_toggle_senha" class="btn_toggle_senha" aria-label="Mostrar ou ocultar senha">
                        <!-- Olho Aberto -->
                        <svg id="icone_olho_aberto" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                            <circle cx="12" cy="12" r="3"></circle>
                        </svg>
                        <!-- Olho Fechado (Slash) -->
                        <svg id="icone_olho_fechado" style="display: none;" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path>
                            <line x1="1" y1="1" x2="23" y2="23"></line>
                        </svg>
                    </button>
                </div>
            </div>

            <!-- Caixa estilizada com força e requisitos da senha -->
            <div class="box_seguranca_senha">
                <div class="topo_forca_senha">
                    <span class="label_forca_titulo">Segurança da senha:</span>
                    <span id="txt_forca_senha" class="status_forca_texto" style="color: #64748B;">Digite a senha</span>
                </div>
                
                <div class="trilha_forca_senha">
                    <div id="barra_forca_senha" class="preenchimento_forca_senha"></div>
                </div>

                <ul class="lista_regras_senha">
                    <li id="regra-quantidade" class="item_regra_senha">
                        <span class="icone_regra">✕</span>
                        <span>Mínimo de 8 caracteres</span>
                    </li>
                    <li id="regra-numero" class="item_regra_senha">
                        <span class="icone_regra">✕</span>
                        <span>Pelo menos 1 número (0 a 9)</span>
                    </li>
                    <li id="regra-maius" class="item_regra_senha">
                        <span class="icone_regra">✕</span>
                        <span>Pelo menos 1 letra maiúscula (A a Z)</span>
                    </li>
                </ul>
            </div>

            <!-- Checkbox Sou empresário -->
            <div class="box_checkbox_emp">
                <input type="checkbox" id="sou_emp" name="sou_emp">
                <label for="sou_emp">Cadastrar como Profissional / Salão</label>
            </div>

            <div class="registro-cadastro">
                <p class="login-cadastro">Já tem uma conta? <a href="../login.php">Acessar conta</a></p>
            </div>

            <input type="submit" value="Finalizar Cadastro" id="cadastro" class="submit-cadastro">
        </form>
    </main>

    <!-- JavaScript Avançado de Validação e Máscara -->
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        const form = document.getElementById('form');
        const alertaTopo = document.getElementById('alerta_erro_topo');

        const campoNome = document.getElementById('name');
        const msgNome = document.getElementById('msg_nome');

        const campoEmail = document.getElementById('email');
        const msgEmail = document.getElementById('msg_email');

        const campoTel = document.getElementById('telefone');
        const msgTel = document.getElementById('msg_telefone');

        const campoSenha = document.getElementById('senha');
        const btnToggleSenha = document.getElementById('btn_toggle_senha');
        const iconeAberto = document.getElementById('icone_olho_aberto');
        const iconeFechado = document.getElementById('icone_olho_fechado');
        const barraForca = document.getElementById('barra_forca_senha');
        const txtForca = document.getElementById('txt_forca_senha');

        const regraQtd = document.getElementById('regra-quantidade');
        const regraNum = document.getElementById('regra-numero');
        const regraMaius = document.getElementById('regra-maius');

        // ==========================================
        // 1. Alternar visualização da senha (Ícone Olho SVG)
        // ==========================================
        btnToggleSenha.addEventListener('click', function () {
            const ehPassword = campoSenha.type === 'password';
            campoSenha.type = ehPassword ? 'text' : 'password';
            if (ehPassword) {
                iconeAberto.style.display = 'none';
                iconeFechado.style.display = 'block';
                btnToggleSenha.setAttribute('aria-label', 'Ocultar senha');
            } else {
                iconeAberto.style.display = 'block';
                iconeFechado.style.display = 'none';
                btnToggleSenha.setAttribute('aria-label', 'Mostrar senha');
            }
        });

        // ==========================================
        // 2. Validação da Senha e Barra de Força
        // ==========================================
        function validarRegraItem(el, valida) {
            const icone = el.querySelector('.icone_regra');
            if (valida) {
                el.classList.remove('invalido');
                el.classList.add('valido');
                icone.textContent = '✓';
            } else {
                el.classList.remove('valido');
                el.classList.add('invalido');
                icone.textContent = '✕';
            }
        }

        function avaliarSenha() {
            const val = campoSenha.value;
            const tem8 = val.length >= 8;
            const temNum = /[0-9]/.test(val);
            const temMaius = /[A-Z]/.test(val);

            validarRegraItem(regraQtd, tem8);
            validarRegraItem(regraNum, temNum);
            validarRegraItem(regraMaius, temMaius);

            const pontuacao = (tem8 ? 1 : 0) + (temNum ? 1 : 0) + (temMaius ? 1 : 0);

            if (val.length === 0) {
                barraForca.style.width = '0%';
                txtForca.textContent = 'Digite a senha';
                txtForca.style.color = '#64748B';
                campoSenha.classList.remove('valido', 'invalido');
            } else if (pontuacao === 1) {
                barraForca.style.width = '33%';
                barraForca.style.backgroundColor = '#EF4444';
                txtForca.textContent = 'Fraca';
                txtForca.style.color = '#EF4444';
                campoSenha.classList.remove('valido');
                campoSenha.classList.add('invalido');
            } else if (pontuacao === 2) {
                barraForca.style.width = '66%';
                barraForca.style.backgroundColor = '#F59E0B';
                txtForca.textContent = 'Média';
                txtForca.style.color = '#F59E0B';
                campoSenha.classList.remove('valido');
                campoSenha.classList.add('invalido');
            } else if (pontuacao === 3) {
                barraForca.style.width = '100%';
                barraForca.style.backgroundColor = '#0284C7';
                txtForca.textContent = 'Forte';
                txtForca.style.color = '#0284C7';
                campoSenha.classList.remove('invalido');
                campoSenha.classList.add('valido');
            }

            return pontuacao === 3;
        }

        campoSenha.addEventListener('input', avaliarSenha);

        // ==========================================
        // 3. Validação de Email
        // ==========================================
        function validarEmail() {
            const val = campoEmail.value.trim();
            const regexEmail = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;
            const ehValido = regexEmail.test(val);

            if (val === '') {
                msgEmail.className = 'msg_campo';
                msgEmail.textContent = '';
                campoEmail.classList.remove('valido', 'invalido');
                return false;
            }

            if (ehValido) {
                msgEmail.className = 'msg_campo';
                msgEmail.textContent = '';
                campoEmail.classList.remove('invalido');
                campoEmail.classList.add('valido');
                return true;
            } else {
                msgEmail.className = 'msg_campo ativa erro';
                msgEmail.textContent = 'Digite um e-mail válido';
                campoEmail.classList.remove('valido');
                campoEmail.classList.add('invalido');
                return false;
            }
        }

        campoEmail.addEventListener('input', validarEmail);

        // ==========================================
        // 4. Validação de Nome Completo
        // ==========================================
        function validarNome() {
            const val = campoNome.value.trim();
            const partes = val.split(/\s+/).filter(p => p.length > 0);
            const ehValido = (partes.length >= 2 && val.length >= 5);

            if (val === '') {
                msgNome.className = 'msg_campo';
                msgNome.textContent = '';
                campoNome.classList.remove('valido', 'invalido');
                return false;
            }

            if (ehValido) {
                msgNome.className = 'msg_campo';
                msgNome.textContent = '';
                campoNome.classList.remove('invalido');
                campoNome.classList.add('valido');
                return true;
            } else {
                msgNome.className = 'msg_campo ativa erro';
                msgNome.textContent = 'Digite seu nome e sobrenome';
                campoNome.classList.remove('valido');
                campoNome.classList.add('invalido');
                return false;
            }
        }

        campoNome.addEventListener('input', validarNome);

        // ==========================================
        // 5. Máscara e Validação de Telefone
        // Suporta tanto 9 dígitos quanto 8 dígitos
        // ==========================================
        function aplicarMascaraTelefone(e) {
            let val = e.target.value.replace(/\D/g, '');
            if (val.length > 11) val = val.substring(0, 11);

            if (val.length > 10) {
                // (62) 98765-4321
                val = val.replace(/^(\d{2})(\d{5})(\d{4})$/, '($1) $2-$3');
            } else if (val.length > 5) {
                // (62) 8765-4321
                val = val.replace(/^(\d{2})(\d{4})(\d{0,4})$/, '($1) $2-$3');
            } else if (val.length > 2) {
                val = val.replace(/^(\d{2})(\d{0,5})$/, '($1) $2');
            } else if (val.length > 0) {
                val = val.replace(/^(\d*)$/, '($1');
            }

            e.target.value = val;
            validarTelefone();
        }

        function validarTelefone() {
            const numeros = campoTel.value.replace(/\D/g, '');
            const ehValido = (numeros.length >= 10 && numeros.length <= 11);

            if (campoTel.value.trim() === '') {
                msgTel.className = 'msg_campo';
                msgTel.textContent = '';
                campoTel.classList.remove('valido', 'invalido');
                return false;
            }

            if (ehValido) {
                msgTel.className = 'msg_campo';
                msgTel.textContent = '';
                campoTel.classList.remove('invalido');
                campoTel.classList.add('valido');
                return true;
            } else {
                msgTel.className = 'msg_campo ativa erro';
                msgTel.textContent = 'Digite o DDD e o número completo (8 ou 9 dígitos)';
                campoTel.classList.remove('valido');
                campoTel.classList.add('invalido');
                return false;
            }
        }

        campoTel.addEventListener('input', aplicarMascaraTelefone);

        // ==========================================
        // 6. Validação no Envio (Submit) com Tremor
        // ==========================================
        form.addEventListener('submit', function (e) {
            const nomeOk = validarNome();
            const emailOk = validarEmail();
            const telOk = validarTelefone();
            const senhaOk = avaliarSenha();

            if (!nomeOk || !emailOk || !telOk || !senhaOk) {
                e.preventDefault();

                // Dispara efeito de shake no formulário
                form.classList.remove('form_shake');
                void form.offsetWidth; // Força reflow
                form.classList.add('form_shake');

                // Exibe alerta visual no topo do card
                let motivos = [];
                if (!nomeOk) motivos.push('Nome completo (nome e sobrenome)');
                if (!emailOk) motivos.push('E-mail válido');
                if (!telOk) motivos.push('Telefone de contato válido');
                if (!senhaOk) motivos.push('Senha atendendo todos os 3 requisitos');

                alertaTopo.style.display = 'block';
                alertaTopo.textContent = 'Corrija os seguintes campos: ' + motivos.join(', ') + '.';

                // Foco no primeiro campo com erro
                if (!nomeOk) campoNome.focus();
                else if (!emailOk) campoEmail.focus();
                else if (!telOk) campoTel.focus();
                else if (!senhaOk) campoSenha.focus();
            } else {
                alertaTopo.style.display = 'none';
            }
        });
    });
    </script>
</body>
</html>
