<?php
// Recebe o formulário de produtos (criar, editar, excluir). Exclusivo do profissional.
session_start();
require_once __DIR__ . '/../funcoes.php';

$app = '../app/index.php';
$voltar = $app . '?pagina=meus_produtos';

function voltarProdutos($destino, $tipo, $texto, $dados = []) {
    painelFlashDefinir($tipo, $texto, $dados);
    header('Location: ' . $destino);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_SESSION['id'])) {
    header('Location: ' . $app);
    exit;
}

if (empty($_POST) && empty($_FILES) && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
    voltarProdutos($voltar, 'erro', 'O envio passou do limite do servidor (provavelmente a foto é grande demais). Use uma foto menor.');
}

$idempresario = agendaIdEmpresarioDoUsuario($conexao, (int)$_SESSION['id']);
if ($idempresario === null) {
    header('Location: ' . $app); // cliente comum não tem acesso
    exit;
}

if (!csrfValido($_POST['csrf'] ?? null)) {
    voltarProdutos($voltar, 'erro', 'Sua sessão expirou. Tente de novo.', $_POST);
}

$acao = is_string($_POST['acao'] ?? null) ? $_POST['acao'] : '';
$idproduto = (int)($_POST['id'] ?? 0);

try {
    // ---------- excluir ----------
    if ($acao === 'excluir') {
        $atual = produtoBuscarDoEmpresario($conexao, $idproduto, $idempresario);
        if (!$atual) {
            voltarProdutos($voltar, 'erro', 'Produto não encontrado.');
        }
        if (produtoExcluirDoEmpresario($conexao, $idproduto, $idempresario)) {
            produtoRemoverFoto($atual['prod_fotos']);
            voltarProdutos($voltar, 'ok', 'Produto excluído.');
        }
        voltarProdutos($voltar, 'erro', 'Não foi possível excluir o produto agora.');
    }

    // ---------- criar / editar ----------
    if ($acao !== 'criar' && $acao !== 'editar') {
        voltarProdutos($voltar, 'erro', 'Ação inválida.');
    }

    $campos = produtoValidarCampos($_POST);
    if ($campos['erro'] !== null) {
        voltarProdutos($voltar, 'erro', $campos['erro'], $_POST);
    }

    $atual = null;
    if ($acao === 'editar') {
        $atual = produtoBuscarDoEmpresario($conexao, $idproduto, $idempresario);
        if (!$atual) {
            voltarProdutos($voltar, 'erro', 'Produto não encontrado.');
        }
    }

    $erroFoto = produtoValidarFoto($_FILES['foto'] ?? null);
    if ($erroFoto !== null) {
        voltarProdutos($voltar, 'erro', $erroFoto, $_POST);
    }

    $foto = produtoUploadFoto($_FILES['foto'] ?? null);
    if ($foto === false) {
        voltarProdutos($voltar, 'erro', 'Não foi possível salvar a foto do produto no servidor.', $_POST);
    }

    if ($acao === 'criar') {
        $ok = produtoCriar(
            $conexao,
            $idempresario,
            $campos['nome'],
            $campos['marca'],
            $campos['valor'],
            $campos['medida_qtd'],
            $campos['medida_un'],
            $foto
        );
        if (!$ok) {
            produtoRemoverFoto($foto);
            voltarProdutos($voltar, 'erro', 'Não foi possível cadastrar o produto agora.', $_POST);
        }
        voltarProdutos($voltar, 'ok', 'Produto cadastrado! Você já pode usá-lo no balanceador ao criar ou editar um serviço.');
    }

    $ok = produtoAtualizar(
        $conexao,
        $idproduto,
        $idempresario,
        $campos['nome'],
        $campos['marca'],
        $campos['valor'],
        $campos['medida_qtd'],
        $campos['medida_un'],
        $foto
    );
    if (!$ok) {
        produtoRemoverFoto($foto);
        voltarProdutos($voltar, 'erro', 'Não foi possível salvar as alterações agora.', $_POST);
    }
    if ($foto !== null) {
        produtoRemoverFoto($atual['prod_fotos']);
    }
    voltarProdutos($voltar, 'ok', 'Produto atualizado com sucesso!');

} catch (Throwable $erro) {
    if (isset($foto) && is_string($foto)) {
        produtoRemoverFoto($foto);
    }
    voltarProdutos($voltar, 'erro', painelErroParaTela($erro, 'save_produto'), $_POST);
}
