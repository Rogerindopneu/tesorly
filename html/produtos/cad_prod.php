<?php
session_start();
require_once __DIR__ . '/../funcoes.php';

if (!isset($_SESSION['id'])) {
    header('Location: ../login.php');
    exit;
}

$idEmp = agendaIdEmpresarioDoUsuario($conexao, (int)$_SESSION['id']);
if ($idEmp === null) {
    header('Location: ../app/index.php');
    exit;
}

header('Location: ../app/index.php?pagina=meus_produtos');
exit;
