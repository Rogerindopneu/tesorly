<?php
session_start();

require_once("../conexao.php");
require_once("../funcoes.php");

$mensagem = "";

if (!isset($_SESSION['id_usuario']) && !isset($_SESSION['id'])) {
    header("Location: ../index.php");
    exit;
}

$usuarios_idusuario = (int)($_SESSION['id_usuario'] ?? $_SESSION['id']);
$usuario = pesquisaruserid($conexao, $usuarios_idusuario);
$nomeUsuario = $usuario['user_nome'] ?? '';
$nichosDisponiveis = agendaListarNichos();
$nichoEscolhido = 'cabeleireiro';
$modoSalao = ($_POST['modo_salao'] ?? 'criar') === 'entrar' ? 'entrar' : 'criar';
$salaoNomePost = trim((string)($_POST['salao_nome'] ?? ''));
$cidadePost = trim((string)($_POST['empre_cidade'] ?? ''));
$especialidadePost = trim((string)($_POST['empre_especialidade'] ?? ''));
$codigoSalaoPost = trim((string)($_POST['codigo_salao'] ?? ''));
$funcEspecialidadePost = trim((string)($_POST['func_especialidade'] ?? ''));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($modoSalao === 'entrar') {
        $res = salaoEntrarComoFuncionarioPorCodigo($conexao, $usuarios_idusuario, $codigoSalaoPost, $funcEspecialidadePost);
    } else {
        $nichoEscolhido = agendaNormalizarNicho($_POST['empre_nicho'] ?? 'cabeleireiro');
        if ($nichoEscolhido === 'neutro') {
            $nichoEscolhido = 'cabeleireiro';
        }
        $tipo = $especialidadePost !== ''
            ? $especialidadePost
            : (trim((string)($_POST['empre_tipo'] ?? '')) ?: ($nichosDisponiveis[$nichoEscolhido]['nome'] ?? 'Cabeleireiro'));

        $res = salaoCriarComDono($conexao, $usuarios_idusuario, $salaoNomePost, $nichoEscolhido, $cidadePost, $tipo);
    }

    if (!empty($res['sucesso'])) {
        if ($usuario) {
            $_SESSION['usuario'] = $usuario['user_nome'];
            $_SESSION['id'] = $usuario['idusuarios'];
            unset($_SESSION['id_usuario']);
            $msgOk = addslashes($res['mensagem'] ?? 'Cadastro de profissional realizado com sucesso!');
            echo "<script>alert('{$msgOk}'); window.location.href='../app/index.php?pagina=meus_servicos';</script>";
            exit;
        } else {
            unset($_SESSION['id_usuario']);
            echo "<script>alert('Cadastro de profissional realizado com sucesso! Faça login para continuar.'); window.location.href='../login.php';</script>";
            exit;
        }
    } else {
        $mensagem = $res['mensagem'] ?? "Erro ao cadastrar profissional. Tente novamente.";
    }
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="../nexora-logo/nexora-logo/favicon.ico" sizes="any">
    <link rel="icon" type="image/svg+xml" href="../nexora-logo/nexora-logo/svg/icone-cor-fundo-claro.svg">
    <link rel="apple-touch-icon" sizes="180x180" href="../nexora-logo/nexora-logo/png/app-icone/app-icone-azul-180px.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../css/style.css">
    <title>Cadastro Profissional · NEXORA</title>
    <style>
        * {
            box-sizing: border-box;
        }

        .body-empresario {
            margin: 0;
            min-height: 100vh;
            background: #F8FAFC;
            font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
            color: #0F172A;
            -webkit-font-smoothing: antialiased;
        }

        .empresario-layout {
            display: grid;
            grid-template-columns: 1.15fr 0.85fr;
            min-height: 100vh;
        }

        /* ---------- lado esquerdo ---------- */
        .empresario-esquerda {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 40px 24px;
        }

        .empresario-card {
            width: 100%;
            max-width: 520px;
            padding: 36px 40px;
            border: 1px solid #CBD5E1;
            border-radius: 18px;
            background: #FFFFFF;
            box-shadow: 0 10px 25px -5px rgba(15, 23, 42, 0.08), 0 8px 10px -6px rgba(15, 23, 42, 0.04);
        }

        .empresario-topo {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 22px;
        }

        .empresario-logo-topo {
            height: 27px;
            width: auto;
            display: block;
        }

        .empresario-voltar {
            font-size: 0.88rem;
            text-decoration: none;
            color: #475569;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: color 0.15s ease;
        }

        .empresario-voltar:hover {
            color: #0284C7;
        }

        .empresario-titulo {
            margin: 0 0 6px;
            font-size: 1.6rem;
            font-weight: 800;
            color: #0F172A;
            font-family: 'Space Grotesk', 'Plus Jakarta Sans', sans-serif;
            letter-spacing: -0.025em;
        }

        .empresario-subtitulo {
            font-size: 0.9rem;
            color: #475569;
            margin: 0 0 24px;
            line-height: 1.5;
        }

        .empresario-form .form-content {
            display: flex;
            flex-direction: column;
            margin-bottom: 18px;
        }

        .empresario-form label {
            font-size: 0.84rem;
            font-weight: 600;
            color: #334155;
            margin-bottom: 6px;
            letter-spacing: 0.01em;
        }

        .empresario-form input[type="text"] {
            height: 44px;
            padding: 0 14px;
            border: 1.5px solid #CBD5E1;
            border-radius: 10px;
            background: #F8FAFC;
            font-size: 0.94rem;
            color: #0F172A;
            font-family: inherit;
            outline: none;
            transition: border-color 0.15s ease, box-shadow 0.15s ease, background 0.15s ease;
        }

        .empresario-form input[type="text"]:focus {
            background: #FFFFFF;
            border-color: #0284C7;
            box-shadow: 0 0 0 3px rgba(2, 132, 199, 0.15);
        }

        /* ---------- Seletor de segmento ---------- */
        .nichos-label-wrap {
            margin-bottom: 6px;
        }

        .nichos-label-wrap label {
            margin-bottom: 2px;
        }

        .nichos-ajuda {
            font-size: 0.78rem;
            color: #64748b;
            margin: 0 0 10px;
        }

        .nichos-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 10px;
        }

        .nicho-card {
            position: relative;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            padding: 14px;
            cursor: pointer;
            display: flex;
            flex-direction: column;
            gap: 4px;
            transition: border-color 0.15s ease, background-color 0.15s ease;
            user-select: none;
        }

        .nicho-card input[type="radio"] {
            position: absolute;
            opacity: 0;
            pointer-events: none;
        }

        .nicho-card:hover {
            border-color: #94a3b8;
            background: #fafafc;
        }

        .nicho-card-topo {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 4px;
        }

        .nicho-titulo {
            font-size: 0.92rem;
            font-weight: 600;
            color: #0f172a;
        }

        .nicho-radio-indicator {
            width: 16px;
            height: 16px;
            border-radius: 50%;
            border: 1.5px solid #cbd5e1;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: border-color 0.15s ease;
            flex-shrink: 0;
        }

        .nicho-radio-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: transparent;
            transition: background 0.15s ease;
        }

        .nicho-desc {
            font-size: 0.76rem;
            color: #64748b;
            line-height: 1.35;
        }

        /* Estado selecionado profissional */
        .nicho-card.selecionado {
            border-color: #0284C7;
            background: #F0F9FF;
        }

        .nicho-card.selecionado .nicho-titulo {
            color: #0369A1;
        }

        .nicho-card.selecionado .nicho-radio-indicator {
            border-color: #0284C7;
        }

        .nicho-card.selecionado .nicho-radio-dot {
            background: #0284C7;
        }

        /* Estilo selecionado barbearia */
        .nicho-card[data-nicho="barbearia"].selecionado {
            border-color: #334155;
            background: #F1F5F9;
        }

        .nicho-card[data-nicho="barbearia"].selecionado .nicho-titulo {
            color: #0F172A;
        }

        .nicho-card[data-nicho="barbearia"].selecionado .nicho-desc {
            color: #475569;
        }

        .nicho-card[data-nicho="barbearia"].selecionado .nicho-radio-indicator {
            border-color: #334155;
        }

        .nicho-card[data-nicho="barbearia"].selecionado .nicho-radio-dot {
            background: #334155;
        }

        .aviso_horarios_info {
            background: #F1F5F9;
            border: 1px solid #CBD5E1;
            border-radius: 8px;
            padding: 10px 14px;
            font-size: 0.82rem;
            color: #475569;
            margin: 4px 0 18px;
            line-height: 1.45;
        }

        .empresario-submit {
            width: 100%;
            height: 44px;
            border: none;
            border-radius: 10px;
            background: #0284C7;
            color: #ffffff;
            font-weight: 700;
            font-size: 0.96rem;
            cursor: pointer;
            box-shadow: 0 4px 12px rgba(2, 132, 199, 0.25);
            transition: all 0.2s ease;
        }

        .empresario-submit:hover {
            background: #0369A1;
            transform: translateY(-1px);
            box-shadow: 0 6px 16px rgba(2, 132, 199, 0.35);
        }

        .mensagem {
            text-align: left;
            background: #FEF2F2;
            border: 1px solid #FCA5A5;
            color: #B91C1C;
            padding: 10px 14px;
            border-radius: 8px;
            font-size: 0.85rem;
            font-weight: 600;
            margin-bottom: 16px;
        }

        .modo-salao-tabs {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px;
            padding: 4px;
            background: #F1F5F9;
            border: 1px solid #CBD5E1;
            border-radius: 12px;
            margin-bottom: 20px;
        }

        .modo-salao-btn {
            border: none;
            background: transparent;
            color: #475569;
            font-family: inherit;
            font-size: 0.82rem;
            font-weight: 600;
            padding: 10px 12px;
            border-radius: 9px;
            cursor: pointer;
            transition: all 0.15s ease;
        }

        .modo-salao-btn.ativo {
            background: #FFFFFF;
            color: #0F172A;
            box-shadow: 0 2px 6px rgba(15, 23, 42, 0.08);
        }

        .campo-ajuda {
            font-size: 0.76rem;
            color: #64748B;
            margin-top: 5px;
            line-height: 1.4;
        }

        .bloco-modo[hidden] {
            display: none !important;
        }

        /* ---------- lado direito (foto) ---------- */
        .empresario-direita {
            overflow: hidden;
            background: #0F172A;
        }

        .empresario-foto {
            width: 100%;
            height: 100%;
            object-fit: cover;
            opacity: 0.75;
        }

        /* ---------- responsivo ---------- */
        @media (max-width: 860px) {
            .empresario-layout {
                grid-template-columns: 1fr;
            }
            .empresario-direita {
                display: none;
            }
            .nichos-grid {
                grid-template-columns: 1fr;
            }
            .empresario-card {
                padding: 28px 20px;
            }
        }
    </style>
</head>
<body class="body-empresario">

    <main class="empresario-layout">

        <section class="empresario-esquerda">

            <div class="empresario-card">
                <div class="empresario-topo">
                    <a href="../index.php" class="empresario-voltar" aria-label="Voltar">← Voltar</a>
                    <a href="../index.php" aria-label="NEXORA">
                        <img src="../nexora-logo/nexora-logo/svg/horizontal-cor-fundo-claro.svg" alt="NEXORA" class="empresario-logo-topo">
                    </a>
                </div>

                <h1 class="empresario-titulo">Cadastro profissional</h1>
                <p class="empresario-subtitulo">Configure seu perfil de atendimento no NEXORA</p>

                <?php if ($mensagem): ?>
                    <p class="mensagem"><?= htmlspecialchars($mensagem) ?></p>
                <?php endif; ?>

                <form action="" method="post" class="empresario-form" id="form-cad-emp">
                    <input type="hidden" name="modo_salao" id="modo_salao" value="<?= htmlspecialchars($modoSalao) ?>">

                    <?php if (!empty($nomeUsuario)): ?>
                        <div class="form-content">
                            <label for="empre_usuario">Profissional responsável</label>
                            <input type="text" id="empre_usuario" name="empre_usuario" value="<?= htmlspecialchars($nomeUsuario) ?>" readonly style="background: #f1f5f9; color: #475569; font-weight: 500; cursor: not-allowed;">
                        </div>
                    <?php endif; ?>

                    <div class="modo-salao-tabs" role="tablist" aria-label="Tipo de vínculo ao salão">
                        <button type="button" class="modo-salao-btn <?= $modoSalao === 'criar' ? 'ativo' : '' ?>" data-modo="criar">
                            Cadastrar meu salão
                        </button>
                        <button type="button" class="modo-salao-btn <?= $modoSalao === 'entrar' ? 'ativo' : '' ?>" data-modo="entrar">
                            Entrar em um salão
                        </button>
                    </div>

                    <div id="bloco_criar_salao" class="bloco-modo" <?= $modoSalao === 'entrar' ? 'hidden' : '' ?>>
                        <div class="form-content">
                            <label for="salao_nome">Nome do salão ou espaço *</label>
                            <input type="text" id="salao_nome" name="salao_nome" maxlength="120" placeholder="Ex.: Studio Bella, Barbearia Dom Pedro" value="<?= htmlspecialchars($salaoNomePost) ?>">
                            <span class="campo-ajuda">Se você atende sozinho(a), informe o nome do seu salão/espaço normalmente. Se tiver equipe, você será o proprietário(a) e poderá adicionar funcionários depois.</span>
                        </div>

                        <div class="form-content">
                            <div class="nichos-label-wrap">
                                <label>Segmento de atuação *</label>
                                <p class="nichos-ajuda">Selecione a categoria principal do seu salão.</p>
                            </div>

                            <div class="nichos-grid">
                                <?php foreach ($nichosDisponiveis as $slug => $info): ?>
                                    <?php $ativo = ($slug === $nichoEscolhido); ?>
                                    <label class="nicho-card <?= $ativo ? 'selecionado' : '' ?>" data-nicho="<?= $slug ?>">
                                        <input type="radio" name="empre_nicho" value="<?= $slug ?>" <?= $ativo ? 'checked' : '' ?>>
                                        <div class="nicho-card-topo">
                                            <span class="nicho-titulo"><?= htmlspecialchars($info['nome']) ?></span>
                                            <span class="nicho-radio-indicator">
                                                <span class="nicho-radio-dot"></span>
                                            </span>
                                        </div>
                                        <span class="nicho-desc"><?= htmlspecialchars($info['descricao']) ?></span>
                                    </label>
                                <?php endforeach; ?>
                            </div>

                            <input type="hidden" id="empre_tipo" name="empre_tipo" value="<?= htmlspecialchars($nichosDisponiveis[$nichoEscolhido]['nome'] ?? 'Cabeleireiro') ?>">
                        </div>

                        <div class="form-content">
                            <label for="empre_especialidade">Sua especialidade / título <span style="color:#64748B; font-weight:400;">(opcional)</span></label>
                            <input type="text" id="empre_especialidade" name="empre_especialidade" maxlength="120" placeholder="Ex.: Cabeleireira & Visagista, Barbeiro Sênior" value="<?= htmlspecialchars($especialidadePost) ?>">
                        </div>

                        <div class="form-content">
                            <label for="empre_cidade">Cidade de atendimento *</label>
                            <input type="text" id="empre_cidade" name="empre_cidade" maxlength="120" placeholder="Ex.: São Paulo" value="<?= htmlspecialchars($cidadePost) ?>">
                        </div>
                    </div>

                    <div id="bloco_entrar_salao" class="bloco-modo" <?= $modoSalao === 'entrar' ? '' : 'hidden' ?>>
                        <div class="form-content">
                            <label for="codigo_salao">Código de convite do salão *</label>
                            <input type="text" id="codigo_salao" name="codigo_salao" maxlength="20" placeholder="Ex.: NX-A1B2C3" style="text-transform: uppercase;" value="<?= htmlspecialchars($codigoSalaoPost) ?>">
                            <span class="campo-ajuda">Peça o código ao proprietário do salão onde você trabalha. Dentro do salão você poderá moldar seus próprios serviços e horários.</span>
                        </div>

                        <div class="form-content">
                            <label for="func_especialidade">Sua especialidade no salão <span style="color:#64748B; font-weight:400;">(opcional)</span></label>
                            <input type="text" id="func_especialidade" name="func_especialidade" maxlength="120" placeholder="Ex.: Manicure, Colorista, Barbeiro" value="<?= htmlspecialchars($funcEspecialidadePost) ?>">
                        </div>
                    </div>

                    <div class="aviso_horarios_info">
                        Os horários, turnos de atendimento e seus serviços serão configurados no seu painel logo após o cadastro.
                    </div>

                    <input type="submit" value="Concluir cadastro" id="cadastro" class="empresario-submit">
                </form>
            </div>
        </section>

        <section class="empresario-direita">
            <img src="../imagens/salao.jpg" alt="Foto do salão" class="empresario-foto" id="foto-salao-preview">
        </section>

    </main>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const cards = document.querySelectorAll('.nicho-card');
            const tipoInput = document.getElementById('empre_tipo');
            const nomesMap = {
                'cabeleireiro': 'Cabeleireiro',
                'barbearia': 'Barbearia',
                'maquiagem': 'Salão de Maquiagem',
                'naildesigner': 'Nail Designer'
            };

            cards.forEach(card => {
                card.addEventListener('click', function () {
                    cards.forEach(c => c.classList.remove('selecionado'));
                    this.classList.add('selecionado');

                    const radio = this.querySelector('input[type="radio"]');
                    if (radio) {
                        radio.checked = true;
                        const nicho = radio.value;
                        if (tipoInput && nomesMap[nicho]) {
                            tipoInput.value = nomesMap[nicho];
                        }
                    }
                });
            });

            const modoInput = document.getElementById('modo_salao');
            const btnsModo = document.querySelectorAll('.modo-salao-btn');
            const blocoCriar = document.getElementById('bloco_criar_salao');
            const blocoEntrar = document.getElementById('bloco_entrar_salao');
            const inpSalaoNome = document.getElementById('salao_nome');
            const inpCidade = document.getElementById('empre_cidade');
            const inpCodigo = document.getElementById('codigo_salao');

            function aplicarModo(modo) {
                if (modoInput) { modoInput.value = modo; }
                btnsModo.forEach(b => b.classList.toggle('ativo', b.dataset.modo === modo));
                if (modo === 'entrar') {
                    if (blocoCriar) blocoCriar.hidden = true;
                    if (blocoEntrar) blocoEntrar.hidden = false;
                    if (inpSalaoNome) inpSalaoNome.required = false;
                    if (inpCidade) inpCidade.required = false;
                    if (inpCodigo) inpCodigo.required = true;
                } else {
                    if (blocoCriar) blocoCriar.hidden = false;
                    if (blocoEntrar) blocoEntrar.hidden = true;
                    if (inpSalaoNome) inpSalaoNome.required = true;
                    if (inpCidade) inpCidade.required = true;
                    if (inpCodigo) inpCodigo.required = false;
                }
            }

            btnsModo.forEach(btn => {
                btn.addEventListener('click', function () {
                    aplicarModo(this.dataset.modo || 'criar');
                });
            });

            aplicarModo(modoInput ? modoInput.value : 'criar');
        });
    </script>
</body>
</html>
