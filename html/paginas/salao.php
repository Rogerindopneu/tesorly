<?php
// Página pública de um Salão: exibe dados do salão, proprietário(a) e toda a equipe com seus serviços.
if (!defined('RAIZ')) {
    http_response_code(403);
    exit;
}

require_once RAIZ . '/funcoes.php';

if (!isset($_SESSION['id'])) {
    echo '<p class="aviso_agenda">Faça <a href="../login.php">login</a> para visualizar este salão.</p>';
    return;
}

$idsalao = (int)($_GET['id'] ?? 0);
$salao = salaoBuscar($conexao, $idsalao);

if (!$salao) {
    echo '<div class="card_agenda">';
    echo '<p class="aviso_agenda">Salão não encontrado. <a href="?pagina=profissionais">Voltar para profissionais</a></p>';
    echo '</div>';
    return;
}

$nichoSalao = agendaNormalizarNicho($salao['salao_nicho'] ?? 'cabeleireiro');
if ($nichoSalao === 'neutro') {
    $nichoSalao = 'cabeleireiro';
}
$infoNicho = agendaInfoNicho($nichoSalao);
$membros = salaoListarMembros($conexao, $idsalao, true);
$totalMembros = count($membros);

$donoFoto = !empty($salao['dono_foto']) ? '../uploads/usuarios/' . $salao['dono_foto'] : '../imagens/fotouser.png';
?>

<section class="perfil_agenda salao_publico_wrap">
    <!-- Cabeçalho do Salão -->
    <div class="card_agenda salao_hero_card">
        <div class="salao_hero_topo">
            <div class="salao_icone_capa" aria-hidden="true">
                <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                    <polyline points="9 22 9 12 15 12 15 22"></polyline>
                </svg>
            </div>

            <div class="salao_hero_info">
                <div class="salao_titulo_linha">
                    <h2 class="titulo_agenda" style="margin-bottom: 0;"><?= htmlspecialchars($salao['salao_nome']) ?></h2>
                    <span class="badge_nicho_card badge_nicho_<?= htmlspecialchars($nichoSalao) ?>">
                        <?= htmlspecialchars($infoNicho['nome']) ?>
                    </span>
                </div>

                <p class="sub_agenda salao_meta_linha">
                    <span><?= htmlspecialchars($salao['salao_cidade']) ?></span>
                    <span>·</span>
                    <span><?= $totalMembros ?> <?= $totalMembros === 1 ? 'profissional' : 'profissionais' ?></span>
                </p>

                <?php if (!empty($salao['salao_descricao'])): ?>
                    <p class="salao_descricao_texto"><?= nl2br(htmlspecialchars($salao['salao_descricao'])) ?></p>
                <?php endif; ?>

                <?php if (!empty($salao['dono_nome'])): ?>
                    <div class="salao_dono_destaque">
                        <img src="<?= htmlspecialchars($donoFoto) ?>" alt="Proprietário(a)" class="salao_dono_avatar" onerror="this.onerror=null;this.src='../imagens/fotouser.png';">
                        <span>
                            Proprietário(a): <strong><?= htmlspecialchars($salao['dono_nome']) ?></strong>
                        </span>
                    </div>
                <?php endif; ?>
            </div>

            <a class="link_voltar_agenda" href="?pagina=profissionais">← Buscar profissionais e salões</a>
        </div>
    </div>

    <!-- Lista de Profissionais do Salão -->
    <div>
        <h3 class="subtitulo_agenda" style="margin-top: 6px;">
            <?= $totalMembros === 1 ? 'Profissional do salão' : 'Equipe e profissionais do salão (' . $totalMembros . ')' ?>
        </h3>
        <p class="sub_agenda" style="margin-bottom: 14px;">
            Cada profissional possui agenda e serviços próprios. Escolha com quem deseja agendar.
        </p>

        <?php if (!$membros): ?>
            <p class="aviso_agenda">Este salão ainda não possui profissionais ativos.</p>
        <?php else: ?>
            <div class="salao_equipe_grid">
                <?php foreach ($membros as $m): ?>
                    <?php
                        $idMembro = (int)$m['idempresario'];
                        $ehDonoMembro = ((int)$salao['dono_idempresario'] === $idMembro) || (($m['empre_papel'] ?? '') === 'dono');
                        $fotoMembro = !empty($m['user_fotos']) ? '../uploads/usuarios/' . $m['user_fotos'] : '../imagens/fotouser.png';
                        $servsMembro = $m['servicos'] ?? [];
                    ?>
                    <article class="card_agenda salao_membro_card">
                        <div class="salao_membro_topo">
                            <img class="foto_prof_agenda" src="<?= htmlspecialchars($fotoMembro) ?>" alt="Foto de <?= htmlspecialchars($m['user_nome']) ?>" onerror="this.onerror=null;this.src='../imagens/fotouser.png';">
                            <div class="salao_membro_identidade">
                                <div class="salao_membro_nome_linha">
                                    <h3><?= htmlspecialchars($m['user_nome']) ?></h3>
                                    <span class="badge_papel_salao <?= $ehDonoMembro ? 'dono' : 'funcionario' ?>">
                                        <?= $ehDonoMembro ? 'Proprietário(a)' : 'Profissional' ?>
                                    </span>
                                </div>
                                <p class="sub_agenda"><?= htmlspecialchars($m['empre_tipo'] ?: $infoNicho['nome']) ?></p>
                            </div>
                        </div>

                        <div class="salao_membro_servicos">
                            <span class="salao_servicos_titulo">Serviços oferecidos:</span>
                            <?php if (!$servsMembro): ?>
                                <p class="sub_agenda">Ainda não cadastrou serviços.</p>
                            <?php else: ?>
                                <ul class="salao_lista_servicos_mini">
                                    <?php foreach (array_slice($servsMembro, 0, 4) as $sv): ?>
                                        <li>
                                            <span class="sv_nome"><?= htmlspecialchars($sv['serv_nome']) ?></span>
                                            <span class="sv_meta">
                                                <?= htmlspecialchars(agendaDuracaoTexto($sv['serv_tempo'])) ?> · R$ <?= number_format((float)$sv['serv_valor'], 2, ',', '.') ?>
                                            </span>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                                <?php if (count($servsMembro) > 4): ?>
                                    <p class="sub_agenda">+ <?= count($servsMembro) - 4 ?> serviço(s) no perfil</p>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>

                        <div class="salao_membro_rodape">
                            <a class="botao_agenda" href="?pagina=profissional&amp;id=<?= $idMembro ?>">Ver agenda e horários</a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
