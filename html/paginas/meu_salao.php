<?php
// Área do profissional: gerenciamento do salão (para proprietário) ou visualização da equipe (para funcionário).
if (!defined('RAIZ')) {
    http_response_code(403);
    exit;
}

require_once RAIZ . '/funcoes.php';

if (empty($ehEmpresario) || empty($meuIdEmpresario)) {
    http_response_code(403);
    echo '<p class="aviso_agenda">Esta área é exclusiva para profissionais.</p>';
    return;
}

$flash = painelFlashLer();
$dadosPost = $flash['dados'] ?? [];
$profAtual = agendaBuscarProfissional($conexao, $meuIdEmpresario);
$idsalao = (int)($profAtual['salao_idsalao'] ?? 0);
$salao = $idsalao > 0 ? salaoBuscar($conexao, $idsalao) : null;
$nichosDisponiveis = agendaListarNichos();
?>
<script src="../js/painel.js" defer></script>

<h2 class="titulo_pagina_agenda">Meu salão</h2>

<?php if ($flash): ?>
    <p class="flash_painel flash_<?= htmlspecialchars($flash['tipo']) ?>" role="status"><?= htmlspecialchars($flash['texto']) ?></p>
<?php endif; ?>

<?php require RAIZ . '/includes/passos_empresario.php'; ?>

<?php if (!$salao): ?>
    <!-- Profissional legado sem salão vinculado ainda -->
    <div class="salao_duas_colunas">
        <form class="card_agenda form_painel" method="post" action="../saves/save_salao.php">
            <h3 class="subtitulo_painel">Cadastrar meu salão / espaço</h3>
            <p class="sub_agenda">
                Informe o nome do seu salão ou espaço de atendimento. Se você trabalha sozinho(a), só você aparecerá nele; se tiver equipe, poderá adicionar funcionários depois.
            </p>

            <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrfToken()) ?>">
            <input type="hidden" name="acao" value="criar_salao">

            <div class="campo_painel">
                <label for="criar_salao_nome">Nome do salão / espaço *</label>
                <input type="text" id="criar_salao_nome" name="salao_nome" maxlength="120" required
                       placeholder="Ex.: Studio Ana Paula, Barbearia Central"
                       value="<?= htmlspecialchars((string)($dadosPost['salao_nome'] ?? '')) ?>">
            </div>

            <div class="linha_campos_painel">
                <div class="campo_painel">
                    <label for="criar_salao_nicho">Segmento *</label>
                    <select id="criar_salao_nicho" name="salao_nicho" required>
                        <?php
                            $nichoAtual = agendaObterNicho($profAtual);
                            if ($nichoAtual === 'neutro') { $nichoAtual = 'cabeleireiro'; }
                        ?>
                        <?php foreach ($nichosDisponiveis as $slug => $info): ?>
                            <option value="<?= $slug ?>" <?= ($dadosPost['salao_nicho'] ?? $nichoAtual) === $slug ? 'selected' : '' ?>>
                                <?= htmlspecialchars($info['nome']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="campo_painel">
                    <label for="criar_salao_cidade">Cidade *</label>
                    <input type="text" id="criar_salao_cidade" name="salao_cidade" maxlength="120" required
                           value="<?= htmlspecialchars((string)($dadosPost['salao_cidade'] ?? ($profAtual['empre_cidade'] ?? ''))) ?>">
                </div>
            </div>

            <div class="campo_painel">
                <label for="criar_salao_desc">Descrição do salão <span class="opcional_painel">(opcional)</span></label>
                <textarea id="criar_salao_desc" name="salao_descricao" rows="2" maxlength="500"
                          placeholder="Conte um pouco sobre o espaço, diferenciais ou endereço aproximado"><?= htmlspecialchars((string)($dadosPost['salao_descricao'] ?? '')) ?></textarea>
            </div>

            <div class="botoes_painel">
                <button type="submit" class="botao_agenda">Criar salão</button>
            </div>
        </form>

        <form class="card_agenda form_painel" method="post" action="../saves/save_salao.php">
            <h3 class="subtitulo_painel">Entrar em um salão existente</h3>
            <p class="sub_agenda">
                Se você trabalha como funcionário(a) em um salão já cadastrado no NEXORA, informe o código de convite fornecido pelo proprietário.
            </p>

            <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrfToken()) ?>">
            <input type="hidden" name="acao" value="entrar_salao">

            <div class="campo_painel">
                <label for="entrar_codigo_salao">Código de convite *</label>
                <input type="text" id="entrar_codigo_salao" name="codigo_salao" maxlength="20" required
                       placeholder="Ex.: NX-A1B2C3" style="text-transform: uppercase;"
                       value="<?= htmlspecialchars((string)($dadosPost['codigo_salao'] ?? '')) ?>">
            </div>

            <div class="campo_painel">
                <label for="entrar_func_esp">Sua especialidade no salão <span class="opcional_painel">(opcional)</span></label>
                <input type="text" id="entrar_func_esp" name="func_especialidade" maxlength="120"
                       placeholder="Ex.: Barbeiro, Colorista, Manicure"
                       value="<?= htmlspecialchars((string)($dadosPost['func_especialidade'] ?? ($profAtual['empre_tipo'] ?? ''))) ?>">
            </div>

            <div class="botoes_painel">
                <button type="submit" class="botao_agenda botao_sec_agenda">Vincular ao salão</button>
            </div>
        </form>
    </div>

<?php else: ?>
    <?php
        $ehDono = ((int)$salao['dono_idempresario'] === (int)$meuIdEmpresario);
        $membros = salaoListarMembros($conexao, $idsalao, false);
        $nichoSalao = agendaNormalizarNicho($salao['salao_nicho'] ?? 'cabeleireiro');
        if ($nichoSalao === 'neutro') { $nichoSalao = 'cabeleireiro'; }
        $infoSalao = agendaInfoNicho($nichoSalao);
    ?>

    <div class="perfil_agenda">
        <!-- Resumo do Salão -->
        <div class="card_agenda salao_painel_resumo">
            <div class="salao_painel_resumo_info">
                <div class="salao_titulo_linha">
                    <h3 class="titulo_agenda" style="margin-bottom: 0;"><?= htmlspecialchars($salao['salao_nome']) ?></h3>
                    <span class="badge_papel_salao <?= $ehDono ? 'dono' : 'funcionario' ?>">
                        <?= $ehDono ? 'Proprietário(a)' : 'Funcionário(a)' ?>
                    </span>
                </div>
                <p class="sub_agenda">
                    <?= htmlspecialchars($infoSalao['nome']) ?> · <?= htmlspecialchars($salao['salao_cidade']) ?>
                    · <?= count($membros) ?> <?= count($membros) === 1 ? 'profissional' : 'profissionais' ?>
                </p>
            </div>
            <div class="acoes_agenda">
                <a class="botao_agenda" href="?pagina=salao&amp;id=<?= $idsalao ?>">Ver página do salão</a>
            </div>
        </div>

        <?php if ($ehDono): ?>
            <!-- Gestão exclusiva do Proprietário -->
            <div class="salao_duas_colunas">
                <!-- Editar Dados do Salão -->
                <form class="card_agenda form_painel" method="post" action="../saves/save_salao.php">
                    <h3 class="subtitulo_painel">Dados do salão</h3>
                    <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrfToken()) ?>">
                    <input type="hidden" name="acao" value="editar_salao">

                    <div class="campo_painel">
                        <label for="edit_salao_nome">Nome do salão *</label>
                        <input type="text" id="edit_salao_nome" name="salao_nome" maxlength="120" required
                               value="<?= htmlspecialchars((string)($dadosPost['salao_nome'] ?? $salao['salao_nome'])) ?>">
                    </div>

                    <div class="linha_campos_painel">
                        <div class="campo_painel">
                            <label for="edit_salao_nicho">Segmento *</label>
                            <select id="edit_salao_nicho" name="salao_nicho" required>
                                <?php foreach ($nichosDisponiveis as $slug => $info): ?>
                                    <option value="<?= $slug ?>" <?= ($dadosPost['salao_nicho'] ?? $nichoSalao) === $slug ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($info['nome']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="campo_painel">
                            <label for="edit_salao_cidade">Cidade *</label>
                            <input type="text" id="edit_salao_cidade" name="salao_cidade" maxlength="120" required
                                   value="<?= htmlspecialchars((string)($dadosPost['salao_cidade'] ?? $salao['salao_cidade'])) ?>">
                        </div>
                    </div>

                    <div class="campo_painel">
                        <label for="edit_salao_desc">Descrição <span class="opcional_painel">(opcional)</span></label>
                        <textarea id="edit_salao_desc" name="salao_descricao" rows="3" maxlength="500"
                                  placeholder="Apresente seu salão aos clientes..."><?= htmlspecialchars((string)($dadosPost['salao_descricao'] ?? ($salao['salao_descricao'] ?? ''))) ?></textarea>
                    </div>

                    <div class="botoes_painel">
                        <button type="submit" class="botao_agenda">Salvar dados do salão</button>
                    </div>
                </form>

                <!-- Código de Convite + Minha Especialidade -->
                <div style="display: flex; flex-direction: column; gap: 20px;">
                    <div class="card_agenda form_painel">
                        <h3 class="subtitulo_painel">Código de convite para funcionários</h3>
                        <p class="sub_agenda">
                            Compartilhe este código com seus funcionários caso eles mesmos queiram se cadastrar no NEXORA pelo formulário de cadastro e entrar diretamente no seu salão.
                        </p>

                        <div class="salao_codigo_box">
                            <code id="codigo_convite_texto"><?= htmlspecialchars($salao['salao_codigo']) ?></code>
                            <button type="button" class="botao_agenda botao_sec_agenda" id="btn_copiar_codigo">Copiar</button>
                        </div>

                        <form method="post" action="../saves/save_salao.php" data-confirmar="Gerar um novo código? O código anterior deixará de funcionar.">
                            <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrfToken()) ?>">
                            <input type="hidden" name="acao" value="regenerar_codigo">
                            <button type="submit" class="botao_agenda botao_sec_agenda">Gerar novo código</button>
                        </form>
                    </div>

                    <form class="card_agenda form_painel" method="post" action="../saves/save_salao.php">
                        <h3 class="subtitulo_painel">Minha especialidade na página</h3>
                        <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrfToken()) ?>">
                        <input type="hidden" name="acao" value="editar_especialidade">

                        <div class="campo_painel">
                            <label for="minha_esp_dono">Título / função exibida no perfil</label>
                            <input type="text" id="minha_esp_dono" name="minha_especialidade" maxlength="120" required
                                   value="<?= htmlspecialchars((string)($profAtual['empre_tipo'] ?? '')) ?>">
                        </div>
                        <div class="botoes_painel">
                            <button type="submit" class="botao_agenda botao_sec_agenda">Atualizar especialidade</button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Adicionar Funcionário Diretamente -->
            <div class="card_agenda">
                <h3 class="subtitulo_painel" style="margin-bottom: 6px;">Adicionar funcionário ao salão</h3>
                <p class="sub_agenda" style="margin-bottom: 16px;">
                    Cada funcionário terá acesso próprio ao NEXORA para moldar seus próprios serviços, definir seus horários e gerenciar seus atendimentos.
                </p>

                <div class="tabs_nichos_agenda" id="tabs_add_func">
                    <button type="button" class="tab_nicho_btn ativo" data-tab="novo" style="border:none; cursor:pointer;">Cadastrar novo funcionário</button>
                    <button type="button" class="tab_nicho_btn" data-tab="existente" style="border:none; cursor:pointer;">Vincular conta existente por e-mail</button>
                </div>

                <!-- Aba 1: Cadastrar novo funcionário -->
                <form id="form_func_novo" class="form_painel" method="post" action="../saves/save_salao.php">
                    <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrfToken()) ?>">
                    <input type="hidden" name="acao" value="cadastrar_funcionario">

                    <div class="linha_campos_painel">
                        <div class="campo_painel">
                            <label for="novo_nome">Nome completo *</label>
                            <input type="text" id="novo_nome" name="novo_nome" maxlength="120" required
                                   placeholder="Ex.: Lucas Ferreira"
                                   value="<?= htmlspecialchars((string)($dadosPost['novo_nome'] ?? '')) ?>">
                        </div>

                        <div class="campo_painel">
                            <label for="novo_email">E-mail de acesso *</label>
                            <input type="email" id="novo_email" name="novo_email" maxlength="180" required
                                   placeholder="lucas@email.com"
                                   value="<?= htmlspecialchars((string)($dadosPost['novo_email'] ?? '')) ?>">
                        </div>
                    </div>

                    <div class="linha_campos_painel">
                        <div class="campo_painel">
                            <label for="novo_telefone">Telefone / WhatsApp *</label>
                            <input type="text" id="novo_telefone" name="novo_telefone" maxlength="15" required
                                   placeholder="(62) 98765-4321"
                                   value="<?= htmlspecialchars((string)($dadosPost['novo_telefone'] ?? '')) ?>">
                        </div>

                        <div class="campo_painel">
                            <label for="novo_especialidade">Especialidade / função <span class="opcional_painel">(opcional)</span></label>
                            <input type="text" id="novo_especialidade" name="novo_especialidade" maxlength="120"
                                   placeholder="Ex.: Barbeiro, Colorista, Nail Designer"
                                   value="<?= htmlspecialchars((string)($dadosPost['novo_especialidade'] ?? '')) ?>">
                        </div>
                    </div>

                    <div class="campo_painel">
                        <label for="novo_senha">Senha inicial *</label>
                        <input type="password" id="novo_senha" name="novo_senha" required autocomplete="new-password"
                               placeholder="Mínimo 8 caracteres, 1 número e 1 letra maiúscula">
                        <small>O funcionário usará este e-mail e senha para entrar e configurar os próprios serviços.</small>
                    </div>

                    <div class="botoes_painel">
                        <button type="submit" class="botao_agenda">Cadastrar funcionário</button>
                    </div>
                </form>

                <!-- Aba 2: Vincular conta existente -->
                <form id="form_func_existente" class="form_painel" method="post" action="../saves/save_salao.php" hidden>
                    <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrfToken()) ?>">
                    <input type="hidden" name="acao" value="adicionar_funcionario_email">

                    <div class="linha_campos_painel">
                        <div class="campo_painel">
                            <label for="func_email">E-mail da conta existente no NEXORA *</label>
                            <input type="email" id="func_email" name="func_email" maxlength="180" required
                                   placeholder="profissional@email.com"
                                   value="<?= htmlspecialchars((string)($dadosPost['func_email'] ?? '')) ?>">
                        </div>

                        <div class="campo_painel">
                            <label for="func_especialidade">Especialidade / função <span class="opcional_painel">(opcional)</span></label>
                            <input type="text" id="func_especialidade" name="func_especialidade" maxlength="120"
                                   placeholder="Ex.: Manicure, Maquiadora, Barbeiro"
                                   value="<?= htmlspecialchars((string)($dadosPost['func_especialidade'] ?? '')) ?>">
                        </div>
                    </div>

                    <div class="botoes_painel">
                        <button type="submit" class="botao_agenda">Adicionar à equipe</button>
                    </div>
                </form>
            </div>

        <?php else: ?>
            <!-- Visão do Funcionário -->
            <div class="salao_duas_colunas">
                <div class="card_agenda form_painel">
                    <h3 class="subtitulo_painel">Sobre o salão</h3>
                    <p class="sub_agenda">
                        Você faz parte da equipe do salão <strong><?= htmlspecialchars($salao['salao_nome']) ?></strong>, administrado por <strong><?= htmlspecialchars($salao['dono_nome'] ?? 'Proprietário') ?></strong>.
                    </p>
                    <?php if (!empty($salao['salao_descricao'])): ?>
                        <p class="salao_descricao_texto"><?= nl2br(htmlspecialchars($salao['salao_descricao'])) ?></p>
                    <?php endif; ?>
                    <p class="sub_agenda">
                        Aqui no NEXORA você tem total autonomia para moldar os seus próprios serviços, preços e horários de atendimento.
                    </p>
                    <div class="botoes_painel">
                        <a class="botao_agenda" href="?pagina=meus_servicos">Moldar meus serviços</a>
                        <a class="botao_agenda botao_sec_agenda" href="?pagina=meus_horarios">Meus horários</a>
                    </div>
                </div>

                <form class="card_agenda form_painel" method="post" action="../saves/save_salao.php">
                    <h3 class="subtitulo_painel">Minha especialidade no salão</h3>
                    <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrfToken()) ?>">
                    <input type="hidden" name="acao" value="editar_especialidade">

                    <div class="campo_painel">
                        <label for="minha_esp_func">Título / função exibida no seu perfil e no salão</label>
                        <input type="text" id="minha_esp_func" name="minha_especialidade" maxlength="120" required
                               value="<?= htmlspecialchars((string)($profAtual['empre_tipo'] ?? '')) ?>">
                    </div>
                    <div class="botoes_painel">
                        <button type="submit" class="botao_agenda">Salvar especialidade</button>
                    </div>
                </form>
            </div>
        <?php endif; ?>

        <!-- Lista de Membros da Equipe -->
        <div>
            <h3 class="subtitulo_agenda">Equipe do salão (<?= count($membros) ?>)</h3>
            <ul class="lista_agenda">
                <?php foreach ($membros as $m): ?>
                    <?php
                        $idM = (int)$m['idempresario'];
                        $mDono = ((int)$salao['dono_idempresario'] === $idM) || (($m['empre_papel'] ?? '') === 'dono');
                        $fotoM = !empty($m['user_fotos']) ? '../uploads/usuarios/' . $m['user_fotos'] : '../imagens/fotouser.png';
                    ?>
                    <li class="card_agenda item_agenda item_cliente_painel">
                        <img class="avatar_cliente_painel" src="<?= htmlspecialchars($fotoM) ?>" alt="Foto de <?= htmlspecialchars($m['user_nome']) ?>" onerror="this.onerror=null;this.src='../imagens/fotouser.png';">
                        <div class="info_cliente_painel">
                            <div class="linha_nome_cliente_painel">
                                <strong><?= htmlspecialchars($m['user_nome']) ?></strong>
                                <span class="badge_papel_salao <?= $mDono ? 'dono' : 'funcionario' ?>">
                                    <?= $mDono ? 'Proprietário(a)' : 'Funcionário(a)' ?>
                                </span>
                                <?php if ($idM === (int)$meuIdEmpresario): ?>
                                    <span class="badge_anamnese_status registrada">Você</span>
                                <?php endif; ?>
                            </div>
                            <p><?= htmlspecialchars($m['empre_tipo']) ?></p>
                            <p class="sub_agenda">
                                <?= (int)$m['total_servicos'] ?> serviço<?= (int)$m['total_servicos'] === 1 ? '' : 's' ?> cadastrado<?= (int)$m['total_servicos'] === 1 ? '' : 's' ?>
                            </p>
                        </div>
                        <div class="acoes_agenda">
                            <a class="botao_agenda botao_sec_agenda" href="?pagina=profissional&amp;id=<?= $idM ?>">Ver perfil</a>
                            <?php if ($ehDono && !$mDono): ?>
                                <form method="post" action="../saves/save_salao.php" data-confirmar="Remover <?= htmlspecialchars($m['user_nome'], ENT_QUOTES) ?> da equipe do salão?">
                                    <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrfToken()) ?>">
                                    <input type="hidden" name="acao" value="remover_funcionario">
                                    <input type="hidden" name="id_empresario" value="<?= $idM ?>">
                                    <button type="submit" class="botao_agenda botao_perigo_painel">Remover</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
<?php endif; ?>

<script>
(function () {
    'use strict';

    var btnCopiar = document.getElementById('btn_copiar_codigo');
    var codeEl = document.getElementById('codigo_convite_texto');
    if (btnCopiar && codeEl) {
        btnCopiar.addEventListener('click', function () {
            var texto = codeEl.textContent.trim();
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(texto).then(function () {
                    btnCopiar.textContent = 'Copiado!';
                    setTimeout(function () { btnCopiar.textContent = 'Copiar'; }, 1800);
                });
            }
        });
    }

    var tabsWrap = document.getElementById('tabs_add_func');
    var formNovo = document.getElementById('form_func_novo');
    var formExistente = document.getElementById('form_func_existente');
    if (tabsWrap && formNovo && formExistente) {
        var botoes = tabsWrap.querySelectorAll('[data-tab]');
        botoes.forEach(function (btn) {
            btn.addEventListener('click', function () {
                var aba = btn.getAttribute('data-tab');
                botoes.forEach(function (b) { b.classList.toggle('ativo', b === btn); });
                formNovo.hidden = (aba !== 'novo');
                formExistente.hidden = (aba !== 'existente');
            });
        });
    }

    var tel = document.getElementById('novo_telefone');
    if (tel) {
        tel.addEventListener('input', function () {
            var v = tel.value.replace(/\D/g, '').slice(0, 11);
            if (v.length > 6) {
                v = v.length > 10
                    ? '(' + v.slice(0, 2) + ') ' + v.slice(2, 7) + '-' + v.slice(7)
                    : '(' + v.slice(0, 2) + ') ' + v.slice(2, 6) + '-' + v.slice(6);
            } else if (v.length > 2) {
                v = '(' + v.slice(0, 2) + ') ' + v.slice(2);
            } else if (v.length > 0) {
                v = '(' + v;
            }
            tel.value = v;
        });
    }
})();
</script>
