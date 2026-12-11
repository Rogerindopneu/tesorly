<?php
require_once RAIZ . '/funcoes.php';

$cidade = is_string($_GET['cidade'] ?? null) ? trim($_GET['cidade']) : '';
$busca = is_string($_GET['busca'] ?? null) ? trim($_GET['busca']) : '';
$nichoFiltro = is_string($_GET['nicho'] ?? null) ? trim($_GET['nicho']) : '';
$tipoExibicao = is_string($_GET['tipo'] ?? null) ? trim($_GET['tipo']) : 'todos';
if (!in_array($tipoExibicao, ['todos', 'saloes', 'profissionais'], true)) {
    $tipoExibicao = 'todos';
}

$cidades = agendaListarCidades($conexao);
$nichosDisponiveis = agendaListarNichos();

$saloes = ($tipoExibicao === 'todos' || $tipoExibicao === 'saloes')
    ? salaoListar($conexao, $cidade, $nichoFiltro, $busca)
    : [];

$profissionais = ($tipoExibicao === 'todos' || $tipoExibicao === 'profissionais')
    ? agendaListarProfissionais($conexao, $cidade, $nichoFiltro, $busca)
    : [];

function montarQueryProfissionais($nicho, $cidade, $busca, $tipo) {
    $params = ['pagina' => 'profissionais'];
    if ($nicho !== '') { $params['nicho'] = $nicho; }
    if ($cidade !== '') { $params['cidade'] = $cidade; }
    if ($busca !== '') { $params['busca'] = $busca; }
    if ($tipo !== '' && $tipo !== 'todos') { $params['tipo'] = $tipo; }
    return '?' . http_build_query($params);
}
?>
<h2 class="titulo_pagina_agenda">Salões e Profissionais</h2>

<!-- Filtros por Categoria + Tipo (Tudo / Salões / Profissionais) -->
<div class="filtros_topo_wrap">
    <nav class="tabs_nichos_agenda" aria-label="Filtrar por categoria">
        <a href="<?= htmlspecialchars(montarQueryProfissionais('', $cidade, $busca, $tipoExibicao)) ?>"
           class="tab_nicho_btn <?= $nichoFiltro === '' ? 'ativo' : '' ?>">
           Todos
        </a>
        <?php foreach ($nichosDisponiveis as $slug => $info): ?>
            <?php $ativo = ($nichoFiltro === $slug); ?>
            <a href="<?= htmlspecialchars(montarQueryProfissionais($slug, $cidade, $busca, $tipoExibicao)) ?>"
               class="tab_nicho_btn <?= $ativo ? 'ativo' : '' ?> tab_nicho_<?= $slug ?>">
               <?= htmlspecialchars($info['nome']) ?>
            </a>
        <?php endforeach; ?>
    </nav>

    <nav class="tabs_nichos_agenda" aria-label="Filtrar por tipo de resultado">
        <a href="<?= htmlspecialchars(montarQueryProfissionais($nichoFiltro, $cidade, $busca, 'todos')) ?>"
           class="tab_nicho_btn <?= $tipoExibicao === 'todos' ? 'ativo' : '' ?>">Tudo</a>
        <a href="<?= htmlspecialchars(montarQueryProfissionais($nichoFiltro, $cidade, $busca, 'saloes')) ?>"
           class="tab_nicho_btn <?= $tipoExibicao === 'saloes' ? 'ativo' : '' ?>">Salões</a>
        <a href="<?= htmlspecialchars(montarQueryProfissionais($nichoFiltro, $cidade, $busca, 'profissionais')) ?>"
           class="tab_nicho_btn <?= $tipoExibicao === 'profissionais' ? 'ativo' : '' ?>">Profissionais</a>
    </nav>
</div>

<form class="card_agenda filtro_prof_agenda" method="get" action="">
    <input type="hidden" name="pagina" value="profissionais">
    <?php if ($nichoFiltro !== ''): ?>
        <input type="hidden" name="nicho" value="<?= htmlspecialchars($nichoFiltro) ?>">
    <?php endif; ?>
    <?php if ($tipoExibicao !== 'todos'): ?>
        <input type="hidden" name="tipo" value="<?= htmlspecialchars($tipoExibicao) ?>">
    <?php endif; ?>

    <div class="campo_filtro_agenda">
        <label for="filtro_busca">Buscar por nome</label>
        <input type="search" id="filtro_busca" name="busca" maxlength="100" autocomplete="off"
               placeholder="Nome do salão ou do profissional" value="<?= htmlspecialchars($busca) ?>">
    </div>

    <div class="campo_filtro_agenda">
        <label for="filtro_cidade">Cidade</label>
        <input type="search" id="filtro_cidade" name="cidade" list="lista_cidades" maxlength="100" autocomplete="off"
               placeholder="Digite o nome da cidade" value="<?= htmlspecialchars($cidade) ?>" onchange="this.form.submit()">
        <datalist id="lista_cidades">
            <?php foreach ($cidades as $c): ?>
                <option value="<?= htmlspecialchars($c) ?>"></option>
            <?php endforeach; ?>
        </datalist>
    </div>

    <button type="submit" class="botao_agenda">Buscar</button>
    <?php if ($cidade !== '' || $nichoFiltro !== '' || $busca !== '' || $tipoExibicao !== 'todos'): ?>
        <a class="botao_agenda botao_sec_agenda" href="?pagina=profissionais">Limpar</a>
    <?php endif; ?>
</form>

<?php if ($cidade !== '' || $nichoFiltro !== '' || $busca !== ''): ?>
    <p class="sub_agenda resultado_filtro_agenda">
        <?php if ($tipoExibicao !== 'profissionais'): ?>
            <strong><?= count($saloes) ?></strong> sal<?= count($saloes) === 1 ? 'ão' : 'ões' ?>
        <?php endif; ?>
        <?php if ($tipoExibicao === 'todos'): ?> · <?php endif; ?>
        <?php if ($tipoExibicao !== 'saloes'): ?>
            <strong><?= count($profissionais) ?></strong> profissiona<?= count($profissionais) === 1 ? 'l' : 'is' ?>
        <?php endif; ?>
        <?php if ($busca !== ''): ?> para “<?= htmlspecialchars($busca) ?>”<?php endif; ?>
        <?php if ($nichoFiltro !== ''): ?> no segmento <strong><?= htmlspecialchars($nichosDisponiveis[$nichoFiltro]['nome'] ?? $nichoFiltro) ?></strong><?php endif; ?>
        <?php if ($cidade !== ''): ?> em “<?= htmlspecialchars($cidade) ?>”<?php endif; ?>
    </p>
<?php endif; ?>

<?php if (!$saloes && !$profissionais): ?>
    <p class="aviso_agenda">
        <?php if ($cidade !== '' || $nichoFiltro !== '' || $busca !== '' || $tipoExibicao !== 'todos'): ?>
            Nenhum salão ou profissional encontrado com os filtros aplicados. <a href="?pagina=profissionais">Ver todos</a>
        <?php else: ?>
            Nenhum salão ou profissional cadastrado ainda.
        <?php endif; ?>
    </p>
<?php else: ?>

    <?php if ($saloes && ($tipoExibicao === 'todos' || $tipoExibicao === 'saloes')): ?>
        <h3 class="subtitulo_agenda" style="margin-top: 12px;">Salões (<?= count($saloes) ?>)</h3>
        <div class="grid_prof_agenda">
            <?php foreach ($saloes as $sl): ?>
                <?php
                    $nichoS = agendaNormalizarNicho($sl['salao_nicho'] ?? 'cabeleireiro');
                    if ($nichoS === 'neutro') { $nichoS = 'cabeleireiro'; }
                    $infoS = agendaInfoNicho($nichoS);
                    $qtdMembros = (int)($sl['total_profissionais'] ?? 1);
                ?>
                <article class="card_agenda card_prof_agenda card_salao_busca">
                    <div class="card_prof_topo">
                        <span class="badge_nicho_card badge_nicho_<?= htmlspecialchars($nichoS) ?>">
                            <?= htmlspecialchars($infoS['nome']) ?>
                        </span>
                    </div>
                    <div class="icone_salao_busca" aria-hidden="true">
                        <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                            <polyline points="9 22 9 12 15 12 15 22"></polyline>
                        </svg>
                    </div>
                    <h3><?= htmlspecialchars($sl['salao_nome']) ?></h3>
                    <?php if (!empty($sl['dono_nome'])): ?>
                        <p class="sub_agenda">Proprietário(a): <strong><?= htmlspecialchars($sl['dono_nome']) ?></strong></p>
                    <?php endif; ?>
                    <p class="sub_agenda">
                        <?= htmlspecialchars($sl['salao_cidade']) ?> · <?= $qtdMembros ?> <?= $qtdMembros === 1 ? 'profissional' : 'profissionais' ?>
                    </p>
                    <a class="botao_agenda" href="?pagina=salao&amp;id=<?= (int)$sl['idsalao'] ?>">Ver salão</a>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if ($profissionais && ($tipoExibicao === 'todos' || $tipoExibicao === 'profissionais')): ?>
        <h3 class="subtitulo_agenda">Profissionais (<?= count($profissionais) ?>)</h3>
        <div class="grid_prof_agenda">
            <?php foreach ($profissionais as $p): ?>
                <?php
                    $foto = !empty($p['user_fotos']) ? '../uploads/usuarios/' . $p['user_fotos'] : '../imagens/fotouser.png';
                    $nichoP = agendaObterNicho($p);
                    if ($nichoP === 'neutro') { $nichoP = 'cabeleireiro'; }
                    $infoP = agendaInfoNicho($nichoP);
                    $idSalaoP = (int)($p['idsalao'] ?? 0);
                    $nomeSalaoP = trim((string)($p['salao_nome'] ?? ''));
                ?>
                <article class="card_agenda card_prof_agenda">
                    <div class="card_prof_topo">
                        <span class="badge_nicho_card badge_nicho_<?= htmlspecialchars($nichoP) ?>">
                            <?= htmlspecialchars($infoP['nome']) ?>
                        </span>
                    </div>
                    <img class="foto_prof_agenda" src="<?= htmlspecialchars($foto) ?>" alt="Foto de <?= htmlspecialchars($p['user_nome']) ?>" onerror="this.onerror=null;this.src='../imagens/fotouser.png';">
                    <h3><?= htmlspecialchars($p['user_nome']) ?></h3>
                    <p class="sub_agenda"><?= htmlspecialchars($p['empre_tipo'] ?? $infoP['nome']) ?> · <?= htmlspecialchars($p['empre_cidade']) ?></p>

                    <?php if ($idSalaoP > 0 && $nomeSalaoP !== ''): ?>
                        <a class="badge_salao_card_link" href="?pagina=salao&amp;id=<?= $idSalaoP ?>" title="Ver salão <?= htmlspecialchars($nomeSalaoP) ?>">
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                                <polyline points="9 22 9 12 15 12 15 22"></polyline>
                            </svg>
                            <span><?= htmlspecialchars($nomeSalaoP) ?></span>
                        </a>
                    <?php endif; ?>

                    <a class="botao_agenda" href="?pagina=profissional&amp;id=<?= (int)$p['idempresario'] ?>">Ver agenda</a>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

<?php endif; ?>
