<?php
// Meu Perfil - NEXORA
require_once RAIZ . '/funcoes.php';

verificarLogin();

$idUsuario = (int)$_SESSION['id'];
$usuario = pesquisaruserid($conexao, $idUsuario);

if (!$usuario) {
    echo '<p class="aviso_agenda">Usuário não encontrado. Faça <a href="../login.php">login novamente</a>.</p>';
    return;
}

// Verifica se é empresário e pega informações adicionais se houver
$idEmpresario = agendaIdEmpresarioDoUsuario($conexao, $idUsuario);
$ehEmpresario = ($idEmpresario !== null);

$dadosEmpresario = null;
if ($ehEmpresario) {
    $dadosEmpresario = agendaBuscarProfissional($conexao, $idEmpresario);
}

// Resolução da foto de perfil
$fotoUrl = '../imagens/fotouser.png';
if (!empty($usuario['user_fotos'])) {
    $nomeArquivo = basename(trim($usuario['user_fotos']));
    if (file_exists(RAIZ . '/uploads/usuarios/' . $nomeArquivo)) {
        $fotoUrl = '../uploads/usuarios/' . $nomeArquivo;
    }
}
?>

<style>
/* =========================================================
   ESTILOS DO PERFIL - PADRÃO NEXORA
   ========================================================= */

.perfil_layout_nexora {
    display: flex;
    flex-direction: column;
    gap: 24px;
    width: 100%;
    max-width: 1080px;
    margin: 0 auto;
}

/* Card Principal do Perfil */
.card_perfil_destaque {
    background: var(--cor-card, #ffffff);
    border-radius: 20px;
    padding: 32px;
    box-shadow: var(--sombra-card, 0 4px 16px rgba(15, 23, 42, 0.06));
    display: flex;
    align-items: center;
    gap: 28px;
    position: relative;
    overflow: hidden;
    border: 1px solid var(--cor-borda-card, #CBD5E1);
}

.card_perfil_destaque::before {
    content: "";
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 3px;
    background: var(--cor-destaque, #0284C7);
}

/* Avatar com borda decorativa */
.perfil_avatar_wrapper {
    position: relative;
    flex-shrink: 0;
}

.perfil_avatar_img {
    width: 110px;
    height: 110px;
    border-radius: 50%;
    object-fit: cover;
    border: 4px solid var(--cor-card, #ffffff);
    box-shadow: 0 4px 16px rgba(15, 23, 42, 0.12);
    display: block;
    background: var(--cor-bg, #F1F5F9);
}

.perfil_badge_online {
    position: absolute;
    bottom: 6px;
    right: 6px;
    width: 18px;
    height: 18px;
    background: #27AE60;
    border: 3px solid var(--cor-card, #ffffff);
    border-radius: 50%;
}

/* Informações do cabeçalho */
.perfil_header_info {
    flex: 1;
    display: flex;
    flex-direction: column;
    gap: 6px;
}

.perfil_nome_usuario {
    font-size: 1.65rem;
    font-weight: 800;
    color: var(--cor-card-titulo, #0F172A);
    line-height: 1.2;
}

.perfil_tags_linha {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
    margin-top: 4px;
}

.badge_perfil_tipo {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    font-size: 0.78rem;
    font-weight: 700;
    padding: 4px 12px;
    border-radius: 999px;
    text-transform: uppercase;
    letter-spacing: 0.05em;
}

.badge_tipo_cliente {
    background: var(--cor-badge-bg, #E2E8F0);
    color: var(--cor-badge-texto, #0F172A);
    border: 1px solid var(--cor-badge-borda, #CBD5E1);
}

.badge_tipo_prof {
    background: var(--cor-badge-bg, #E2E8F0);
    color: var(--cor-destaque, #0284C7);
    border: 1px solid var(--cor-badge-borda, #CBD5E1);
}

.badge_status_ativo {
    background: #EBF8F1;
    color: #1E8449;
    border: 1px solid #C3E6CB;
    font-size: 0.75rem;
    font-weight: 600;
    padding: 3px 10px;
    border-radius: 999px;
}

/* Grid de Detalhes da Conta */
.perfil_grid_dados {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 16px;
}

.card_dado_item {
    background: var(--cor-card, #ffffff);
    border-radius: 16px;
    padding: 20px;
    border: 1px solid var(--cor-borda-card, #CBD5E1);
    box-shadow: var(--sombra-card, 0 2px 8px rgba(15, 23, 42, 0.04));
    display: flex;
    align-items: center;
    gap: 16px;
    transition: transform 0.2s ease, box-shadow 0.2s ease;
}

.card_dado_item:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 18px rgba(15, 23, 42, 0.08);
}

.icone_dado_box {
    width: 48px;
    height: 48px;
    border-radius: 12px;
    background: var(--cor-bg, #F1F5F9);
    border: 1px solid var(--cor-borda-card, #CBD5E1);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.35rem;
    color: var(--cor-destaque, #0284C7);
    flex-shrink: 0;
}

.texto_dado_box {
    display: flex;
    flex-direction: column;
    gap: 3px;
    min-width: 0;
}

.label_dado {
    font-size: 0.78rem;
    color: var(--cor-card-sub, #64748B);
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.04em;
}

.valor_dado {
    font-size: 0.98rem;
    color: var(--cor-card-titulo, #0F172A);
    font-weight: 700;
    word-break: break-word;
}

/* Barra de Ações Rápidas */
.card_acoes_perfil {
    background: var(--cor-card, #ffffff);
    border-radius: 16px;
    padding: 24px;
    border: 1px solid var(--cor-borda-card, #CBD5E1);
    box-shadow: var(--sombra-card, 0 2px 8px rgba(15, 23, 42, 0.04));
}

.titulo_acoes_perfil {
    font-size: 1.05rem;
    color: var(--cor-card-titulo, #0F172A);
    font-weight: 700;
    margin-bottom: 16px;
    display: flex;
    align-items: center;
    gap: 8px;
}

.grupo_botoes_perfil {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
}

.btn_perfil_acao {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 12px 20px;
    border-radius: 10px;
    font-size: 0.92rem;
    font-weight: 700;
    text-decoration: none;
    cursor: pointer;
    border: none;
    transition: all 0.2s ease;
}

.btn_perfil_primario {
    background: var(--cor-destaque, #0284C7);
    color: #ffffff;
    box-shadow: 0 4px 12px rgba(2, 132, 199, 0.25);
}

.btn_perfil_primario:hover {
    background: var(--cor-destaque-hover, #0369A1);
    transform: translateY(-2px);
    box-shadow: 0 6px 16px rgba(2, 132, 199, 0.35);
}

.btn_perfil_secundario {
    background: var(--cor-card, #ffffff);
    color: var(--cor-card-texto, #334155);
    border: 1.5px solid var(--cor-borda-card, #CBD5E1);
}

.btn_perfil_secundario:hover {
    background: var(--cor-bg, #F1F5F9);
    transform: translateY(-2px);
}

.btn_perfil_perigo {
    background: #FEF2F2;
    color: #DC2626;
    border: 1.5px solid #FECACA;
    margin-left: auto;
}

.btn_perfil_perigo:hover {
    background: #FEE2E2;
    transform: translateY(-2px);
}

@media (max-width: 720px) {
    .card_perfil_destaque {
        flex-direction: column;
        text-align: center;
        padding: 24px 20px;
    }
    .perfil_tags_linha {
        justify-content: center;
    }
    .perfil_grid_dados {
        grid-template-columns: 1fr;
    }
    .btn_perfil_perigo {
        margin-left: 0;
        width: 100%;
        justify-content: center;
    }
    .btn_perfil_acao {
        width: 100%;
        justify-content: center;
    }
}
</style>

<div class="perfil_layout_nexora">
    <div>
        <h2 class="titulo_pagina_agenda">Meu Perfil</h2>
        <p class="sub_agenda">Gerencie suas informações pessoais, contatos e preferências na plataforma NEXORA.</p>
    </div>

    <!-- Card Destaque do Usuário -->
    <div class="card_perfil_destaque">
        <div class="perfil_avatar_wrapper">
            <img src="<?= htmlspecialchars($fotoUrl) ?>" alt="Foto de <?= htmlspecialchars($usuario['user_nome']) ?>" class="perfil_avatar_img" onerror="this.onerror=null;this.src='../imagens/fotouser.png';">
            <span class="perfil_badge_online" title="Conta ativa"></span>
        </div>

        <div class="perfil_header_info">
            <h1 class="perfil_nome_usuario"><?= htmlspecialchars($usuario['user_nome']) ?></h1>
            <div class="perfil_tags_linha">
                <?php if ($ehEmpresario): ?>
                    <span class="badge_perfil_tipo badge_tipo_prof">Profissional</span>
                <?php else: ?>
                    <span class="badge_perfil_tipo badge_tipo_cliente">Cliente</span>
                <?php endif; ?>
                <span class="badge_status_ativo">Verificado</span>
            </div>
        </div>
    </div>

    <!-- Grid de Informações Detalhadas -->
    <div class="perfil_grid_dados">
        <!-- E-mail -->
        <div class="card_dado_item">
            <div class="icone_dado_box">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path><polyline points="22,6 12,13 2,6"></polyline></svg>
            </div>
            <div class="texto_dado_box">
                <span class="label_dado">E-mail Cadastrado</span>
                <span class="valor_dado"><?= htmlspecialchars($usuario['user_email']) ?></span>
            </div>
        </div>

        <!-- Telefone -->
        <div class="card_dado_item">
            <div class="icone_dado_box">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path></svg>
            </div>
            <div class="texto_dado_box">
                <span class="label_dado">Telefone / WhatsApp</span>
                <span class="valor_dado"><?= htmlspecialchars($usuario['user_telefone'] ?: 'Não informado') ?></span>
            </div>
        </div>

        <?php if ($ehEmpresario && $dadosEmpresario): ?>
            <?php
                $nichoMeu = agendaObterNicho($dadosEmpresario);
                $infoMeu = agendaInfoNicho($nichoMeu);
            ?>
            <!-- Segmento / Nicho -->
            <div class="card_dado_item">
                <div class="icone_dado_box">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="7" width="20" height="14" rx="2" ry="2"></rect><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"></path></svg>
                </div>
                <div class="texto_dado_box">
                    <span class="label_dado">Segmento de Atuação</span>
                    <span class="valor_dado">
                        <?= htmlspecialchars($dadosEmpresario['empre_tipo'] ?? $infoMeu['nome']) ?>
                    </span>
                </div>
            </div>

            <!-- Cidade -->
            <div class="card_dado_item">
                <div class="icone_dado_box">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path><circle cx="12" cy="10" r="3"></circle></svg>
                </div>
                <div class="texto_dado_box">
                    <span class="label_dado">Cidade de Atendimento</span>
                    <span class="valor_dado"><?= htmlspecialchars($dadosEmpresario['empre_cidade'] ?? 'Não informada') ?></span>
                </div>
            </div>

            <!-- Salão vinculado -->
            <div class="card_dado_item" style="grid-column: 1 / -1;">
                <div class="icone_dado_box">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path><polyline points="9 22 9 12 15 12 15 22"></polyline></svg>
                </div>
                <div class="texto_dado_box">
                    <span class="label_dado">Salão Vinculado</span>
                    <span class="valor_dado">
                        <?php if (!empty($dadosEmpresario['idsalao']) && !empty($dadosEmpresario['salao_nome'])): ?>
                            <a href="?pagina=salao&amp;id=<?= (int)$dadosEmpresario['idsalao'] ?>" style="color: inherit; text-decoration: underline;">
                                <?= htmlspecialchars($dadosEmpresario['salao_nome']) ?>
                            </a>
                            <span style="font-weight: 500; font-size: 0.85rem; color: var(--cor-card-sub, #64748B);">
                                · <?= ((int)($dadosEmpresario['dono_idempresario'] ?? 0) === (int)$idEmpresario || ($dadosEmpresario['empre_papel'] ?? '') === 'dono') ? 'Proprietário(a)' : 'Funcionário(a)' ?>
                            </span>
                        <?php else: ?>
                            <a href="?pagina=meu_salao" style="color: var(--cor-destaque, #0284C7);">Cadastrar ou vincular salão</a>
                        <?php endif; ?>
                    </span>
                </div>
            </div>
        <?php else: ?>
            <!-- Segurança -->
            <div class="card_dado_item">
                <div class="icone_dado_box">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
                </div>
                <div class="texto_dado_box">
                    <span class="label_dado">Segurança da Conta</span>
                    <span class="valor_dado">Senha criptografada</span>
                </div>
            </div>

            <!-- Atividade -->
            <div class="card_dado_item">
                <div class="icone_dado_box">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg>
                </div>
                <div class="texto_dado_box">
                    <span class="label_dado">Participação</span>
                    <span class="valor_dado">Membro NEXORA</span>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- Card de Ações Rápidas -->
    <div class="card_acoes_perfil">
        <h3 class="titulo_acoes_perfil">Ações da conta</h3>
        <div class="grupo_botoes_perfil">
            <a href="?pagina=editar_perfil" class="btn_perfil_acao btn_perfil_primario" id="btn_editar_perfil">
                Editar dados
            </a>

            <a href="?pagina=avalie" class="btn_perfil_acao btn_perfil_secundario">
                Avaliações e comentários
            </a>

            <?php if ($ehEmpresario): ?>
                <a href="?pagina=meu_salao" class="btn_perfil_acao btn_perfil_secundario">
                    Meu salão
                </a>
                <a href="?pagina=meus_servicos" class="btn_perfil_acao btn_perfil_secundario">
                    Gerenciar serviços
                </a>
            <?php endif; ?>

            <a href="../deslogar.php" class="btn_perfil_acao btn_perfil_perigo" onclick="return confirm('Deseja realmente sair da sua conta?');">
                Sair da conta
            </a>
        </div>
    </div>
</div>
