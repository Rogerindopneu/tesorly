<?php
// Recebe e grava a Ficha de Anamnese de um cliente. Recurso EXCLUSIVO do profissional.
session_start();
require_once __DIR__ . '/../funcoes.php';

$app = '../app/index.php';
$ehJson = stripos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false
       || stripos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== false;

function responderNegadoAnamnese($codigoHttp, $mensagem, $destinoRedirect, $ehJson) {
    http_response_code($codigoHttp);
    if ($ehJson) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['sucesso' => false, 'mensagem' => $mensagem]);
        exit;
    }
    header('Location: ' . $destinoRedirect);
    exit;
}

if (!isset($_SESSION['id'])) {
    responderNegadoAnamnese(401, 'Autenticação obrigatória.', '../login.php', $ehJson);
}

$idempresario = agendaIdEmpresarioDoUsuario($conexao, (int)$_SESSION['id']);
if ($idempresario === null) {
    // Cliente comum nunca pode acessar, criar ou editar fichas de anamnese
    responderNegadoAnamnese(403, 'Acesso restrito exclusivamente a profissionais.', $app, $ehJson);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responderNegadoAnamnese(405, 'Método não permitido.', $app . '?pagina=clientes', $ehJson);
}

// Caso o envio ultrapasse post_max_size do PHP
if (empty($_POST) && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
    painelFlashDefinir('erro', 'O texto enviado ultrapassou o limite permitido pelo servidor.');
    header('Location: ' . $app . '?pagina=clientes');
    exit;
}

$idcliente = (int)($_POST['idcliente'] ?? 0);
$conteudo = is_string($_POST['conteudo'] ?? null) ? $_POST['conteudo'] : '';
$destinoCliente = $idcliente > 0
    ? ($app . '?pagina=cliente&id=' . $idcliente . '#ficha_anamnese')
    : ($app . '?pagina=clientes');

if (!csrfValido($_POST['csrf'] ?? null)) {
    if ($ehJson) {
        responderNegadoAnamnese(403, 'Sua sessão expirou. Recarregue a página e tente novamente.', $destinoCliente, true);
    }
    painelFlashDefinir('erro', 'Sua sessão expirou. Tente salvar novamente.', ['conteudo' => $conteudo]);
    header('Location: ' . $destinoCliente);
    exit;
}

try {
    $resultado = anamneseSalvarFicha($conexao, $idempresario, $idcliente, $conteudo);

    if ($ehJson) {
        http_response_code($resultado['sucesso'] ? 200 : (($resultado['codigo'] ?? '') === 'sem_vinculo' ? 403 : 400));
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'sucesso'  => $resultado['sucesso'],
            'mensagem' => $resultado['mensagem'],
        ]);
        exit;
    }

    if (!$resultado['sucesso']) {
        if (($resultado['codigo'] ?? '') === 'sem_vinculo' || ($resultado['codigo'] ?? '') === 'invalido') {
            painelFlashDefinir('erro', $resultado['mensagem']);
            header('Location: ' . $app . '?pagina=clientes');
            exit;
        }
        painelFlashDefinir('erro', $resultado['mensagem'], ['conteudo' => $conteudo]);
        header('Location: ' . $destinoCliente);
        exit;
    }

    painelFlashDefinir('ok', $resultado['mensagem']);
    header('Location: ' . $destinoCliente);
    exit;
} catch (Throwable $erro) {
    $msgErro = painelErroParaTela($erro, 'save_anamnese');
    if ($ehJson) {
        responderNegadoAnamnese(500, $msgErro, $destinoCliente, true);
    }
    painelFlashDefinir('erro', $msgErro, ['conteudo' => $conteudo]);
    header('Location: ' . $destinoCliente);
    exit;
}
