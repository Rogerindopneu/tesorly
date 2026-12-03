<?php
// Área do empresário: clientes que já agendaram com ele e acesso à Ficha de Anamnese.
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
$clientes = agendaListarClientesDoEmpresario($conexao, $meuIdEmpresario);
$mapaAnamnese = anamneseMapaPorEmpresario($conexao, $meuIdEmpresario);
?>
<h2 class="titulo_pagina_agenda">Meus clientes</h2>

<?php if ($flash): ?>
    <p class="flash_painel flash_<?= htmlspecialchars($flash['tipo']) ?>" role="status"><?= htmlspecialchars($flash['texto']) ?></p>
<?php endif; ?>

<?php if (!$clientes): ?>
    <p class="aviso_agenda">Ainda não há clientes com agendamento. Eles aparecem aqui assim que alguém agendar com você.</p>
<?php else: ?>
    <ul class="lista_agenda">
        <?php foreach ($clientes as $c): ?>
            <?php
                $idCli = (int)$c['idusuarios'];
                $foto = !empty($c['user_fotos']) ? '../uploads/usuarios/' . $c['user_fotos'] : '../imagens/fotouser.png';
                $telefone = (string)($c['user_telefone'] ?? '');
                $soNumeros = preg_replace('/\D/', '', $telefone);
                $infoAnamnese = $mapaAnamnese[$idCli] ?? null;
            ?>
            <li class="card_agenda item_agenda item_cliente_painel">
                <img class="avatar_cliente_painel" src="<?= htmlspecialchars($foto) ?>" alt="Foto de <?= htmlspecialchars($c['user_nome']) ?>">
                <div class="info_cliente_painel">
                    <div class="linha_nome_cliente_painel">
                        <strong><?= htmlspecialchars($c['user_nome']) ?></strong>
                        <?php if ($infoAnamnese): ?>
                            <span class="badge_anamnese_status registrada">
                                Ficha atualizada em <?= date('d/m/Y', strtotime($infoAnamnese['anam_atualizado_em'])) ?>
                            </span>
                        <?php else: ?>
                            <span class="badge_anamnese_status pendente">Sem anamnese</span>
                        <?php endif; ?>
                    </div>
                    <p>
                        <?php if ($soNumeros !== ''): ?>
                            <a class="link_tel_painel" href="tel:<?= htmlspecialchars($soNumeros) ?>"><?= htmlspecialchars($telefone) ?></a>
                        <?php else: ?>
                            Sem telefone cadastrado
                        <?php endif; ?>
                    </p>
                    <p class="sub_agenda">
                        <?= (int)$c['total'] ?> agendamento<?= (int)$c['total'] === 1 ? '' : 's' ?>
                        · mais recente: <?= date('d/m/Y', strtotime($c['mais_recente'])) ?> às <?= date('H:i', strtotime($c['mais_recente'])) ?>
                    </p>
                </div>
                <div class="acoes_agenda">
                    <a class="botao_agenda" href="?pagina=cliente&amp;id=<?= $idCli ?>">Ficha de Anamnese</a>
                </div>
            </li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>
