<?php
// Área exclusiva do profissional: cadastrar, editar e excluir produtos e medidas opcionais.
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
$dados = $flash['dados'] ?? [];

$idEditar = (int)($_GET['editar'] ?? ($dados['id'] ?? 0));
$editando = $idEditar > 0 ? produtoBuscarDoEmpresario($conexao, $idEditar, $meuIdEmpresario) : null;

$valores = [
    'nome'       => $dados['nome']       ?? ($editando['prod_nome'] ?? ''),
    'marca'      => $dados['marca']      ?? ($editando['prod_marca'] ?? ''),
    'valor'      => $dados['valor']      ?? ($editando ? number_format((float)$editando['prod_valor'], 2, '.', '') : ''),
    'medida_qtd' => $dados['medida_qtd'] ?? ($editando && $editando['prod_medida_qtd'] !== null ? (string)(float)$editando['prod_medida_qtd'] : ''),
    'medida_un'  => $dados['medida_un']  ?? ($editando['prod_medida_un'] ?? ''),
];

$unidades = produtoUnidadesMedida();
$produtos = produtoListarDoEmpresario($conexao, $meuIdEmpresario);
?>
<script src="../js/painel.js" defer></script>

<div class="topo_pagina_privada">
    <div>
        <h2 class="titulo_pagina_agenda" style="margin-bottom: 4px;">Meus produtos</h2>
        <p class="sub_agenda">Gerencie seus produtos de trabalho e custos. Somente você visualiza esta área (os clientes não têm acesso).</p>
    </div>
    <span class="anamnese_selo_privado">
        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
        Visível apenas para você
    </span>
</div>

<?php if ($flash): ?>
    <p class="flash_painel flash_<?= htmlspecialchars($flash['tipo']) ?>" role="status"><?= htmlspecialchars($flash['texto']) ?></p>
<?php endif; ?>

<form id="form_produto" class="card_agenda form_painel" method="post" action="../saves/save_produto.php" enctype="multipart/form-data">
    <h3 class="subtitulo_painel"><?= $editando ? 'Editar produto' : 'Novo produto' ?></h3>

    <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrfToken()) ?>">
    <input type="hidden" name="acao" value="<?= $editando ? 'editar' : 'criar' ?>">
    <?php if ($editando): ?>
        <input type="hidden" name="id" value="<?= (int)$editando['idprodutos'] ?>">
    <?php endif; ?>

    <div class="linha_campos_painel">
        <div class="campo_painel">
            <label for="prod_nome">Nome do produto *</label>
            <input type="text" id="prod_nome" name="nome" maxlength="120" required
                   placeholder="Ex.: Pó Descolorante, Pomada Modeladora, Gel UV"
                   value="<?= htmlspecialchars($valores['nome']) ?>">
        </div>

        <div class="campo_painel">
            <label for="prod_marca">Marca *</label>
            <input type="text" id="prod_marca" name="marca" maxlength="120" required
                   placeholder="Ex.: Wella, L'Oréal, Vòlia"
                   value="<?= htmlspecialchars($valores['marca']) ?>">
        </div>
    </div>

    <div class="campo_painel">
        <label for="prod_valor">Valor pago no produto (R$) *</label>
        <input type="number" id="prod_valor" name="valor" min="0.01" step="0.01" required
               placeholder="0,00" value="<?= htmlspecialchars((string)$valores['valor']) ?>">
    </div>

    <div class="prod_medida_opcional_box">
        <div class="prod_medida_topo">
            <strong>Medida da embalagem <span class="opcional_painel">(opcional)</span></strong>
            <small>Se informar quanto vem no produto (ex.: 500 g ou 1000 ml), o balanceador calcula o custo proporcional por uso ao cadastrar um serviço. Se não quiser usar medida, deixe em branco.</small>
        </div>

        <div class="linha_campos_painel">
            <div class="campo_painel">
                <label for="prod_medida_qtd">Quantidade da medida</label>
                <input type="number" id="prod_medida_qtd" name="medida_qtd" min="0.01" step="0.01"
                       placeholder="Ex.: 500"
                       value="<?= htmlspecialchars((string)$valores['medida_qtd']) ?>">
            </div>

            <div class="campo_painel">
                <label for="prod_medida_un">Unidade de medida</label>
                <select id="prod_medida_un" name="medida_un">
                    <option value="">Não informar medida</option>
                    <?php foreach ($unidades as $sigla => $rotulo): ?>
                        <option value="<?= htmlspecialchars($sigla) ?>" <?= $valores['medida_un'] === $sigla ? 'selected' : '' ?>>
                            <?= htmlspecialchars($rotulo) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
    </div>

    <div class="campo_painel">
        <label for="prod_foto">Foto do produto <span class="opcional_painel">(opcional — JPG, PNG ou WEBP, até 2 MB)</span></label>
        <?php if ($editando && !empty($editando['prod_fotos'])): ?>
            <div class="foto_atual_painel">
                <img src="../uploads/produtos/<?= htmlspecialchars($editando['prod_fotos']) ?>" alt="Foto atual do produto">
                <small>Foto atual. Envie outra só se quiser trocar.</small>
            </div>
        <?php endif; ?>
        <input type="file" id="prod_foto" name="foto" accept="image/jpeg,image/png,image/webp">
    </div>

    <div class="botoes_painel">
        <button type="submit" class="botao_agenda"><?= $editando ? 'Salvar alterações' : 'Cadastrar produto' ?></button>
        <?php if ($editando): ?>
            <a class="botao_agenda botao_sec_agenda" href="?pagina=meus_produtos">Cancelar edição</a>
        <?php endif; ?>
    </div>
</form>

<h3 class="subtitulo_agenda">Produtos cadastrados (<?= count($produtos) ?>)</h3>

<?php if (!$produtos): ?>
    <p class="aviso_agenda">Você ainda não cadastrou nenhum produto. Cadastre acima quando quiser usar o cálculo automático nos seus serviços.</p>
<?php else: ?>
    <ul class="lista_agenda">
        <?php foreach ($produtos as $p): ?>
            <?php
                $temMedida = ($p['prod_medida_qtd'] !== null && (float)$p['prod_medida_qtd'] > 0 && !empty($p['prod_medida_un']));
                $custoUnit = produtoCustoUnitario($p);
            ?>
            <li class="card_agenda item_servico_painel">
                <?php if (!empty($p['prod_fotos'])): ?>
                    <img class="foto_servico_painel" src="../uploads/produtos/<?= htmlspecialchars($p['prod_fotos']) ?>" alt="<?= htmlspecialchars($p['prod_nome']) ?>">
                <?php else: ?>
                    <div class="foto_servico_painel foto_vazia_painel" aria-hidden="true">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" style="opacity: 0.55;"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path><polyline points="3.27 6.96 12 12.01 20.73 6.96"></polyline><line x1="12" y1="22.08" x2="12" y2="12"></line></svg>
                    </div>
                <?php endif; ?>

                <div class="texto_servico_painel">
                    <strong><?= htmlspecialchars($p['prod_nome']) ?></strong>
                    <p>Marca: <strong><?= htmlspecialchars($p['prod_marca']) ?></strong> · Valor: <strong>R$ <?= number_format((float)$p['prod_valor'], 2, ',', '.') ?></strong></p>
                    <p class="sub_agenda">
                        <?php if ($temMedida): ?>
                            Medida: <?= produtoFormatarQuantidade($p['prod_medida_qtd']) ?> <?= htmlspecialchars($p['prod_medida_un']) ?>
                            · Custo unitário: R$ <?= number_format($custoUnit, 4, ',', '.') ?> / <?= htmlspecialchars($p['prod_medida_un']) ?>
                        <?php else: ?>
                            Sem medida definida · Custo considerado por unidade/uso: R$ <?= number_format((float)$p['prod_valor'], 2, ',', '.') ?>
                        <?php endif; ?>
                    </p>
                </div>

                <div class="acoes_agenda">
                    <a class="botao_agenda botao_sec_agenda" href="?pagina=meus_produtos&amp;editar=<?= (int)$p['idprodutos'] ?>#form_produto">Editar</a>
                    <form method="post" action="../saves/save_produto.php" data-confirmar="Excluir o produto “<?= htmlspecialchars($p['prod_nome'], ENT_QUOTES) ?>”?">
                        <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrfToken()) ?>">
                        <input type="hidden" name="acao" value="excluir">
                        <input type="hidden" name="id" value="<?= (int)$p['idprodutos'] ?>">
                        <button type="submit" class="botao_agenda botao_perigo_painel">Excluir</button>
                    </form>
                </div>
            </li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>
