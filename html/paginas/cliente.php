<?php
// Perfil individual do cliente na área do profissional + Ficha de Anamnese exclusiva.
if (!defined('RAIZ')) {
    http_response_code(403);
    exit;
}

require_once RAIZ . '/funcoes.php';

$idempresarioReal = isset($_SESSION['id']) ? agendaIdEmpresarioDoUsuario($conexao, (int)$_SESSION['id']) : null;
if (empty($ehEmpresario) || $idempresarioReal === null) {
    http_response_code(403);
    echo '<p class="aviso_agenda">Acesso restrito exclusivamente a profissionais.</p>';
    return;
}

$idcliente = (int)($_GET['id'] ?? 0);
$cliente = anamneseBuscarClienteDoEmpresario($conexao, $idempresarioReal, $idcliente);

if (!$cliente) {
    echo '<div class="card_agenda">';
    echo '<p class="aviso_agenda">Cliente não encontrado na sua carteira de atendimentos. Somente clientes que possuem agendamento registrado com você podem ter ficha de anamnese consultada ou criada.</p>';
    echo '<p style="margin-top: 12px;"><a class="botao_agenda botao_sec_agenda" href="?pagina=clientes">← Voltar para Meus clientes</a></p>';
    echo '</div>';
    return;
}

$flash = painelFlashLer();
$ficha = anamneseBuscarFicha($conexao, $idempresarioReal, $idcliente);
$temFicha = ($ficha !== null);

$rascunhoErro = isset($flash['dados']['conteudo']) && is_string($flash['dados']['conteudo'])
    ? $flash['dados']['conteudo']
    : null;

$conteudoExibido = $rascunhoErro !== null
    ? $rascunhoErro
    : ($temFicha ? (string)$ficha['anam_conteudo'] : '');

// Inicia em modo de edição automaticamente quando ainda não há ficha, quando houve erro de envio ou quando ?editar=1
$modoEdicao = (!$temFicha) || ($rascunhoErro !== null) || (($_GET['editar'] ?? '') === '1');

$foto = !empty($cliente['user_fotos']) ? '../uploads/usuarios/' . $cliente['user_fotos'] : '../imagens/fotouser.png';
$telefone = (string)($cliente['user_telefone'] ?? '');
$soNumeros = preg_replace('/\D/', '', $telefone);
$totalAgend = (int)($cliente['total'] ?? 0);
?>

<section class="perfil_agenda">
    <!-- Cabeçalho do Perfil do Cliente -->
    <div class="card_agenda cabecalho_prof_agenda">
        <img class="foto_prof_agenda" src="<?= htmlspecialchars($foto) ?>" alt="Foto de <?= htmlspecialchars($cliente['user_nome']) ?>">
        <div>
            <h2><?= htmlspecialchars($cliente['user_nome']) ?></h2>
            <p class="sub_agenda">
                <?php if ($soNumeros !== ''): ?>
                    <a class="link_tel_painel" href="tel:<?= htmlspecialchars($soNumeros) ?>"><?= htmlspecialchars($telefone) ?></a>
                <?php else: ?>
                    Sem telefone cadastrado
                <?php endif; ?>
                <?php if ($totalAgend > 0 && !empty($cliente['mais_recente'])): ?>
                    · <?= $totalAgend ?> agendamento<?= $totalAgend === 1 ? '' : 's' ?>
                    (último em <?= date('d/m/Y', strtotime($cliente['mais_recente'])) ?>)
                <?php endif; ?>
            </p>
        </div>
        <a class="link_voltar_agenda" href="?pagina=clientes">← Meus clientes</a>
    </div>

    <?php if ($flash): ?>
        <p class="flash_painel flash_<?= htmlspecialchars($flash['tipo']) ?>" role="status"><?= htmlspecialchars($flash['texto']) ?></p>
    <?php endif; ?>

    <!-- Seção Exclusiva: Ficha de Anamnese -->
    <div class="card_agenda anamnese_card" id="ficha_anamnese">
        <div class="anamnese_topo">
            <div class="anamnese_titulo_bloco">
                <div class="anamnese_titulo_linha">
                    <h3 class="titulo_agenda" style="margin-bottom: 0;">Ficha de Anamnese</h3>
                    <span class="anamnese_selo_privado" title="O cliente nunca tem acesso a este conteúdo">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
                        Privado ao profissional
                    </span>
                </div>

                <?php if ($temFicha && !empty($ficha['anam_atualizado_em'])): ?>
                    <p class="anamnese_meta_data">
                        Última atualização em <strong><?= date('d/m/Y \à\s H:i', strtotime($ficha['anam_atualizado_em'])) ?></strong>
                    </p>
                <?php endif; ?>
            </div>

            <?php if ($temFicha): ?>
                <div id="anamnese_acoes_leitura" <?= $modoEdicao ? 'hidden' : '' ?>>
                    <a href="?pagina=cliente&amp;id=<?= $idcliente ?>&amp;editar=1#ficha_anamnese"
                       class="botao_agenda botao_sec_agenda"
                       id="btn_habilitar_edicao_anamnese">
                        Editar ficha
                    </a>
                </div>
            <?php endif; ?>
        </div>

        <?php if (!$temFicha): ?>
            <p class="anamnese_aviso_vazio" role="status">
                Nenhuma anamnese foi registrada para este cliente. Utilize o espaço abaixo para iniciar suas anotações.
            </p>
        <?php endif; ?>

        <form id="form_anamnese" class="anamnese_form" method="post" action="../saves/save_anamnese.php">
            <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrfToken()) ?>">
            <input type="hidden" name="idcliente" value="<?= $idcliente ?>">

            <label class="sr_only_anamnese" for="anam_conteudo">Conteúdo da Ficha de Anamnese</label>
            <textarea
                id="anam_conteudo"
                name="conteudo"
                class="anamnese_textarea <?= (!$modoEdicao && $temFicha) ? 'modo_leitura' : '' ?>"
                rows="12"
                <?= (!$modoEdicao && $temFicha) ? 'readonly' : '' ?>
                placeholder="Registre livremente observações importantes, histórico de atendimentos, sensibilidades, preferências, fórmulas utilizadas ou particularidades deste cliente..."
            ><?= htmlspecialchars($conteudoExibido) ?></textarea>

            <?php if ($temFicha): ?>
                <p id="anamnese_dica_leitura" class="sub_agenda anamnese_dica" <?= $modoEdicao ? 'hidden' : '' ?>>
                    Ficha em modo de consulta. Clique em <strong>Editar ficha</strong> para atualizar as informações.
                </p>
            <?php endif; ?>

            <div id="anamnese_acoes_edicao" class="botoes_painel anamnese_rodape_form" <?= (!$modoEdicao && $temFicha) ? 'hidden' : '' ?>>
                <button type="submit" class="botao_agenda">Salvar ficha</button>
                <?php if ($temFicha): ?>
                    <a href="?pagina=cliente&amp;id=<?= $idcliente ?>#ficha_anamnese"
                       class="botao_agenda botao_sec_agenda"
                       id="btn_cancelar_edicao_anamnese">
                        Cancelar
                    </a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</section>

<script>
(function () {
    'use strict';

    var textarea = document.getElementById('anam_conteudo');
    var btnEditar = document.getElementById('btn_habilitar_edicao_anamnese');
    var btnCancelar = document.getElementById('btn_cancelar_edicao_anamnese');
    var blocoLeitura = document.getElementById('anamnese_acoes_leitura');
    var blocoEdicao = document.getElementById('anamnese_acoes_edicao');
    var dicaLeitura = document.getElementById('anamnese_dica_leitura');

    if (!textarea) {
        return;
    }

    var valorOriginal = textarea.value;

    function ajustarAltura() {
        textarea.style.height = 'auto';
        var novaAltura = Math.max(260, textarea.scrollHeight + 4);
        textarea.style.height = novaAltura + 'px';
    }

    ajustarAltura();
    textarea.addEventListener('input', ajustarAltura);

    if (btnEditar) {
        btnEditar.addEventListener('click', function (e) {
            e.preventDefault();
            textarea.removeAttribute('readonly');
            textarea.classList.remove('modo_leitura');
            if (blocoLeitura) { blocoLeitura.hidden = true; }
            if (dicaLeitura) { dicaLeitura.hidden = true; }
            if (blocoEdicao) { blocoEdicao.hidden = false; }
            ajustarAltura();
            textarea.focus();
            var fim = textarea.value.length;
            if (textarea.setSelectionRange) {
                textarea.setSelectionRange(fim, fim);
            }
        });
    }

    if (btnCancelar) {
        btnCancelar.addEventListener('click', function (e) {
            e.preventDefault();
            textarea.value = valorOriginal;
            textarea.setAttribute('readonly', 'readonly');
            textarea.classList.add('modo_leitura');
            if (blocoEdicao) { blocoEdicao.hidden = true; }
            if (blocoLeitura) { blocoLeitura.hidden = false; }
            if (dicaLeitura) { dicaLeitura.hidden = false; }
            ajustarAltura();
        });
    }
})();
</script>
