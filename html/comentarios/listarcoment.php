<?php
session_start();
require_once __DIR__ . '/../conexao.php';
require_once __DIR__ . '/../funcoes.php';

// Se estiver logado, redireciona para a página integrada completa
if (isset($_SESSION['id'])) {
    header('Location: ../app/index.php?pagina=avalie');
    exit;
}

$comentarios = listarcomentarios($conexao);
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="../nexora-logo/nexora-logo/favicon.ico" sizes="any">
    <link rel="icon" type="image/svg+xml" href="../nexora-logo/nexora-logo/svg/icone-cor-fundo-claro.svg">
    <link rel="apple-touch-icon" sizes="180x180" href="../nexora-logo/nexora-logo/png/app-icone/app-icone-azul-180px.png">
    <link rel="stylesheet" href="../css/style.css">
    <title>Comentários Recentes - NEXORA</title>
    <style>
        body {
            background: #F8FAFC;
            color: #0F172A;
            font-family: 'Plus Jakarta Sans', 'Segoe UI', system-ui, sans-serif;
            padding: 30px 20px;
        }
        .container_comentarios {
            max-width: 800px;
            margin: 0 auto;
        }
        .topo_header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 14px;
            margin-bottom: 24px;
        }
        .topo_marca_coment {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }
        .topo_logo_coment {
            height: 28px;
            width: auto;
            display: block;
        }
        .topo_header h1 {
            color: #0F172A;
            font-size: 1.65rem;
        }
        .btn_voltar {
            background: #0284C7;
            color: #fff;
            padding: 9px 18px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            transition: background 0.18s ease;
        }
        .btn_voltar:hover {
            background: #0369A1;
        }
        .feed_comentarios {
            display: flex;
            flex-direction: column;
            gap: 16px;
        }
        .card_comentario {
            display: flex;
            gap: 16px;
            align-items: flex-start;
            padding: 20px;
            border-radius: 16px;
            background: #ffffff;
            border: 1px solid #E2E8F0;
            box-shadow: 0 4px 14px rgba(15, 23, 42, 0.05);
        }
        .avatar_comentario {
            width: 56px;
            height: 56px;
            border-radius: 50%;
            object-fit: cover;
            border: 2.5px solid #0284C7;
        }
        .conteudo_comentario {
            flex: 1;
        }
        .autor_comentario {
            font-weight: 700;
            color: #0F172A;
            font-size: 1.05rem;
        }
        .estrelas {
            color: #F5B82A;
            font-size: 1.1rem;
            letter-spacing: 2px;
            margin: 4px 0;
        }
        .texto_comentario {
            color: #334155;
            font-size: 0.95rem;
            line-height: 1.5;
        }
    </style>
</head>
<body>
    <div class="container_comentarios">
        <div class="topo_header">
            <div class="topo_marca_coment">
                <a href="../index.php" aria-label="NEXORA">
                    <img src="../nexora-logo/nexora-logo/svg/horizontal-cor-fundo-claro.svg" alt="NEXORA" class="topo_logo_coment">
                </a>
                <h1>Avaliações e Comentários</h1>
            </div>
            <a href="../index.php" class="btn_voltar">← Início</a>
        </div>

        <div class="feed_comentarios">
            <?php if (empty($comentarios)): ?>
                <div class="card_comentario">
                    <p>Nenhuma avaliação cadastrada ainda.</p>
                </div>
            <?php else: ?>
                <?php foreach ($comentarios as $c): ?>
                    <?php
                        $foto = !empty($c['user_fotos']) ? '../uploads/usuarios/' . htmlspecialchars($c['user_fotos']) : '../imagens/fotouser.png';
                        $estrelas = max(1, min(5, (int)$c['comentarios_estrela']));
                    ?>
                    <article class="card_comentario">
                        <img src="<?= $foto ?>" alt="Foto" class="avatar_comentario" onerror="this.onerror=null;this.src='../imagens/fotouser.png';">
                        <div class="conteudo_comentario">
                            <span class="autor_comentario"><?= htmlspecialchars($c['user_nome'] ?? 'Cliente') ?></span>
                            <div class="estrelas"><?= str_repeat('★', $estrelas) . str_repeat('☆', 5 - $estrelas) ?></div>
                            <p class="texto_comentario"><?= nl2br(htmlspecialchars($c['coment_texto'] ?? '')) ?></p>
                        </div>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
