<?php
// Carrega avaliações reais se a conexão com o banco estiver disponível
$comentariosIndex = [];
if (file_exists(__DIR__ . '/conexao.php') && file_exists(__DIR__ . '/funcoes.php')) {
    try {
        @include_once __DIR__ . '/conexao.php';
        @include_once __DIR__ . '/funcoes.php';
        if (isset($conexao) && $conexao instanceof mysqli && !$conexao->connect_error) {
            if (function_exists('listarcomentarios')) {
                $comentariosIndex = listarcomentarios($conexao, 6);
            }
        }
    } catch (Throwable $t) {
        $comentariosIndex = [];
    }
}
$vTime = time();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NEXORA · por rogf.software</title>

    <!-- Identidade Visual & Favicons NEXORA -->
    <link rel="icon" href="nexora-logo/nexora-logo/favicon.ico" sizes="any">
    <link rel="icon" type="image/svg+xml" href="nexora-logo/nexora-logo/svg/icone-cor-fundo-claro.svg">
    <link rel="apple-touch-icon" sizes="180x180" href="nexora-logo/nexora-logo/png/app-icone/app-icone-azul-180px.png">

    <!-- Fontes Sofisticadas de Alta Performance -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Space+Grotesk:wght@500;600;700&family=Syne:wght@700;800&display=swap" rel="stylesheet">

    <!-- CSS Externo com Cache-Buster -->
    <link rel="stylesheet" href="css/style.css?v=<?= $vTime ?>">
    <link rel="stylesheet" href="css/home.css?v=<?= $vTime ?>">

    <!-- CSS Incorporado Crítico: Garante renderização 100% perfeita independente de cache -->
    <style>
        :root {
            --bg-principal: #F8FAFC;
            --bg-card: #F1F5F9;
            --borda: #CBD5E1;
            --texto-principal: #0F172A;
            --texto-secundario: #475569;
            --destaque-primario: #0284C7;
            --destaque-primario-hover: #0369A1;
            --destaque-secundario: #334155;
            --destaque-secundario-hover: #1E293B;
            --fonte-titulos: 'Plus Jakarta Sans', system-ui, sans-serif;
            --fonte-sofisticada: 'Space Grotesk', 'Syne', sans-serif;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        html {
            scroll-behavior: smooth;
            background-color: var(--bg-principal);
        }

        body.body_index {
            background-color: var(--bg-principal);
            color: var(--texto-principal);
            font-family: var(--fonte-titulos);
            line-height: 1.5;
            overflow-x: hidden;
            -webkit-font-smoothing: antialiased;
        }

        /* Barra de Progresso Superior */
        .scroll_progress_index {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 3px;
            background: linear-gradient(90deg, #0284C7, #38BDF8);
            transform-origin: 0 50%;
            transform: scaleX(0);
            z-index: 1000;
            pointer-events: none;
        }

        /* Cabeçalho Tecnológico com Fonte Sofisticada */
        .header_index {
            position: sticky;
            top: 0;
            z-index: 500;
            background: rgba(248, 250, 252, 0.94);
            -webkit-backdrop-filter: blur(16px);
            backdrop-filter: blur(16px);
            border-bottom: 1px solid var(--borda);
            padding: 16px 48px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
        }

        .brand_index {
            display: inline-flex;
            align-items: center;
            gap: 12px;
            text-decoration: none;
        }

        .brand_logo_nexora_header {
            height: 30px;
            width: auto;
            display: block;
            transition: transform 0.2s ease;
        }

        .brand_index:hover .brand_logo_nexora_header {
            transform: translateY(-1px);
        }

        .brand_divider_index {
            width: 1px;
            height: 20px;
            background: var(--borda);
            flex-shrink: 0;
        }

        .brand_sub_rogf {
            font-family: var(--fonte-sofisticada);
            font-size: 0.85rem;
            font-weight: 600;
            letter-spacing: -0.02em;
            color: var(--texto-secundario);
            white-space: nowrap;
        }

        .brand_sub_rogf strong {
            color: var(--texto-principal);
            font-weight: 700;
        }

        .brand_sub_rogf span {
            color: var(--destaque-primario);
        }

        .carrossel_badge_icone {
            width: 16px;
            height: 16px;
            display: block;
            flex-shrink: 0;
        }

        .hero_logo_lockup {
            height: 36px;
            width: auto;
            display: block;
            margin-bottom: 18px;
        }

        .footer_logo_nexora {
            height: 32px;
            width: auto;
            display: inline-block;
            margin-bottom: 14px;
        }

        .nav_list_index {
            display: flex;
            list-style: none;
            gap: 32px;
        }

        .nav_list_index a {
            font-size: 0.92rem;
            font-weight: 600;
            color: var(--texto-secundario);
            text-decoration: none;
            transition: color 0.2s ease;
        }

        .nav_list_index a:hover {
            color: var(--destaque-primario);
        }

        .btn_topo_acesso {
            background: var(--destaque-primario);
            color: #FFFFFF;
            font-size: 0.88rem;
            font-weight: 700;
            padding: 9px 20px;
            border-radius: 8px;
            text-decoration: none;
            transition: all 0.2s ease;
            box-shadow: 0 2px 8px rgba(2, 132, 199, 0.25);
        }

        .btn_topo_acesso:hover {
            background: var(--destaque-primario-hover);
            transform: translateY(-1px);
        }

        /* =========================================================
           CARROSSEL INTERATIVO DE ALTA PERFORMANCE (TOPO DA PÁGINA)
           ========================================================= */
        .carrossel_secao_index {
            position: relative;
            width: 100%;
            background: var(--bg-principal);
            border-bottom: 1px solid var(--borda);
            padding: 40px 20px 48px;
            overflow: hidden;
        }

        .carrossel_topo_intro {
            text-align: center;
            max-width: 820px;
            margin: 0 auto 28px;
        }

        .carrossel_badge_intro {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: var(--bg-card);
            color: var(--destaque-secundario);
            border: 1px solid var(--borda);
            border-radius: 999px;
            padding: 6px 18px;
            font-size: 0.8rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            margin-bottom: 12px;
        }

        .carrossel_badge_intro .ponto_ativo {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: var(--destaque-primario);
            box-shadow: 0 0 8px rgba(2, 132, 199, 0.7);
        }

        .carrossel_titulo_intro {
            font-size: 2.4rem;
            font-weight: 800;
            color: var(--texto-principal);
            letter-spacing: -0.03em;
            margin-bottom: 10px;
        }

        .carrossel_sub_intro {
            font-size: 1.02rem;
            color: var(--texto-secundario);
            line-height: 1.6;
        }

        /* Trilha com scroll horizontal, touch swipe e mouse drag */
        .carrossel_viewport {
            position: relative;
            width: 100%;
            max-width: 1240px;
            margin: 0 auto;
            padding: 0 54px;
        }

        .carrossel_trilha {
            display: flex;
            gap: 24px;
            overflow-x: auto;
            scroll-snap-type: x mandatory;
            scroll-behavior: smooth;
            -webkit-overflow-scrolling: touch;
            padding: 12px 6px 20px;
            cursor: grab;
            user-select: none;
            scrollbar-width: none;
        }

        .carrossel_trilha::-webkit-scrollbar {
            display: none;
        }

        .carrossel_trilha.arrastando {
            cursor: grabbing;
            scroll-snap-type: none;
            scroll-behavior: auto;
        }

        /* Card do Slide */
        .slide_card {
            flex: 0 0 100%;
            scroll-snap-align: center;
            background: var(--bg-card);
            border: 1.5px solid var(--borda);
            border-radius: 24px;
            padding: 44px 50px;
            display: grid;
            grid-template-columns: 1.15fr 0.85fr;
            align-items: center;
            gap: 36px;
            min-height: 460px;
            box-shadow: 0 12px 30px -10px rgba(15, 23, 42, 0.08);
            position: relative;
            overflow: hidden;
            transition: transform 0.25s ease, box-shadow 0.25s ease;
        }

        .slide_card:hover {
            box-shadow: 0 18px 40px -10px rgba(15, 23, 42, 0.12);
        }

        .slide_info_col {
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            gap: 16px;
            z-index: 2;
        }

        .slide_tag {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: #FFFFFF;
            color: var(--destaque-primario);
            border: 1px solid var(--borda);
            font-size: 0.78rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            padding: 5px 14px;
            border-radius: 999px;
        }

        .slide_titulo {
            font-size: 2.3rem;
            font-weight: 800;
            color: var(--texto-principal);
            line-height: 1.18;
            letter-spacing: -0.025em;
        }

        .slide_desc {
            font-size: 1.05rem;
            line-height: 1.6;
            color: var(--texto-secundario);
            max-width: 480px;
        }

        .slide_botoes {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
            margin-top: 10px;
        }

        .btn_slide_primario {
            background: var(--destaque-primario);
            color: #FFFFFF;
            font-weight: 700;
            font-size: 0.95rem;
            padding: 13px 26px;
            border-radius: 10px;
            text-decoration: none;
            transition: all 0.2s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            box-shadow: 0 4px 12px rgba(2, 132, 199, 0.28);
        }

        .btn_slide_primario:hover {
            background: var(--destaque-primario-hover);
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(2, 132, 199, 0.36);
        }

        .btn_slide_secundario {
            background: var(--destaque-secundario);
            color: #FFFFFF;
            font-weight: 600;
            font-size: 0.95rem;
            padding: 13px 24px;
            border-radius: 10px;
            text-decoration: none;
            transition: all 0.2s ease;
        }

        .btn_slide_secundario:hover {
            background: var(--destaque-secundario-hover);
            transform: translateY(-2px);
        }

        /* Coluna da Imagem Transparente */
        .slide_imagem_col {
            position: relative;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100%;
            min-height: 380px;
        }

        .slide_imagem_recorte {
            width: auto;
            max-height: 420px;
            max-width: 100%;
            object-fit: contain;
            filter: drop-shadow(0 18px 36px rgba(15, 23, 42, 0.16));
            transition: transform 0.35s ease;
            pointer-events: none;
        }

        .slide_card:hover .slide_imagem_recorte {
            transform: scale(1.03);
        }

        /* Botões Flutuantes de Navegação */
        .carrossel_btn_nav {
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            width: 48px;
            height: 48px;
            border-radius: 50%;
            background: #FFFFFF;
            border: 1.5px solid var(--borda);
            color: var(--texto-principal);
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            box-shadow: 0 6px 18px rgba(15, 23, 42, 0.1);
            transition: all 0.2s ease;
            z-index: 10;
        }

        .carrossel_btn_nav:hover {
            background: var(--destaque-primario);
            color: #FFFFFF;
            border-color: var(--destaque-primario);
            transform: translateY(-50%) scale(1.08);
        }

        .carrossel_btn_prev { left: 4px; }
        .carrossel_btn_next { right: 4px; }

        /* Pílulas Indicadoras */
        .carrossel_indicadores {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 8px;
            margin-top: 22px;
        }

        .carrossel_dot {
            width: 10px;
            height: 10px;
            border-radius: 999px;
            background: var(--borda);
            border: none;
            cursor: pointer;
            padding: 0;
            transition: all 0.25s ease;
        }

        .carrossel_dot.ativo {
            width: 32px;
            background: var(--destaque-primario);
        }

        .carrossel_scroll_down {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            margin: 20px auto 0;
            color: var(--texto-secundario);
            font-size: 0.88rem;
            font-weight: 600;
            text-decoration: none;
            transition: color 0.2s ease;
        }

        .carrossel_scroll_down:hover {
            color: var(--destaque-primario);
        }

        .carrossel_scroll_down svg {
            animation: puloSuave 1.5s infinite;
        }

        @keyframes puloSuave {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(4px); }
        }

        /* =========================================================
           SEÇÕES INSTITUCIONAIS: HERO, RECURSOS, DEPOIMENTOS, EQUIPE
           ========================================================= */

        /* Hero */
        .hero_index {
            padding: 72px 48px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 48px;
            border-bottom: 1px solid var(--borda);
            background: #FFFFFF;
        }

        .hero_text_index {
            flex: 1 1 480px;
            max-width: 540px;
        }

        .hero_tagline_index {
            font-size: 1.15rem;
            color: var(--texto-secundario);
            line-height: 1.6;
            margin: 18px 0 32px;
        }

        .hero_buttons_index {
            display: flex;
            gap: 16px;
        }

        .btn_primary_index {
            background: var(--destaque-primario);
            color: #FFFFFF;
            padding: 13px 28px;
            border-radius: 10px;
            font-weight: 700;
            text-decoration: none;
            transition: all 0.2s ease;
        }

        .btn_primary_index:hover {
            background: var(--destaque-primario-hover);
            transform: translateY(-2px);
        }

        .btn_outline_index {
            background: var(--bg-card);
            color: var(--destaque-secundario);
            border: 1.5px solid var(--borda);
            padding: 13px 28px;
            border-radius: 10px;
            font-weight: 700;
            text-decoration: none;
            transition: all 0.2s ease;
        }

        .btn_outline_index:hover {
            background: #E2E8F0;
            transform: translateY(-2px);
        }

        .hero_image_index {
            flex: 1 1 600px;
            max-width: 700px;
        }

        .hero_banner_img_index {
            width: 100%;
            border-radius: 18px;
            border: 1px solid var(--borda);
            box-shadow: 0 20px 40px -15px rgba(15, 23, 42, 0.12);
        }

        /* Funcionalidades */
        .features_index {
            padding: 88px 48px;
            max-width: 1180px;
            margin: 0 auto;
        }

        .features_title_index {
            font-size: 2rem;
            font-weight: 800;
            color: var(--texto-principal);
            margin-bottom: 40px;
            letter-spacing: -0.02em;
        }

        .features_arrow_index {
            color: var(--destaque-primario);
        }

        .features_grid_index {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 24px;
        }

        .feature_card_index {
            background: var(--bg-card);
            border: 1px solid var(--borda);
            border-radius: 18px;
            padding: 32px 28px;
            box-shadow: 0 4px 14px rgba(15, 23, 42, 0.04);
            transition: transform 0.2s ease;
        }

        .feature_card_index:hover {
            transform: translateY(-3px);
        }

        .feature_card_title_index {
            font-size: 1.15rem;
            font-weight: 700;
            color: var(--texto-principal);
            margin-bottom: 10px;
        }

        .feature_card_text_index {
            font-size: 0.95rem;
            line-height: 1.6;
            color: var(--texto-secundario);
        }

        /* Depoimentos */
        .comments_index {
            padding: 88px 48px;
            background: #FFFFFF;
            border-top: 1px solid var(--borda);
            border-bottom: 1px solid var(--borda);
        }

        .comments_title_index {
            font-size: 2rem;
            font-weight: 800;
            text-align: center;
            color: var(--texto-principal);
            margin-bottom: 8px;
            letter-spacing: -0.02em;
        }

        .comments_subtitle_index {
            font-size: 1rem;
            color: var(--texto-secundario);
            text-align: center;
            max-width: 600px;
            margin: 0 auto 48px;
        }

        .comments_grid_index {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 24px;
            max-width: 1180px;
            margin: 0 auto;
        }

        .comment_card_index {
            background: var(--bg-card);
            border: 1px solid var(--borda);
            border-radius: 18px;
            padding: 26px 24px;
            box-shadow: 0 4px 14px rgba(15, 23, 42, 0.04);
        }

        .comment_avatar_index {
            width: 48px;
            height: 48px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid var(--borda);
            margin-bottom: 12px;
        }

        .comment_name_index {
            font-size: 1rem;
            font-weight: 700;
            color: var(--texto-principal);
        }

        .comment_role_index {
            font-size: 0.85rem;
            color: var(--destaque-primario);
            letter-spacing: 2px;
            margin: 4px 0 12px;
        }

        .comment_text_index {
            font-size: 0.92rem;
            line-height: 1.6;
            color: var(--texto-secundario);
        }

        /* Seção da Equipe rogf.software com Fonte Sofisticada */
        .founders_index {
            padding: 96px 48px;
            background: var(--bg-principal);
            text-align: center;
        }

        .founders_title_index {
            font-size: 2.2rem;
            font-weight: 800;
            color: var(--texto-principal);
            margin-bottom: 50px;
            letter-spacing: -0.02em;
        }

        .founders_title_index span.destaque_rogf {
            font-family: var(--fonte-sofisticada);
            color: var(--destaque-primario);
            font-weight: 700;
            letter-spacing: -0.035em;
        }

        .founders_grid_index {
            display: flex;
            justify-content: center;
            align-items: center;
            max-width: 940px;
            margin: 0 auto 48px;
        }

        .founder_card_index {
            background: var(--bg-card);
            border: 1px solid var(--borda);
            border-radius: 20px;
            padding: 36px 32px;
            box-shadow: 0 6px 18px rgba(15, 23, 42, 0.04);
            display: flex;
            flex-direction: column;
            align-items: center;
            width: 100%;
            max-width: 320px;
            transition: all 0.25s ease;
        }

        .founder_card_index:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 28px rgba(15, 23, 42, 0.09);
        }

        .founder_photo_wrap_index {
            width: 140px;
            height: 140px;
            margin-bottom: 18px;
        }

        .founder_photo_index {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            object-fit: cover;
            object-position: center top;
            border: 3.5px solid #FFFFFF;
            box-shadow: 0 4px 14px rgba(15, 23, 42, 0.12);
        }

        .founder_name_index {
            font-size: 1.2rem;
            font-weight: 700;
            color: var(--texto-principal);
            margin-bottom: 10px;
        }

        .founder_socials_index {
            display: flex;
            gap: 12px;
        }

        .founder_socials_index img {
            width: 22px;
            height: 22px;
            opacity: 0.8;
            transition: opacity 0.2s ease, transform 0.2s ease;
        }

        .founder_socials_index img:hover {
            opacity: 1;
            transform: scale(1.15);
        }

        .founders_description_index {
            max-width: 740px;
            margin: 0 auto;
            font-size: 1.02rem;
            line-height: 1.7;
            color: var(--texto-secundario);
        }

        .founders_description_index strong {
            font-family: var(--fonte-sofisticada);
            color: var(--texto-principal);
        }

        /* Rodapé */
        .footer_index {
            background: #0F172A;
            color: #94A3B8;
            padding: 40px 24px;
            text-align: center;
            font-size: 0.9rem;
            border-top: 1px solid #1E293B;
        }

        .footer_index p {
            margin: 6px 0;
        }

        .footer_index strong {
            font-family: var(--fonte-sofisticada);
            color: #38BDF8;
        }

        /* =========================================================
           RESPONSIVIDADE COMPLETA (TABLET E CELULAR)
           ========================================================= */
        @media (max-width: 900px) {
            .carrossel_viewport {
                padding: 0;
            }
            .header_index {
                padding: 14px 20px;
                flex-wrap: wrap;
            }
            .nav_list_index {
                gap: 18px;
            }
            .slide_card {
                grid-template-columns: 1fr;
                padding: 32px 24px;
                min-height: auto;
                gap: 20px;
                text-align: center;
            }
            .slide_info_col {
                align-items: center;
            }
            .slide_titulo {
                font-size: 1.85rem;
            }
            .slide_desc {
                font-size: 0.95rem;
            }
            .slide_imagem_col {
                min-height: 260px;
            }
            .slide_imagem_recorte {
                max-height: 280px;
            }
            .carrossel_btn_nav {
                display: none;
            }
            .hero_index {
                flex-direction: column;
                padding: 48px 24px;
                text-align: center;
            }
            .hero_logo_lockup {
                margin-left: auto;
                margin-right: auto;
            }
            .hero_buttons_index {
                justify-content: center;
            }
        }

        @media (max-width: 600px) {
            .header_index {
                flex-direction: column;
                align-items: stretch;
                gap: 12px;
                padding: 12px 16px;
            }
            .nav_list_index {
                display: none;
            }
            .brand_index {
                justify-content: center;
            }
            .btn_topo_acesso {
                text-align: center;
                display: block;
            }
            .carrossel_titulo_intro {
                font-size: 1.7rem;
            }
            .slide_card {
                padding: 24px 18px;
                border-radius: 18px;
            }
            .slide_titulo {
                font-size: 1.45rem;
            }
            .slide_botoes {
                width: 100%;
                flex-direction: column;
            }
            .btn_slide_primario,
            .btn_slide_secundario {
                width: 100%;
                justify-content: center;
                text-align: center;
            }
            .slide_imagem_recorte {
                max-height: 220px;
            }
            .features_index, .comments_index, .founders_index {
                padding: 56px 20px;
            }
            .hero_buttons_index {
                flex-direction: column;
            }
            .btn_primary_index, .btn_outline_index {
                width: 100%;
                text-align: center;
            }
        }
    </style>
</head>
<body class="body_index">

    <div class="scroll_progress_index" id="scroll_progresso" aria-hidden="true"></div>

    <!-- ◢◤ CABEÇALHO COM LOGOTIPO OFICIAL NEXORA · POR ROGF.SOFTWARE ◢◤ -->
    <header class="header_index">
        <a href="#destaques" class="brand_index" aria-label="NEXORA por rogf.software">
            <img src="nexora-logo/nexora-logo/svg/horizontal-cor-fundo-claro.svg" alt="NEXORA" class="brand_logo_nexora_header">
            <span class="brand_divider_index" aria-hidden="true"></span>
            <span class="brand_sub_rogf">por <strong>rogf<span>.software</span></strong></span>
        </a>

        <nav class="nav_index">
            <ul class="nav_list_index">
                <li><a href="#destaques">Especialidades</a></li>
                <li><a href="#features">Recursos</a></li>
                <li><a href="#comments">Depoimentos</a></li>
                <li><a href="#rogf">Sobre nós</a></li>
            </ul>
        </nav>

        <div>
            <a href="login.php" class="btn_topo_acesso">Acessar Conta</a>
        </div>
    </header>

    <!-- ◢◤ CARROSSEL INTERATIVO - ENTRADA PRINCIPAL ◢◤ -->
    <!-- Suporta: scroll do mouse horizontal, swipe de dedo no celular/tablet e clique e arraste com mouse -->
    <section class="carrossel_secao_index" id="destaques">
        <div class="carrossel_topo_intro">
            <div class="carrossel_badge_intro">
                <img src="nexora-logo/nexora-logo/svg/icone-cor-fundo-claro.svg" alt="" aria-hidden="true" class="carrossel_badge_icone">
                <span>Ecossistema Especializado · NEXORA</span>
            </div>
            <h1 class="carrossel_titulo_intro">Descubra as Especialidades Atendidas</h1>
            <p class="carrossel_sub_intro">Arraste para os lados ou utilize o scroll do mouse para explorar os segmentos profissionais integrados à plataforma.</p>
        </div>

        <div class="carrossel_viewport">
            <button type="button" class="carrossel_btn_nav carrossel_btn_prev" id="btn_carrossel_prev" aria-label="Slide anterior">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"></polyline></svg>
            </button>

            <div class="carrossel_trilha" id="carrossel_trilha">
                <!-- Slide 1: Barbearia -->
                <article class="slide_card" data-indice="0">
                    <div class="slide_info_col">
                        <span class="slide_tag">Barbearia &amp; Estilo Masculino</span>
                        <h2 class="slide_titulo">Precisão, Navalha e Tradição</h2>
                        <p class="slide_desc">Cortes clássicos, degradê navalhado, hidratação de barba e tratamentos modernos com os melhores mestres barbearianos da sua região.</p>
                        <div class="slide_botoes">
                            <a href="login.php" class="btn_slide_primario">Agendar Barbearia →</a>
                            <a href="usuarios/cadastrosuser.php" class="btn_slide_secundario">Cadastrar como Barbeiro</a>
                        </div>
                    </div>
                    <div class="slide_imagem_col">
                        <img src="./imagens/barbeironexora.png" alt="Profissional Barbeiro NEXORA" class="slide_imagem_recorte">
                    </div>
                </article>

                <!-- Slide 2: Cabeleireiro -->
                <article class="slide_card" data-indice="1">
                    <div class="slide_info_col">
                        <span class="slide_tag">Cabelo &amp; Visagismo</span>
                        <h2 class="slide_titulo">Arte e Saúde para os Seus Fios</h2>
                        <p class="slide_desc">Cortes geométricos e modernos, mechas, colorações de ponta, cronograma capilar e penteados assinados por cabeleireiros de referência.</p>
                        <div class="slide_botoes">
                            <a href="login.php" class="btn_slide_primario">Agendar Cabelo →</a>
                            <a href="usuarios/cadastrosuser.php" class="btn_slide_secundario">Cadastrar Salão</a>
                        </div>
                    </div>
                    <div class="slide_imagem_col">
                        <img src="./imagens/cabeleleiranexora.png" alt="Profissional Cabeleireira NEXORA" class="slide_imagem_recorte">
                    </div>
                </article>

                <!-- Slide 3: Nail Designer / Manicure -->
                <article class="slide_card" data-indice="2">
                    <div class="slide_info_col">
                        <span class="slide_tag">Nail Designer &amp; Manicure</span>
                        <h2 class="slide_titulo">Alongamento, Estética e Cuidado</h2>
                        <p class="slide_desc">Alongamento em fibra de vidro, gel moldado, banho de gel, esmaltação e nail art personalizada com alta durabilidade e acabamento refinado.</p>
                        <div class="slide_botoes">
                            <a href="login.php" class="btn_slide_primario">Agendar Unhas →</a>
                            <a href="usuarios/cadastrosuser.php" class="btn_slide_secundario">Cadastrar Nail Designer</a>
                        </div>
                    </div>
                    <div class="slide_imagem_col">
                        <img src="./imagens/manicurenexora.png" alt="Profissional Nail Designer NEXORA" class="slide_imagem_recorte">
                    </div>
                </article>

                <!-- Slide 4: Maquiadora / Salão de Maquiagem -->
                <article class="slide_card" data-indice="3">
                    <div class="slide_info_col">
                        <span class="slide_tag">Salão de Maquiagem</span>
                        <h2 class="slide_titulo">Produções em Alta Definição</h2>
                        <p class="slide_desc">Maquiagens sociais para formaturas, noivas, madrinhas e ensaios fotográficos com produtos premium e fixação de alta performance.</p>
                        <div class="slide_botoes">
                            <a href="login.php" class="btn_slide_primario">Agendar Maquiagem →</a>
                            <a href="usuarios/cadastrosuser.php" class="btn_slide_secundario">Cadastrar Maquiadora</a>
                        </div>
                    </div>
                    <div class="slide_imagem_col">
                        <img src="./imagens/maquiadoranexora.png" alt="Profissional Maquiadora NEXORA" class="slide_imagem_recorte">
                    </div>
                </article>
            </div>

            <button type="button" class="carrossel_btn_nav carrossel_btn_next" id="btn_carrossel_next" aria-label="Próximo slide">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"></polyline></svg>
            </button>

            <!-- Pílulas Indicadoras -->
            <div class="carrossel_indicadores" id="carrossel_indicadores">
                <button type="button" class="carrossel_dot ativo" data-alvo="0" aria-label="Slide 1: Barbearia"></button>
                <button type="button" class="carrossel_dot" data-alvo="1" aria-label="Slide 2: Cabeleireiro"></button>
                <button type="button" class="carrossel_dot" data-alvo="2" aria-label="Slide 3: Nail Designer"></button>
                <button type="button" class="carrossel_dot" data-alvo="3" aria-label="Slide 4: Maquiagem"></button>
            </div>
        </div>

        <a href="#home" class="carrossel_scroll_down">
            <span>Conheça os recursos da plataforma</span>
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="6 9 12 15 18 9"></polyline></svg>
        </a>
    </section>

    <!-- ◢◤ VISÃO GERAL / HERO ◢◤ -->
    <section class="hero_index" id="home">
        <div class="hero_text_index">
            <img src="nexora-logo/nexora-logo/svg/horizontal-cor-fundo-claro.svg" alt="NEXORA" class="hero_logo_lockup">
            <h2 style="font-size: 2.8rem; font-weight: 800; line-height: 1.1; color: var(--texto-principal); letter-spacing: -0.03em;">
                O Controle do Seu Espaço na Palma da Mão.
            </h2>
            <p class="hero_tagline_index">
                O <strong>NEXORA</strong> é a solução moderna concebida pela <strong>rogf.software</strong> para otimizar agendamentos, organizar catálogo de serviços e aproximar clientes de profissionais.
            </p>

            <div class="hero_buttons_index">
                <a href="login.php" class="btn_primary_index">Entrar</a>
                <a href="usuarios/cadastrosuser.php" class="btn_outline_index">Criar Conta Gratuita</a>
            </div>
        </div>

        <div class="hero_image_index">
            <img src="./imagens/banner.png" alt="Plataforma NEXORA" class="hero_banner_img_index">
        </div>
    </section>

    <!-- ◢◤ RECURSOS E FUNCIONALIDADES ◢◤ -->
    <section id="features" class="features_index">
        <h2 class="features_title_index">
            <span class="features_arrow_index" aria-hidden="true">›</span>
            Funcionalidades da Plataforma
        </h2>

        <div class="features_grid_index">
            <article class="feature_card_index">
                <h3 class="feature_card_title_index">Agendamento em Tempo Real</h3>
                <p class="feature_card_text_index">Permite que clientes escolham profissionais, visualizem turnos e reservem horários de forma ágil, com confirmação e status automáticos.</p>
            </article>

            <article class="feature_card_index">
                <h3 class="feature_card_title_index">Catálogo de Serviços Personalizado</h3>
                <p class="feature_card_text_index">Exiba seus serviços, fotos, durações e preços de forma transparente e atraente, adaptando a paleta de cores para o seu nicho de atuação.</p>
            </article>

            <article class="feature_card_index">
                <h3 class="feature_card_title_index">Organização e Eficiência</h3>
                <p class="feature_card_text_index">Um painel exclusivo para o profissional controlar horários de atendimento, listar clientes cadastrados e acompanhar a agenda diária.</p>
            </article>
        </div>
    </section>

    <!-- ◢◤ DEPOIMENTOS DE CLIENTES ◢◤ -->
    <section id="comments" class="comments_index">
        <h1 class="comments_title_index">Experiências e Avaliações</h1>
        <h2 class="comments_subtitle_index">Veja a opinião de quem utiliza e confia no NEXORA para cuidar da sua rotina de beleza.</h2>

        <div class="comments_grid_index">
            <?php if (!empty($comentariosIndex)): ?>
                <?php foreach ($comentariosIndex as $c): ?>
                    <?php
                        $foto = !empty($c['user_fotos']) ? './uploads/usuarios/' . htmlspecialchars($c['user_fotos']) : './imagens/fotouser.png';
                        $estrelas = max(1, min(5, (int)$c['comentarios_estrela']));
                    ?>
                    <div class="comment_card_index">
                        <img src="<?= $foto ?>" alt="Foto de <?= htmlspecialchars($c['user_nome']) ?>" class="comment_avatar_index" onerror="this.onerror=null;this.src='./imagens/fotouser.png';">
                        <h3 class="comment_name_index"><?= htmlspecialchars($c['user_nome']) ?></h3>
                        <h4 class="comment_role_index">
                            <?= str_repeat('★', $estrelas) . str_repeat('☆', 5 - $estrelas) ?>
                        </h4>
                        <p class="comment_text_index"><?= nl2br(htmlspecialchars($c['coment_texto'])) ?></p>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="comment_card_index">
                    <img src="./imagens/fotouser.png" alt="Cliente" class="comment_avatar_index">
                    <h3 class="comment_name_index">Poliana Silva</h3>
                    <h4 class="comment_role_index">★★★★★</h4>
                    <p class="comment_text_index">Agendei meu horário em poucos cliques. É muito fácil ver os dias e horários livres sem precisar trocar mensagens demoradas.</p>
                </div>

                <div class="comment_card_index">
                    <img src="./imagens/fotouser.png" alt="Cliente" class="comment_avatar_index">
                    <h3 class="comment_name_index">Fabiano Ferraz</h3>
                    <h4 class="comment_role_index">★★★★★</h4>
                    <p class="comment_text_index">A facilidade de visualizar a lista de barbeiros e os preços antes de marcar transmite muita confiança.</p>
                </div>

                <div class="comment_card_index">
                    <img src="./imagens/fotouser.png" alt="Profissional" class="comment_avatar_index">
                    <h3 class="comment_name_index">Mariana Teles</h3>
                    <h4 class="comment_role_index">★★★★★</h4>
                    <p class="comment_text_index">Como profissional, ter o catálogo e a agenda em um único sistema reduziu cancelamentos e organizou meu faturamento.</p>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- ◢◤ EQUIPE ROGF.SOFTWARE COM FONTE SOFISTICADA ◢◤ -->
    <section id="rogf" class="founders_index">
        <h1 class="founders_title_index">Desenvolvido por <span class="destaque_rogf">rogf.software</span></h1>

        <div class="founders_grid_index">
            <div class="founder_card_index">
                <div class="founder_photo_wrap_index">
                    <img src="./imagens/Retrato%20Profissional%20de%20Formatura.png" alt="Rogério Gonçalves" class="founder_photo_index">
                </div>
                <h2 class="founder_name_index">Rogério Gonçalves</h2>
                <div class="founder_socials_index">
                    <a href="https://www.instagram.com/rogerio.goncalves" target="_blank" title="Instagram"><img src="./imagens/instagram.png" alt="Instagram"></a>
                    <a href="https://www.linkedin.com/in/rogerio-goncalves" target="_blank" title="LinkedIn"><img src="./imagens/linkedin.png" alt="LinkedIn"></a>
                    <a href="https://github.com/rogeriogoncalves" target="_blank" title="GitHub"><img src="./imagens/github.png" alt="GitHub"></a>
                </div>
            </div>
        </div>

        <p class="founders_description_index">
            A <strong>rogf.software</strong> desenvolveu o NEXORA com foco em rigor técnico, experiência do usuário intuitiva e arquitetura escalável para o setor de beleza e estética.
        </p>
    </section>

    <!-- ◢◤ RODAPÉ ◢◤ -->
    <footer class="footer_index">
        <img src="nexora-logo/nexora-logo/svg/horizontal-cor-fundo-escuro.svg" alt="NEXORA" class="footer_logo_nexora">
        <p>&copy; <?= date('Y') ?> NEXORA. Todos os direitos reservados.</p>
        <p>Criado e mantido com excelência por <strong>rogf.software</strong></p>
    </footer>

    <!-- JavaScript Robusto do Carrossel e Barra de Rolagem -->
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        // 1. Barra de Progresso
        const barraProgresso = document.getElementById('scroll_progresso');
        if (barraProgresso) {
            window.addEventListener('scroll', function () {
                const total = document.documentElement.scrollHeight - window.innerHeight;
                const atual = window.pageYOffset || document.documentElement.scrollTop || 0;
                const p = total > 0 ? (atual / total) : 0;
                barraProgresso.style.transform = 'scaleX(' + Math.min(1, Math.max(0, p)) + ')';
            }, { passive: true });
        }

        // 2. Controlador do Carrossel Interativo
        const trilha = document.getElementById('carrossel_trilha');
        const btnPrev = document.getElementById('btn_carrossel_prev');
        const btnNext = document.getElementById('btn_carrossel_next');
        const dots = document.querySelectorAll('.carrossel_dot');

        if (trilha) {
            // A. Scroll da roda do mouse navega horizontalmente
            trilha.addEventListener('wheel', function (e) {
                if (Math.abs(e.deltaY) > Math.abs(e.deltaX)) {
                    e.preventDefault();
                    trilha.scrollBy({ left: e.deltaY * 2.5, behavior: 'smooth' });
                }
            }, { passive: false });

            // B. Arraste com o Mouse (Desktop)
            let isDown = false;
            let startX = 0;
            let scrollLeftInit = 0;

            trilha.addEventListener('mousedown', function (e) {
                isDown = true;
                trilha.classList.add('arrastando');
                startX = e.pageX - trilha.offsetLeft;
                scrollLeftInit = trilha.scrollLeft;
            });

            window.addEventListener('mouseup', function () {
                if (isDown) {
                    isDown = false;
                    trilha.classList.remove('arrastando');
                }
            });

            trilha.addEventListener('mousemove', function (e) {
                if (!isDown) return;
                e.preventDefault();
                const x = e.pageX - trilha.offsetLeft;
                const walk = (x - startX) * 1.8;
                trilha.scrollLeft = scrollLeftInit - walk;
            });

            // C. Botões Anterior e Próximo
            if (btnPrev) {
                btnPrev.addEventListener('click', function (e) {
                    e.preventDefault();
                    const largura = trilha.clientWidth;
                    trilha.scrollBy({ left: -largura, behavior: 'smooth' });
                });
            }

            if (btnNext) {
                btnNext.addEventListener('click', function (e) {
                    e.preventDefault();
                    const largura = trilha.clientWidth;
                    trilha.scrollBy({ left: largura, behavior: 'smooth' });
                });
            }

            // D. Indicadores / Pílulas
            dots.forEach(dot => {
                dot.addEventListener('click', function (e) {
                    e.preventDefault();
                    const idx = parseInt(this.getAttribute('data-alvo'));
                    const slides = trilha.querySelectorAll('.slide_card');
                    if (slides[idx]) {
                        slides[idx].scrollIntoView({ behavior: 'smooth', inline: 'center', block: 'nearest' });
                    }
                });
            });

            // E. Atualização das pílulas conforme o scroll
            function atualizarDots() {
                const scroll = trilha.scrollLeft;
                const largura = trilha.clientWidth || 1;
                const ativo = Math.round(scroll / largura);
                dots.forEach((d, i) => {
                    d.classList.toggle('ativo', i === ativo);
                });
            }

            trilha.addEventListener('scroll', atualizarDots, { passive: true });
        }
    });
    </script>
</body>
</html>
