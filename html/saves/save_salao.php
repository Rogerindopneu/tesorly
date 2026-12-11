<?php
// Recebe ações da página "Meu salão" (criar, editar salão, gerenciar equipe/funcionários).
session_start();
require_once __DIR__ . '/../funcoes.php';

$app = '../app/index.php';
$voltar = $app . '?pagina=meu_salao';

function voltarSalao($destino, $tipo, $texto, $dados = []) {
    painelFlashDefinir($tipo, $texto, $dados);
    header('Location: ' . $destino);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_SESSION['id'])) {
    header('Location: ' . $app);
    exit;
}

$idUsuario = (int)$_SESSION['id'];
$idempresario = agendaIdEmpresarioDoUsuario($conexao, $idUsuario);
if ($idempresario === null) {
    header('Location: ' . $app); // cliente comum não tem acesso
    exit;
}

if (!csrfValido($_POST['csrf'] ?? null)) {
    voltarSalao($voltar, 'erro', 'Sua sessão expirou. Tente novamente.');
}

$acao = is_string($_POST['acao'] ?? null) ? $_POST['acao'] : '';
$profAtual = agendaBuscarProfissional($conexao, $idempresario);
$idsalaoAtual = (int)($profAtual['salao_idsalao'] ?? 0);

try {
    if ($acao === 'criar_salao') {
        $nome = trim((string)($_POST['salao_nome'] ?? ''));
        $nicho = trim((string)($_POST['salao_nicho'] ?? 'cabeleireiro'));
        $cidade = trim((string)($_POST['salao_cidade'] ?? ''));
        $descricao = trim((string)($_POST['salao_descricao'] ?? ''));
        $res = salaoCriarComDono($conexao, $idUsuario, $nome, $nicho, $cidade, $profAtual['empre_tipo'] ?? null, $descricao);
        voltarSalao($voltar, $res['sucesso'] ? 'ok' : 'erro', $res['mensagem'], $_POST);
    }

    if ($acao === 'entrar_salao') {
        $codigo = trim((string)($_POST['codigo_salao'] ?? ''));
        $esp = trim((string)($_POST['func_especialidade'] ?? ''));
        $res = salaoEntrarComoFuncionarioPorCodigo($conexao, $idUsuario, $codigo, $esp);
        voltarSalao($voltar, $res['sucesso'] ? 'ok' : 'erro', $res['mensagem'], $_POST);
    }

    if ($idsalaoAtual <= 0) {
        voltarSalao($voltar, 'erro', 'Você ainda não está vinculado a nenhum salão.');
    }

    if ($acao === 'editar_salao') {
        $nome = trim((string)($_POST['salao_nome'] ?? ''));
        $nicho = trim((string)($_POST['salao_nicho'] ?? 'cabeleireiro'));
        $cidade = trim((string)($_POST['salao_cidade'] ?? ''));
        $descricao = trim((string)($_POST['salao_descricao'] ?? ''));
        $res = salaoAtualizarDados($conexao, $idsalaoAtual, $idempresario, $nome, $nicho, $cidade, $descricao);
        voltarSalao($voltar, $res['sucesso'] ? 'ok' : 'erro', $res['mensagem'], $res['sucesso'] ? [] : $_POST);
    }

    if ($acao === 'regenerar_codigo') {
        $res = salaoRegenerarCodigo($conexao, $idsalaoAtual, $idempresario);
        voltarSalao($voltar, $res['sucesso'] ? 'ok' : 'erro', $res['mensagem']);
    }

    if ($acao === 'adicionar_funcionario_email') {
        $email = trim((string)($_POST['func_email'] ?? ''));
        $esp = trim((string)($_POST['func_especialidade'] ?? ''));
        $res = salaoAdicionarFuncionarioPorEmail($conexao, $idsalaoAtual, $idempresario, $email, $esp);
        voltarSalao($voltar, $res['sucesso'] ? 'ok' : 'erro', $res['mensagem'], $res['sucesso'] ? [] : $_POST);
    }

    if ($acao === 'cadastrar_funcionario') {
        $nome = trim((string)($_POST['novo_nome'] ?? ''));
        $email = trim((string)($_POST['novo_email'] ?? ''));
        $telefone = trim((string)($_POST['novo_telefone'] ?? ''));
        $senha = (string)($_POST['novo_senha'] ?? '');
        $esp = trim((string)($_POST['novo_especialidade'] ?? ''));
        $res = salaoCadastrarNovoFuncionario($conexao, $idsalaoAtual, $idempresario, $nome, $email, $telefone, $senha, $esp);
        voltarSalao($voltar, $res['sucesso'] ? 'ok' : 'erro', $res['mensagem'], $res['sucesso'] ? [] : $_POST);
    }

    if ($acao === 'remover_funcionario') {
        $idRemover = (int)($_POST['id_empresario'] ?? 0);
        $res = salaoRemoverFuncionario($conexao, $idsalaoAtual, $idempresario, $idRemover);
        voltarSalao($voltar, $res['sucesso'] ? 'ok' : 'erro', $res['mensagem']);
    }

    if ($acao === 'editar_especialidade') {
        $esp = trim((string)($_POST['minha_especialidade'] ?? ''));
        $res = salaoAtualizarEspecialidadeMembro($conexao, $idempresario, $esp);
        voltarSalao($voltar, $res['sucesso'] ? 'ok' : 'erro', $res['mensagem']);
    }

    voltarSalao($voltar, 'erro', 'Ação inválida.');
} catch (Throwable $erro) {
    voltarSalao($voltar, 'erro', painelErroParaTela($erro, 'save_salao'));
}
