<?php
// Área do empresário: cadastrar, editar e excluir os próprios serviços.
require_once RAIZ . '/funcoes.php';

if (empty($ehEmpresario)) {
    echo '<p class="aviso_agenda">Esta área é só para empresários.</p>';
    return;
}

$flash = painelFlashLer();
$dados = $flash['dados'] ?? [];

// Está editando um serviço? (link "Editar" da lista, ou voltou de um erro ao editar)
$idEditar = (int)($_GET['editar'] ?? ($dados['id'] ?? 0));
$editando = $idEditar > 0 ? servicoBuscarDoEmpresario($conexao, $idEditar, $meuIdEmpresario) : null;

// Valores do formulário: o que a pessoa acabou de digitar (se deu erro) > serviço sendo editado > vazio
$valores = [
    'nome'      => $dados['nome']      ?? ($editando['serv_nome'] ?? ''),
    'descricao' => $dados['descricao'] ?? ($editando['serv_descricao'] ?? ''),
    'valor'     => $dados['valor']     ?? ($editando ? number_format((float)$editando['serv_valor'], 2, '.', '') : ''),
    'duracao'   => (int)($dados['duracao'] ?? ($editando ? agendaMinutos($editando['serv_tempo']) : 60)),
];

$opcoesDuracao = painelOpcoesDuracao();
if (!isset($opcoesDuracao[$valores['duracao']]) && $valores['duracao'] > 0) {
    // serviço antigo com duração fora do passo de 30 min (ex.: 45 min): a agenda reserva o próximo bloco de 30
    $reservado = agendaBlocos(agendaHoraTexto($valores['duracao'])) * AGENDA_INTERVALO_MIN;
    $opcoesDuracao[$valores['duracao']] = agendaDuracaoTexto(agendaHoraTexto($valores['duracao']))
        . ' (a agenda reserva ' . agendaDuracaoTexto(agendaHoraTexto($reservado)) . ')';
    ksort($opcoesDuracao);
}

$servicos = agendaServicosDoProfissional($conexao, $meuIdEmpresario);
$meusProdutos = produtoListarDoEmpresario($conexao, $meuIdEmpresario);
$mapaProdutosServicos = servicoMapaProdutosDoEmpresario($conexao, $meuIdEmpresario);

$selecionados = [];
if (isset($dados['produtos']) && is_array($dados['produtos'])) {
    foreach ($dados['produtos'] as $idP => $itemP) {
        if (!empty($itemP['usar'])) {
            $selecionados[(int)$idP] = (float)str_replace(',', '.', (string)($itemP['qtd'] ?? 1));
        }
    }
} elseif ($editando) {
    foreach ($mapaProdutosServicos[(int)$editando['idservicos']] ?? [] as $sp) {
        $selecionados[(int)$sp['produtos_idprodutos']] = (float)$sp['sp_quantidade'];
    }
}
?>
<script src="../js/painel.js" defer></script>

<h2 class="titulo_pagina_agenda">Meus serviços</h2>

<?php if ($flash): ?>
    <p class="flash_painel flash_<?= htmlspecialchars($flash['tipo']) ?>" role="status"><?= htmlspecialchars($flash['texto']) ?></p>
<?php endif; ?>

<?php require RAIZ . '/includes/passos_empresario.php'; ?>

<form id="form_servico" class="card_agenda form_painel" method="post" action="../saves/save_servico.php" enctype="multipart/form-data">
    <h3 class="subtitulo_painel"><?= $editando ? 'Editar serviço' : 'Novo serviço' ?></h3>

    <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrfToken()) ?>">
    <input type="hidden" name="acao" value="<?= $editando ? 'editar' : 'criar' ?>">
    <?php if ($editando): ?>
        <input type="hidden" name="id" value="<?= (int)$editando['idservicos'] ?>">
    <?php endif; ?>

    <div class="campo_painel">
        <label for="serv_nome">Nome do serviço</label>
        <input type="text" id="serv_nome" name="nome" maxlength="100" required placeholder="Ex.: Corte, Barba, Make Social, Alongamento em Gel" value="<?= htmlspecialchars($valores['nome']) ?>">
    </div>

    <div class="campo_painel">
        <label for="serv_descricao">Descrição</label>
        <textarea id="serv_descricao" name="descricao" rows="3" maxlength="255" required placeholder="O que está incluso no serviço"><?= htmlspecialchars($valores['descricao']) ?></textarea>
    </div>

    <div class="linha_campos_painel">
        <div class="campo_painel">
            <label for="serv_duracao">Duração</label>
            <select id="serv_duracao" name="duracao" required>
                <?php foreach ($opcoesDuracao as $minutos => $texto): ?>
                    <option value="<?= (int)$minutos ?>" <?= $minutos === $valores['duracao'] ? 'selected' : '' ?>><?= htmlspecialchars($texto) ?></option>
                <?php endforeach; ?>
            </select>
            <small>A agenda trabalha em blocos de 30 minutos.</small>
        </div>

        <div class="campo_painel">
            <label for="serv_valor">Valor (R$)</label>
            <input type="number" id="serv_valor" name="valor" min="0.01" step="0.01" required placeholder="0,00" value="<?= htmlspecialchars((string)$valores['valor']) ?>">
        </div>
    </div>

    <!-- Balanceador Automático de Valor por Produtos (100% Opcional) -->
    <details class="balanceador_box" id="balanceador_box" <?= !empty($selecionados) ? 'open' : '' ?>>
        <summary class="balanceador_summary">
            <div class="balanceador_summary_texto">
                <span class="balanceador_titulo_linha">
                    <strong>Balanceador de valor com produtos</strong>
                    <span class="badge_opcional_bal">Opcional</span>
                </span>
                <small>Selecione os produtos e a quantidade usada para calcular o custo automaticamente. Se já souber o preço do serviço, basta preencher o Valor acima.</small>
            </div>
            <span class="balanceador_seta" aria-hidden="true">▾</span>
        </summary>

        <div class="balanceador_conteudo">
            <?php if (!$meusProdutos): ?>
                <div class="balanceador_vazio">
                    <p class="sub_agenda">Você ainda não cadastrou produtos para usar no cálculo automático.</p>
                    <a class="botao_agenda botao_sec_agenda" href="?pagina=meus_produtos">Cadastrar produtos (opcional)</a>
                </div>
            <?php else: ?>
                <div class="balanceador_lista" id="balanceador_lista">
                    <?php foreach ($meusProdutos as $p): ?>
                        <?php
                            $idP = (int)$p['idprodutos'];
                            $estaUsando = isset($selecionados[$idP]);
                            $qtdAtual = $estaUsando ? $selecionados[$idP] : 1;
                            $temMedida = ($p['prod_medida_qtd'] !== null && (float)$p['prod_medida_qtd'] > 0 && !empty($p['prod_medida_un']));
                            $unidadeLabel = $temMedida ? $p['prod_medida_un'] : 'un';
                            $custoUnit = produtoCustoUnitario($p);
                        ?>
                        <div class="balanceador_item <?= $estaUsando ? 'ativo' : '' ?>"
                             data-custo-unit="<?= htmlspecialchars(number_format($custoUnit, 6, '.', '')) ?>">
                            <label class="balanceador_check_label">
                                <input type="checkbox"
                                       class="bal_check"
                                       name="produtos[<?= $idP ?>][usar]"
                                       value="1"
                                       <?= $estaUsando ? 'checked' : '' ?>>
                                <span class="balanceador_prod_info">
                                    <strong><?= htmlspecialchars($p['prod_nome']) ?></strong>
                                    <small>
                                        <?= htmlspecialchars($p['prod_marca']) ?>
                                        ·
                                        <?php if ($temMedida): ?>
                                            R$ <?= number_format((float)$p['prod_valor'], 2, ',', '.') ?> / <?= produtoFormatarQuantidade($p['prod_medida_qtd']) ?> <?= htmlspecialchars($p['prod_medida_un']) ?>
                                            (R$ <?= number_format($custoUnit, 2, ',', '.') ?>/<?= htmlspecialchars($p['prod_medida_un']) ?>)
                                        <?php else: ?>
                                            R$ <?= number_format((float)$p['prod_valor'], 2, ',', '.') ?> por un/uso
                                        <?php endif; ?>
                                    </small>
                                </span>
                            </label>

                            <div class="balanceador_qtd_wrap">
                                <input type="number"
                                       class="bal_qtd"
                                       name="produtos[<?= $idP ?>][qtd]"
                                       min="0.01"
                                       step="0.01"
                                       value="<?= htmlspecialchars((string)$qtdAtual) ?>"
                                       <?= $estaUsando ? '' : 'disabled' ?>
                                       aria-label="Quantidade usada de <?= htmlspecialchars($p['prod_nome']) ?>">
                                <span class="bal_un_tag"><?= htmlspecialchars($unidadeLabel) ?></span>
                            </div>

                            <span class="bal_subtotal">R$ 0,00</span>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="balanceador_rodape">
                    <div class="balanceador_metricas">
                        <div class="bal_metrica_item">
                            <span>Custo dos produtos:</span>
                            <strong id="bal_custo_produtos">R$ 0,00</strong>
                        </div>
                        <div class="bal_metrica_mao">
                            <label for="bal_mao_obra">Mão de obra / adicional (opcional, R$):</label>
                            <input type="number" id="bal_mao_obra" min="0" step="0.01" placeholder="0,00">
                        </div>
                        <div class="bal_metrica_item destaque">
                            <span>Valor sugerido:</span>
                            <strong id="bal_valor_sugerido">R$ 0,00</strong>
                        </div>
                    </div>

                    <div class="balanceador_acoes_rodape">
                        <label class="bal_auto_toggle">
                            <input type="checkbox" id="bal_auto_preencher" checked>
                            <span>Atualizar o valor do serviço automaticamente</span>
                        </label>
                        <button type="button" class="botao_agenda botao_sec_agenda" id="bal_aplicar_btn">Aplicar no valor</button>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </details>

    <div class="campo_painel">
        <label for="serv_foto">Foto do serviço <span class="opcional_painel">(opcional — JPG, PNG ou WEBP, até 2 MB)</span></label>
        <?php if ($editando && !empty($editando['serv_fotos'])): ?>
            <div class="foto_atual_painel">
                <img src="../uploads/servicos/<?= htmlspecialchars($editando['serv_fotos']) ?>" alt="Foto atual do serviço">
                <small>Foto atual. Envie outra só se quiser trocar.</small>
            </div>
        <?php endif; ?>
        <input type="file" id="serv_foto" name="foto" accept="image/jpeg,image/png,image/webp">
    </div>

    <div class="botoes_painel">
        <button type="submit" class="botao_agenda"><?= $editando ? 'Salvar alterações' : 'Cadastrar serviço' ?></button>
        <?php if ($editando): ?>
            <a class="botao_agenda botao_sec_agenda" href="?pagina=meus_servicos">Cancelar edição</a>
        <?php endif; ?>
    </div>
</form>

<h3 class="subtitulo_agenda">Serviços cadastrados (<?= count($servicos) ?>)</h3>

<?php if (!$servicos): ?>
    <p class="aviso_agenda">Você ainda não tem serviços. Cadastre o primeiro no formulário acima.</p>
<?php else: ?>
    <ul class="lista_agenda">
        <?php foreach ($servicos as $s): ?>
            <li class="card_agenda item_servico_painel">
                <?php if (!empty($s['serv_fotos'])): ?>
                    <img class="foto_servico_painel" src="../uploads/servicos/<?= htmlspecialchars($s['serv_fotos']) ?>" alt="">
                <?php else: ?>
                    <div class="foto_servico_painel foto_vazia_painel" aria-hidden="true">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" style="opacity: 0.45;"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect><circle cx="8.5" cy="8.5" r="1.5"></circle><polyline points="21 15 16 10 5 21"></polyline></svg>
                    </div>
                <?php endif; ?>

                <div class="texto_servico_painel">
                    <strong><?= htmlspecialchars($s['serv_nome']) ?></strong>
                    <p><?= htmlspecialchars($s['serv_descricao']) ?></p>
                    <p class="sub_agenda"><?= htmlspecialchars(agendaDuracaoTexto($s['serv_tempo'])) ?> · R$ <?= number_format((float)$s['serv_valor'], 2, ',', '.') ?></p>
                    <?php
                        $prodsServ = $mapaProdutosServicos[(int)$s['idservicos']] ?? [];
                        if ($prodsServ):
                            $custoTotalServ = 0.0;
                            $nomesProds = [];
                            foreach ($prodsServ as $ps) {
                                $custoTotalServ += (float)$ps['custo_estimado'];
                                $unPs = !empty($ps['prod_medida_un']) ? $ps['prod_medida_un'] : 'un';
                                $nomesProds[] = htmlspecialchars($ps['prod_nome']) . ' (' . produtoFormatarQuantidade($ps['sp_quantidade']) . ' ' . htmlspecialchars($unPs) . ')';
                            }
                    ?>
                        <p class="sub_agenda serv_prods_resumo">
                            Produtos: <?= implode(', ', $nomesProds) ?> · Custo estimado: <strong>R$ <?= number_format($custoTotalServ, 2, ',', '.') ?></strong>
                        </p>
                    <?php endif; ?>
                </div>

                <div class="acoes_agenda">
                    <a class="botao_agenda botao_sec_agenda" href="?pagina=meus_servicos&amp;editar=<?= (int)$s['idservicos'] ?>#form_servico">Editar</a>
                    <form method="post" action="../saves/save_servico.php" data-confirmar="Excluir o serviço “<?= htmlspecialchars($s['serv_nome'], ENT_QUOTES) ?>”?">
                        <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrfToken()) ?>">
                        <input type="hidden" name="acao" value="excluir">
                        <input type="hidden" name="id" value="<?= (int)$s['idservicos'] ?>">
                        <button type="submit" class="botao_agenda botao_perigo_painel">Excluir</button>
                    </form>
                </div>
            </li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>

<script>
(function () {
    'use strict';

    var lista = document.getElementById('balanceador_lista');
    var inputValorServ = document.getElementById('serv_valor');
    var inputMaoObra = document.getElementById('bal_mao_obra');
    var elCustoProds = document.getElementById('bal_custo_produtos');
    var elValorSugerido = document.getElementById('bal_valor_sugerido');
    var checkAuto = document.getElementById('bal_auto_preencher');
    var btnAplicar = document.getElementById('bal_aplicar_btn');

    if (!lista || !inputValorServ) {
        return;
    }

    function formatarBRL(valor) {
        return 'R$ ' + valor.toFixed(2).replace('.', ',');
    }

    function calcular(aplicarSeAuto) {
        var itens = lista.querySelectorAll('.balanceador_item');
        var totalProdutos = 0;
        var algumMarcado = false;

        itens.forEach(function (item) {
            var chk = item.querySelector('.bal_check');
            var inpQtd = item.querySelector('.bal_qtd');
            var elSub = item.querySelector('.bal_subtotal');
            var custoUnit = parseFloat(item.getAttribute('data-custo-unit') || '0');

            var ativo = chk && chk.checked;
            item.classList.toggle('ativo', ativo);
            if (inpQtd) {
                inpQtd.disabled = !ativo;
            }

            var subtotal = 0;
            if (ativo && inpQtd) {
                algumMarcado = true;
                var qtd = parseFloat((inpQtd.value || '0').replace(',', '.'));
                if (!isNaN(qtd) && qtd > 0) {
                    subtotal = custoUnit * qtd;
                }
            }
            totalProdutos += subtotal;
            if (elSub) {
                elSub.textContent = formatarBRL(subtotal);
            }
        });

        var maoObra = 0;
        if (inputMaoObra) {
            var mo = parseFloat((inputMaoObra.value || '0').replace(',', '.'));
            if (!isNaN(mo) && mo > 0) {
                maoObra = mo;
            }
        }

        var sugerido = totalProdutos + maoObra;
        if (elCustoProds) { elCustoProds.textContent = formatarBRL(totalProdutos); }
        if (elValorSugerido) { elValorSugerido.textContent = formatarBRL(sugerido); }

        if (aplicarSeAuto && checkAuto && checkAuto.checked && algumMarcado && sugerido > 0) {
            inputValorServ.value = sugerido.toFixed(2);
        }
    }

    lista.addEventListener('change', function (e) {
        if (e.target && e.target.classList.contains('bal_check')) {
            calcular(true);
        }
    });

    lista.addEventListener('input', function (e) {
        if (e.target && e.target.classList.contains('bal_qtd')) {
            calcular(true);
        }
    });

    if (inputMaoObra) {
        inputMaoObra.addEventListener('input', function () {
            calcular(true);
        });
    }

    if (btnAplicar) {
        btnAplicar.addEventListener('click', function () {
            calcular(false);
            var texto = elValorSugerido ? elValorSugerido.textContent.replace('R$', '').trim().replace('.', '').replace(',', '.') : '0';
            var num = parseFloat(texto);
            if (!isNaN(num) && num > 0) {
                inputValorServ.value = num.toFixed(2);
                inputValorServ.focus();
            }
        });
    }

    // Cálculo inicial ao carregar (não sobrescreve o valor já salvo em edição)
    calcular(false);
})();
</script>
