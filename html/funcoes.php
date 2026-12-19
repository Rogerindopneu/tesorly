<?php

    require_once("conexao.php");
//--------------------USERS-----------------------//
// ⡤⠒⢤⡀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⢀⡤⠒⢤
//⢣⡀⠀⠉⠲⢤⣀⡀⠀⠀⠀⠀⠀⠀⢀⣀⡤⠖⠉⠀⢀⡜
//⢸⡉⠒⠄⠀⠀⠀⢉⡙⢢⠀⠀⡔⢋⡉⠀⠀⠀⠠⠒⢉⡇
  //⠉⢖⠒⠀⠀⠀⣇⠀⣸⠀⠀⣇⠀⣸⠀⠀⠀⠒⡲⠉⠀
    //⠉⠙⠫⠤⠚⠉⠀⠀⠀⠀⠉⠓⠤⠝⠋⠉ 

//--------------------USERS-----------------------//
function verificarLogin(){
    // return isset($_SESSION['usuario']);
    if (!isset($_SESSION['usuario'])) {
        header("Location: ../login.php");
    exit;
    }
}

function deletaruser($conexao, $idusuarios) {
        $sql = "DELETE FROM usuarios WHERE idusuarios = ?";
        $comando = mysqli_prepare($conexao, $sql);
        mysqli_stmt_bind_param($comando, 'i', $idusuarios);
        $funcionou = mysqli_stmt_execute($comando);
        mysqli_stmt_close($comando);
        return $funcionou; //true ou false
    };

function listaruser($conexao) {
    $sql = "SELECT * FROM usuarios";
    $comando = mysqli_prepare($conexao, $sql);
    mysqli_stmt_execute($comando);
    $resultado = mysqli_stmt_get_result($comando);
    $listar_usuarios = [];

    while ($usuarios = mysqli_fetch_assoc($resultado)) {
        $listar_usuarios[] = $usuarios;
    }

    mysqli_stmt_close($comando);
    return $listar_usuarios;
}

//string s numero i
// Confere a foto de perfil ANTES de salvar. Retorna null se estiver tudo certo, ou o texto do problema.
// Aceita jpg, png e webp de até 5 MB e confere o conteúdo real do arquivo (não só a extensão).
function usuarioValidarFoto($fotos) {
    if (!is_array($fotos) || ($fotos['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return 'Envie uma foto.';
    }

    if ($fotos['error'] === UPLOAD_ERR_INI_SIZE || $fotos['error'] === UPLOAD_ERR_FORM_SIZE) {
        return 'A foto é grande demais. O limite do servidor é ' . ini_get('upload_max_filesize') . '.';
    }
    if ($fotos['error'] !== UPLOAD_ERR_OK) {
        return 'Não foi possível enviar a foto (código ' . (int)$fotos['error'] . '). Tente novamente.';
    }

    if ($fotos['size'] > 5 * 1024 * 1024) {
        return 'A foto é grande demais. O limite é 5 MB.';
    }

    $info = @getimagesize($fotos['tmp_name']);
    $tiposPermitidos = [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP];
    if (!$info || !in_array($info[2], $tiposPermitidos, true)) {
        return 'Foto inválida. Use um arquivo jpg, png ou webp.';
    }

    return null;
}

// Cadastra o usuário e guarda a foto. Retorna o ID do novo usuário (int) ou false se a foto for
// inválida / não puder ser salva. Se o banco recusar (ex.: e-mail repetido), a exceção sobe para
// quem chamou, mas a foto já gravada é apagada antes.
function salvaruser($conexao, $nome, $email, $senha, $telefone, $fotos) {

    // 1. Foto válida? (tipo real da imagem e tamanho)
    if (usuarioValidarFoto($fotos) !== null) {
        return false;
    }

    // 2. Pasta de destino (caminho absoluto: não depende de quem chamou)
    $pasta_destino = __DIR__ . '/uploads/usuarios/';
    if (!is_dir($pasta_destino) && !mkdir($pasta_destino, 0755, true)) {
        return false;
    }

    // 3. Nome único, com a extensão decidida pelo conteúdo da imagem (nunca pelo nome enviado)
    $info = getimagesize($fotos['tmp_name']);
    $extensoes = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
    $nome_arquivo = 'user_' . bin2hex(random_bytes(8)) . '.' . $extensoes[$info[2]];
    $caminho_completo = $pasta_destino . $nome_arquivo;

    // 4. Mover o arquivo temporário para a pasta definitiva
    if (!move_uploaded_file($fotos['tmp_name'], $caminho_completo)) {
        return false; // normalmente: o Apache não tem permissão de escrita em uploads/usuarios
    }

    // 5. Salvar no banco o NOME do arquivo
    try {
        @mysqli_query($conexao, "ALTER TABLE usuarios MODIFY COLUMN user_telefone VARCHAR(20) NULL");
        $sql = "INSERT INTO usuarios (user_nome, user_email, user_senha, user_telefone, user_fotos) VALUES (?, ?, ?, ?, ?)";
        $comando = mysqli_prepare($conexao, $sql);
        mysqli_stmt_bind_param($comando, 'sssss', $nome, $email, $senha, $telefone, $nome_arquivo);
        $funcionou = mysqli_stmt_execute($comando);
        $novo_id = mysqli_stmt_insert_id($comando);
        mysqli_stmt_close($comando);
    } catch (Throwable $erro) {
        @unlink($caminho_completo); // não deixa foto órfã
        throw $erro;
    }

    if (!$funcionou) {
        @unlink($caminho_completo);
        return false;
    }

    return (int)$novo_id; // o cadastro do empresário (cad_emp.php) precisa desse ID
}

//verifica a senha do usuário, retorna true se a senha estiver correta, false caso contrário na hora de mudar
function editaruser($conexao, $nome, $email, $telefone, $foto, $senhaHash, $idusuarios){
    $sql = "UPDATE usuarios SET user_nome=?, user_email=?, user_telefone=?";
    $tipos = 'sss';
    $valores = [$nome, $email, $telefone];

    if ($foto !== null) {
        $sql .= ", user_fotos=?";
        $tipos .= 's';
        $valores[] = $foto;
    }
    if ($senhaHash !== null) {
        $sql .= ", user_senha=?";
        $tipos .= 's';
        $valores[] = $senhaHash;
    }

    $sql .= " WHERE idusuarios=?";
    $tipos .= 'i';
    $valores[] = $idusuarios;

    $comando = mysqli_prepare($conexao, $sql);
    mysqli_stmt_bind_param($comando, $tipos, ...$valores);
    $funcionou = mysqli_stmt_execute($comando);
    mysqli_stmt_close($comando);
    return $funcionou;
};

function pesquisaruserid($conexao, $idusuarios){
    $sql = "SELECT * FROM usuarios WHERE idusuarios =?";
    $comando = mysqli_prepare($conexao, $sql);
    mysqli_stmt_bind_param($comando, 'i', $idusuarios);
    mysqli_stmt_execute($comando);
    $resultado = mysqli_stmt_get_result($comando);
    $usuarios = mysqli_fetch_assoc($resultado);
    mysqli_stmt_close($comando);
    return $usuarios;
};

//--------------------PRODUTOS-----------------------//
// ⡤⠒⢤⡀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⢀⡤⠒⢤
//⢣⡀⠀⠉⠲⢤⣀⡀⠀⠀⠀⠀⠀⠀⢀⣀⡤⠖⠉⠀⢀⡜
//⢸⡉⠒⠄⠀⠀⠀⢉⡙⢢⠀⠀⡔⢋⡉⠀⠀⠀⠠⠒⢉⡇
  //⠉⢖⠒⠀⠀⠀⣇⠀⣸⠀⠀⣇⠀⣸⠀⠀⠀⠒⡲⠉⠀
    //⠉⠙⠫⠤⠚⠉⠀⠀⠀⠀⠉⠓⠤⠝⠋⠉ 

//--------------------PRODUTOS-----------------------//


function deletarprodutos($conexao, $idprodutos) {
    $sql = "DELETE FROM produtos WHERE idprodutos = ?";
    $comando = mysqli_prepare($conexao, $sql);
    mysqli_stmt_bind_param($comando, 'i', $idprodutos);
    $funcionou = mysqli_stmt_execute($comando);
    mysqli_stmt_close($comando);
    return $funcionou; //true ou false
};

function listarprodutos($conexao) {
    $sql = "SELECT * FROM produtos";
    $comando = mysqli_prepare($conexao, $sql);
    mysqli_stmt_execute($comando);
    $resultado = mysqli_stmt_get_result($comando);
    $lista_produtos = [];
    while ($produtos = mysqli_fetch_assoc($resultado)) {
        $lista_produtos[] = $produtos;
    }
    mysqli_stmt_close($comando);
    return $lista_produtos;
};

function salvarprodutos($conexao, $nome, $marca, $fotos, $empresario_idempresario) {
    $sql = "INSERT INTO produtos (prod_nome, prod_marca, prod_fotos, empresario_idempresario) VALUES (?, ?, ?, ?)";
    $comando = mysqli_prepare($conexao, $sql);
    mysqli_stmt_bind_param($comando,'sssi', $nome, $marca, $fotos, $empresario_idempresario);
    $funcionou = mysqli_stmt_execute($comando);
    mysqli_stmt_close($comando);
    return $funcionou;
};

function editarprodutos($conexao, $nome, $marca, $fotos, $empresario_idempresario, $idprodutos) {
    $sql = "UPDATE produtos SET nome=?, marca=?, fotos=?, empresario_idempresario=? WHERE idprodutos=?";
    $comando = mysqli_prepare($conexao, $sql);
    mysqli_stmt_bind_param($comando,'sssi', $nome, $marca, $fotos, $empresario_idempresario, $idprodutos);
    $funcionou = mysqli_stmt_execute($comando);
    mysqli_stmt_close($comando);
    return $funcionou;
};

function pesquisarprodutosId($conexao,$idprodutos) {
    $sql = "SELECT * FROM produtos WHERE idprodutos =?";
    $comando = mysqli_prepare($conexao, $sql);
    mysqli_stmt_bind_param($comando, 'i', $idprodutos);
    mysqli_stmt_execute($comando);
    $resultado = mysqli_stmt_get_result($comando);
    $produtos = mysqli_fetch_assoc($resultado);
    mysqli_stmt_close($comando);
    return $produtos;
};

//--------------------SERVIÇOS-----------------------//
// ⡤⠒⢤⡀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⢀⡤⠒⢤
//⢣⡀⠀⠉⠲⢤⣀⡀⠀⠀⠀⠀⠀⠀⢀⣀⡤⠖⠉⠀⢀⡜
//⢸⡉⠒⠄⠀⠀⠀⢉⡙⢢⠀⠀⡔⢋⡉⠀⠀⠀⠠⠒⢉⡇
  //⠉⢖⠒⠀⠀⠀⣇⠀⣸⠀⠀⣇⠀⣸⠀⠀⠀⠒⡲⠉⠀
    //⠉⠙⠫⠤⠚⠉⠀⠀⠀⠀⠉⠓⠤⠝⠋⠉ 

//--------------------SERVIÇOS-----------------------//


function salvarservico( $conexao,$servico,$valor,$descricao,$tempo,$fotos,$idempresario = null){
    // o serviço precisa de dono (empresario_idempresario é obrigatório): se não vier, usa o empresário logado
    if ($idempresario === null && isset($_SESSION['id'])) {
        $idempresario = agendaIdEmpresarioDoUsuario($conexao, (int)$_SESSION['id']);
    }
    if ($idempresario === null) {
        return false;
    }
    $sql = "INSERT INTO mydb.servicos
    (serv_nome, serv_valor, serv_descricao, serv_tempo, serv_fotos, empresario_idempresario)
    VALUES (?, ?, ?, ?, ?, ?)";
    $comando = mysqli_prepare($conexao, $sql);
    mysqli_stmt_bind_param( $comando,'sdsssi',$servico, $valor, $descricao, $tempo, $fotos, $idempresario);
    $funcionou = mysqli_stmt_execute($comando);
    mysqli_stmt_close($comando);
    return $funcionou;
}

function deletarservico($conexao, $idservicos) {
    $sql = "DELETE FROM servicos WHERE idservicos = ?";
    $comando = mysqli_prepare($conexao, $sql);
    mysqli_stmt_bind_param($comando, 'i', $idservicos);
    $funcionou = mysqli_stmt_execute($comando);
    mysqli_stmt_close($comando);
    return $funcionou; //true ou false
};

function listarservico($conexao) {
    $sql = "SELECT * FROM servicos";
    $comando = mysqli_prepare($conexao, $sql);
    mysqli_stmt_execute($comando);
    $resultado = mysqli_stmt_get_result($comando);
    $listar_servicos = [];
    while ($servicos = mysqli_fetch_assoc($resultado)) {
        $listar_servicos[] = $servicos;
    }
    mysqli_stmt_close($comando);
    return $listar_servicos;
};

function editarservicos($conexao, $nome, $valor, $descricao, $tempo, $fotos, $agenda_idagenda, $idservicos) {
    $sql = "UPDATE servicos SET nome=?, valor=?, descricao=?, tempo=?, fotos=?, agenda_idagenda=? WHERE idservicos=?";
    $comando = mysqli_prepare($conexao, $sql);
    mysqli_stmt_bind_param($comando,'sdsss', $nome, $valor, $descricao, $tempo, $fotos, $agenda_idagenda, $idservicos);
    $funcionou = mysqli_stmt_execute($comando);
    mysqli_stmt_close($comando);
    return $funcionou;
};


//--------------------NICHOS E TEMAS DO APP-----------------------//

function agendaListarNichos() {
    return [
        'cabeleireiro' => [
            'slug'      => 'cabeleireiro',
            'nome'      => 'Cabeleireiro',
            'descricao' => 'Cortes, coloração e tratamentos capilares.',
            'cor_fundo' => '#ECE7F6',
            'cor_menu'  => '#6B2F5C',
            'cor_botao' => '#D6336C',
            'cor_sec'   => '#6B2F5C',
        ],
        'barbearia' => [
            'slug'      => 'barbearia',
            'nome'      => 'Barbearia',
            'descricao' => 'Cortes masculinos, barba e estética.',
            'cor_fundo' => '#141416',
            'cor_menu'  => '#1c1e22',
            'cor_botao' => '#c5a059',
            'cor_sec'   => '#94a3b8',
        ],
        'maquiagem' => [
            'slug'      => 'maquiagem',
            'nome'      => 'Maquiagem',
            'descricao' => 'Produção visual, noivas e maquiagem social.',
            'cor_fundo' => '#FAF5F5',
            'cor_menu'  => '#5C1D2E',
            'cor_botao' => '#C86D7A',
            'cor_sec'   => '#5C1D2E',
        ],
        'naildesigner' => [
            'slug'      => 'naildesigner',
            'nome'      => 'Nail Designer',
            'descricao' => 'Alongamentos, esmaltação e cuidados com as unhas.',
            'cor_fundo' => '#F8F4F9',
            'cor_menu'  => '#3E1854',
            'cor_botao' => '#D82370',
            'cor_sec'   => '#3E1854',
        ]
    ];
}

function agendaNormalizarNicho($termo) {
    $t = mb_strtolower(trim((string)$termo), 'UTF-8');
    if ($t === '' || $t === 'neutro' || $t === 'todos') {
        return 'neutro';
    }
    if (strpos($t, 'barb') !== false || strpos($t, 'navalha') !== false || strpos($t, 'masculin') !== false) {
        return 'barbearia';
    }
    if (strpos($t, 'make') !== false || strpos($t, 'maqu') !== false) {
        return 'maquiagem';
    }
    if (strpos($t, 'nail') !== false || strpos($t, 'unha') !== false || strpos($t, 'manicur') !== false || strpos($t, 'esmalt') !== false) {
        return 'naildesigner';
    }
    if (strpos($t, 'cabel') !== false || strpos($t, 'salao') !== false || strpos($t, 'salão') !== false) {
        return 'cabeleireiro';
    }
    return 'neutro';
}

function agendaObterNicho($profissionalOuTipo) {
    if (is_array($profissionalOuTipo)) {
        if (!empty($profissionalOuTipo['empre_nicho'])) {
            return agendaNormalizarNicho($profissionalOuTipo['empre_nicho']);
        }
        if (!empty($profissionalOuTipo['empre_tipo'])) {
            return agendaNormalizarNicho($profissionalOuTipo['empre_tipo']);
        }
        return 'cabeleireiro';
    }
    return agendaNormalizarNicho($profissionalOuTipo);
}

function agendaInfoNicho($nichoOuTipo) {
    $slug = agendaObterNicho($nichoOuTipo);
    if ($slug === 'neutro') {
        return [
            'slug'      => 'neutro',
            'nome'      => 'Portal',
            'descricao' => 'Navegação geral do ecossistema NEXORA.',
            'cor_fundo' => '#F1F5F9',
            'cor_menu'  => '#0F172A',
            'cor_botao' => '#0284C7',
            'cor_sec'   => '#334155',
        ];
    }
    $nichos = agendaListarNichos();
    return $nichos[$slug] ?? $nichos['cabeleireiro'];
}

function agendaDeterminarTemaAtivo($conexao, $pagina = '', $idParam = 0, $ehEmpresario = false, $meuIdEmpresario = null) {
    // 1. Ao acessar a página pública de um salão específico, aplica a cor tema do nicho do salão
    if ($pagina === 'salao' && $idParam > 0) {
        $salao = salaoBuscar($conexao, $idParam);
        if ($salao) {
            $nicho = agendaNormalizarNicho($salao['salao_nicho'] ?? '');
            return ($nicho !== 'neutro') ? $nicho : 'cabeleireiro';
        }
    }

    // 2. Ao acessar o perfil de um empresário específico, aplica a cor tema do empreendimento dele
    if ($pagina === 'profissional' && $idParam > 0) {
        $prof = agendaBuscarProfissional($conexao, $idParam);
        if ($prof) {
            $nicho = agendaObterNicho($prof);
            return ($nicho !== 'neutro') ? $nicho : 'cabeleireiro';
        }
    }

    // 3. Se o usuário logado for empresário administrando as páginas exclusivas do seu próprio espaço/negócio
    if ($ehEmpresario && $meuIdEmpresario > 0 && in_array($pagina, ['servicos', 'meus_servicos', 'meus_horarios', 'clientes', 'cliente', 'meu_salao', 'meus_produtos'], true)) {
        $prof = agendaBuscarProfissional($conexao, $meuIdEmpresario);
        if ($prof) {
            $nicho = agendaObterNicho($prof);
            return ($nicho !== 'neutro') ? $nicho : 'cabeleireiro';
        }
    }

    // 4. Em todas as páginas gerais de menu e navegação do usuário (agenda, profissionais, perfil, avalie, editar_perfil):
    // Cores neutras (branco, cinza metálico, chumbo)
    return 'neutro';
}

//--------------------EMPRESÁRIO-----------------------//
// ⡤⠒⢤⡀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⢀⡤⠒⢤
//⢣⡀⠀⠉⠲⢤⣀⡀⠀⠀⠀⠀⠀⠀⢀⣀⡤⠖⠉⠀⢀⡜
//⢸⡉⠒⠄⠀⠀⠀⢉⡙⢢⠀⠀⡔⢋⡉⠀⠀⠀⠠⠒⢉⡇
  //⠉⢖⠒⠀⠀⠀⣇⠀⣸⠀⠀⣇⠀⣸⠀⠀⠀⠒⡲⠉⠀
    //⠉⠙⠫⠤⠚⠉⠀⠀⠀⠀⠉⠓⠤⠝⠋⠉ 

//--------------------EMPRESÁRIO-----------------------//

function deletarempresario($conexao, $idempresario) {
    $sql = "DELETE FROM empresario WHERE idempresario = ?";
    $comando = mysqli_prepare($conexao, $sql);
    mysqli_stmt_bind_param($comando, 'i', $idempresario);
    $funcionou = mysqli_stmt_execute($comando);
    mysqli_stmt_close($comando);
    return $funcionou; //true ou false
};

function listarempresario($conexao) {
    $sql = "SELECT * FROM empresario";
    $comando = mysqli_prepare($conexao, $sql);
    mysqli_stmt_execute($comando);
    $resultado = mysqli_stmt_get_result($comando);
    $listar_empresario = [];
    while ($empresario = mysqli_fetch_assoc($resultado)) {
        $listar_empresario[] = $empresario;
    }
    mysqli_stmt_close($comando);
    return $listar_empresario;
};

function editarempresario($conexao, $empre_tipo, $empre_dias_trab, $cidade, $idempresario) {
    $sql = "UPDATE empresario SET tipo=?, diastrabalho=?, cidade=? WHERE idempresario=?";
    $comando = mysqli_prepare($conexao, $sql);
    mysqli_stmt_bind_param($comando,'sss', $empre_tipo, $empre_dias_trab, $cidade, $idempresario);
    $funcionou = mysqli_stmt_execute($comando);
    mysqli_stmt_close($comando);
    return $funcionou;
};


function agendaColunaNichoExiste($conexao) {
    static $existe = null;
    if ($existe !== null) {
        return $existe;
    }
    try {
        $resultado = @mysqli_query($conexao, "SHOW COLUMNS FROM empresario LIKE 'empre_nicho'");
        if ($resultado && mysqli_num_rows($resultado) > 0) {
            $existe = true;
            return true;
        }
        // Se a coluna ainda não existir no MySQL do usuário, tenta adicionar automaticamente
        $alterou = @mysqli_query($conexao, "ALTER TABLE empresario ADD COLUMN empre_nicho VARCHAR(50) NOT NULL DEFAULT 'cabeleireiro' AFTER empre_tipo");
        if ($alterou) {
            $existe = true;
            return true;
        }
    } catch (Throwable $e) {
        // Silencioso se o usuário do banco não tiver permissão de ALTER TABLE
    }
    $existe = false;
    return false;
}

function salvarempresario($conexao, $usuarios_idusuarios, $empre_tipo, $cidade, $dias_trab = 'A definir', $empre_nicho = null) {
    // Compatibilidade caso parâmetros sejam passados na ordem antiga: ($conexao, $id, $tipo, $dias_trab, $cidade)
    if (func_num_args() >= 5 && is_string($dias_trab) && !empty($dias_trab) && $dias_trab !== 'A definir' && $cidade === 'A definir') {
        $cidadeReal = func_get_arg(4);
        $diasReal = $cidade ?: 'A definir';
        $cidade = $cidadeReal;
        $dias_trab = $diasReal;
    }

    if (empty($dias_trab)) {
        $dias_trab = 'A definir';
    }

    if ($empre_nicho === null) {
        $empre_nicho = agendaNormalizarNicho($empre_tipo);
    } else {
        $empre_nicho = agendaNormalizarNicho($empre_nicho);
    }

    // 1. Se a coluna empre_nicho existir (ou tiver sido criada com sucesso), insere com ela
    if (agendaColunaNichoExiste($conexao)) {
        try {
            $sqlComNicho = "INSERT INTO empresario (usuarios_idusuarios, empre_tipo, empre_nicho, empre_dias_trab, empre_cidade) VALUES (?, ?, ?, ?, ?)";
            $comando = mysqli_prepare($conexao, $sqlComNicho);
            if ($comando) {
                mysqli_stmt_bind_param($comando, 'issss', $usuarios_idusuarios, $empre_tipo, $empre_nicho, $dias_trab, $cidade);
                $funcionou = mysqli_stmt_execute($comando);
                mysqli_stmt_close($comando);
                if ($funcionou) {
                    return true;
                }
            }
        } catch (Throwable $e) {
            // Em caso de qualquer erro no SQL com nicho, segue para o fallback seguro
        }
    }

    // 2. Fallback seguro caso a coluna empre_nicho ainda não exista no banco
    try {
        $sqlSemNicho = "INSERT INTO empresario (usuarios_idusuarios, empre_tipo, empre_dias_trab, empre_cidade) VALUES (?, ?, ?, ?)";
        $comando = mysqli_prepare($conexao, $sqlSemNicho);
        if (!$comando) {
            return false;
        }
        mysqli_stmt_bind_param($comando, 'isss', $usuarios_idusuarios, $empre_tipo, $dias_trab, $cidade);
        $funcionou = mysqli_stmt_execute($comando);
        mysqli_stmt_close($comando);
        return $funcionou;
    } catch (Throwable $e) {
        return false;
    }
}


//--------------------AGENDA-----------------------//
// ⡤⠒⢤⡀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⢀⡤⠒⢤
//⢣⡀⠀⠉⠲⢤⣀⡀⠀⠀⠀⠀⠀⠀⢀⣀⡤⠖⠉⠀⢀⡜
//⢸⡉⠒⠄⠀⠀⠀⢉⡙⢢⠀⠀⡔⢋⡉⠀⠀⠀⠠⠒⢉⡇
  //⠉⢖⠒⠀⠀⠀⣇⠀⣸⠀⠀⣇⠀⣸⠀⠀⠀⠒⡲⠉⠀
    //⠉⠙⠫⠤⠚⠉⠀⠀⠀⠀⠉⠓⠤⠝⠋⠉ 

//--------------------AGENDA-----------------------//


function deletaragenda($conexao, $idagenda) {
    $sql = "DELETE FROM agenda WHERE idagenda = ?";
    $comando = mysqli_prepare($conexao, $sql);
    mysqli_stmt_bind_param($comando, 'i', $idagenda);
    $funcionou = mysqli_stmt_execute($comando);
    mysqli_stmt_close($comando);
    return $funcionou; //true ou false
};

function listaragenda($conexao) {
    $sql = "SELECT * FROM agenda ";
    $comando = mysqli_prepare($conexao, $sql);
    mysqli_stmt_execute($comando);
    $resultado = mysqli_stmt_get_result($comando);
    $listar_agenda = [];
    while ($agenda = mysqli_fetch_assoc($resultado)) {
        $listar_agenda[] = $agenda;
    }
    mysqli_stmt_close($comando);
    return $listar_agenda;
};

function editaragenda($conexao, $horario, $dia, $agenda_idusuario, $idagenda) {
    $sql = "UPDATE agenda SET horario=?, dia=?, agenda_idusuario=? WHERE idempresario=?";
    $comando = mysqli_prepare($conexao, $sql);
    mysqli_stmt_bind_param($comando,'isii', $horario, $dia, $agenda_idusuario, $idagenda);
    $funcionou = mysqli_stmt_execute($comando);
    mysqli_stmt_close($comando);
    return $funcionou;
};


//--------------------AGENDAMENTO (horários de 30 em 30 min)-----------------------//
// Regras:
// - o expediente do profissional vem da tabela `horarios` (um ou mais turnos por dia da semana)
// - a agenda é dividida em horários de 30 em 30 minutos
// - um serviço ocupa quantos horários forem necessários (45 min ocupa 2 horários = 60 min)
// - agendamentos cancelados liberam o horário
//--------------------AGENDAMENTO-----------------------//

date_default_timezone_set('America/Sao_Paulo');

const AGENDA_INTERVALO_MIN = 30;  // tamanho de cada horário
const AGENDA_DIAS_MAX      = 60;  // até quantos dias à frente dá pra marcar

function agendaResultado($sucesso, $mensagem, $idagenda = 0) {
    return ['sucesso' => $sucesso, 'mensagem' => $mensagem, 'idagenda' => $idagenda];
}

// 'HH:MM' ou 'HH:MM:SS' -> minutos desde 00:00
function agendaMinutos($hora) {
    $partes = explode(':', $hora);
    return ((int)$partes[0]) * 60 + (int)($partes[1] ?? 0);
}

// minutos desde 00:00 -> 'HH:MM'
function agendaHoraTexto($minutos) {
    return sprintf('%02d:%02d', intdiv($minutos, 60), $minutos % 60);
}

// quantos horários de 30 min o serviço ocupa (mínimo 1)
function agendaBlocos($serv_tempo) {
    return max(1, (int)ceil(agendaMinutos($serv_tempo) / AGENDA_INTERVALO_MIN));
}

function agendaDuracaoTexto($serv_tempo) {
    $min = agendaMinutos($serv_tempo);
    if ($min < 60) {
        return $min . ' min';
    }
    $h = intdiv($min, 60);
    $m = $min % 60;
    return $m ? $h . 'h ' . $m . 'min' : $h . 'h';
}

function agendaStatusTexto($status) {
    $textos = ['pendente' => 'Pendente', 'confirmado' => 'Confirmado', 'cancelado' => 'Cancelado', 'concluido' => 'Concluído'];
    return $textos[$status] ?? $status;
}

// 'Segunda-feira' / 'terça' / 'sabado' -> 'seg' / 'ter' / 'sab' (aceita com ou sem acento)
function agendaNormalizarDia($texto) {
    $texto = mb_strtolower(trim($texto), 'UTF-8');
    $texto = strtr($texto, ['á' => 'a', 'à' => 'a', 'ã' => 'a', 'â' => 'a', 'é' => 'e', 'ê' => 'e',
                            'í' => 'i', 'ó' => 'o', 'ô' => 'o', 'õ' => 'o', 'ú' => 'u', 'ç' => 'c']);
    return substr($texto, 0, 3);
}

function agendaDataValida($data) {
    $d = DateTime::createFromFormat('!Y-m-d', $data);
    return $d !== false && $d->format('Y-m-d') === $data;
}

// 'Y-m-d' -> 'dom','seg','ter','qua','qui','sex','sab'
function agendaCodigoDia($data) {
    $codigos = ['dom', 'seg', 'ter', 'qua', 'qui', 'sex', 'sab'];
    $d = DateTime::createFromFormat('!Y-m-d', $data);
    return $codigos[(int)$d->format('w')];
}

// ---------- profissionais e serviços ----------

// $cidade vazio = todos. $nicho vazio = todos os ramos. $busca filtra por nome do profissional, salão ou especialidade.
function agendaListarProfissionais($conexao, $cidade = '', $nicho = '', $busca = '') {
    salaoGarantirEstrutura($conexao);
    $cidade = trim((string)$cidade);
    $nicho = trim((string)$nicho);
    $busca = trim((string)$busca);

    $sql = "SELECT e.*, u.user_nome, u.user_fotos,
                   sl.idsalao, sl.salao_nome, sl.salao_nicho, sl.salao_cidade, sl.dono_idempresario
            FROM empresario e
            JOIN usuarios u ON u.idusuarios = e.usuarios_idusuarios
            LEFT JOIN saloes sl ON sl.idsalao = e.salao_idsalao";

    $condicoes = [];
    $tipos = '';
    $valores = [];

    if ($cidade !== '') {
        $padraoCidade = '%' . addcslashes($cidade, '%_\\') . '%';
        $condicoes[] = "(e.empre_cidade LIKE ? OR sl.salao_cidade LIKE ?)";
        $tipos .= 'ss';
        $valores[] = $padraoCidade;
        $valores[] = $padraoCidade;
    }

    if ($busca !== '') {
        $padraoBusca = '%' . addcslashes($busca, '%_\\') . '%';
        $condicoes[] = "(u.user_nome LIKE ? OR sl.salao_nome LIKE ? OR e.empre_tipo LIKE ?)";
        $tipos .= 'sss';
        $valores[] = $padraoBusca;
        $valores[] = $padraoBusca;
        $valores[] = $padraoBusca;
    }

    if ($condicoes) {
        $sql .= " WHERE " . implode(' AND ', $condicoes);
    }
    $sql .= " ORDER BY u.user_nome";

    $comando = mysqli_prepare($conexao, $sql);
    if ($tipos !== '') {
        mysqli_stmt_bind_param($comando, $tipos, ...$valores);
    }
    mysqli_stmt_execute($comando);
    $resultado = mysqli_stmt_get_result($comando);
    $lista = [];
    while ($linha = mysqli_fetch_assoc($resultado)) {
        if ($nicho !== '') {
            $nichoEsperado = agendaNormalizarNicho($nicho);
            if (agendaObterNicho($linha) !== $nichoEsperado) {
                continue;
            }
        }
        $lista[] = $linha;
    }
    mysqli_stmt_close($comando);
    return $lista;
}

// Cidades que têm profissional ou salão (para as sugestões do filtro)
function agendaListarCidades($conexao) {
    salaoGarantirEstrutura($conexao);
    $sql = "SELECT DISTINCT cidade FROM (
                SELECT empre_cidade AS cidade FROM empresario WHERE empre_cidade <> ''
                UNION
                SELECT salao_cidade AS cidade FROM saloes WHERE salao_cidade <> ''
            ) AS todas_cidades
            ORDER BY cidade";
    $comando = mysqli_prepare($conexao, $sql);
    mysqli_stmt_execute($comando);
    $resultado = mysqli_stmt_get_result($comando);
    $cidades = [];
    while ($linha = mysqli_fetch_assoc($resultado)) {
        $cidades[] = $linha['cidade'];
    }
    mysqli_stmt_close($comando);
    return $cidades;
}

function agendaBuscarProfissional($conexao, $idempresario) {
    salaoGarantirEstrutura($conexao);
    $sql = "SELECT e.*, u.user_nome, u.user_fotos,
                   sl.idsalao, sl.salao_nome, sl.salao_nicho, sl.salao_cidade, sl.salao_descricao,
                   sl.salao_codigo, sl.dono_idempresario
            FROM empresario e
            JOIN usuarios u ON u.idusuarios = e.usuarios_idusuarios
            LEFT JOIN saloes sl ON sl.idsalao = e.salao_idsalao
            WHERE e.idempresario = ?";
    $comando = mysqli_prepare($conexao, $sql);
    mysqli_stmt_bind_param($comando, 'i', $idempresario);
    mysqli_stmt_execute($comando);
    $resultado = mysqli_stmt_get_result($comando);
    $profissional = mysqli_fetch_assoc($resultado);
    mysqli_stmt_close($comando);
    return $profissional; // array ou null
}

// id do empresário ligado a um usuário (ou null se o usuário é só cliente)
function agendaIdEmpresarioDoUsuario($conexao, $idusuario) {
    $sql = "SELECT idempresario FROM empresario WHERE usuarios_idusuarios = ?";
    $comando = mysqli_prepare($conexao, $sql);
    mysqli_stmt_bind_param($comando, 'i', $idusuario);
    mysqli_stmt_execute($comando);
    $resultado = mysqli_stmt_get_result($comando);
    $linha = mysqli_fetch_assoc($resultado);
    mysqli_stmt_close($comando);
    return $linha ? (int)$linha['idempresario'] : null;
}

function agendaServicosDoProfissional($conexao, $idempresario) {
    $sql = "SELECT idservicos, serv_nome, serv_valor, serv_descricao, serv_tempo, serv_fotos
            FROM servicos
            WHERE empresario_idempresario = ?
            ORDER BY serv_nome";
    $comando = mysqli_prepare($conexao, $sql);
    mysqli_stmt_bind_param($comando, 'i', $idempresario);
    mysqli_stmt_execute($comando);
    $resultado = mysqli_stmt_get_result($comando);
    $lista = [];
    while ($linha = mysqli_fetch_assoc($resultado)) {
        $lista[] = $linha;
    }
    mysqli_stmt_close($comando);
    return $lista;
}

// só devolve o serviço se ele for DESSE profissional
function agendaBuscarServico($conexao, $idservico, $idempresario) {
    $sql = "SELECT idservicos, serv_nome, serv_valor, serv_tempo
            FROM servicos
            WHERE idservicos = ? AND empresario_idempresario = ?";
    $comando = mysqli_prepare($conexao, $sql);
    mysqli_stmt_bind_param($comando, 'ii', $idservico, $idempresario);
    mysqli_stmt_execute($comando);
    $resultado = mysqli_stmt_get_result($comando);
    $servico = mysqli_fetch_assoc($resultado);
    mysqli_stmt_close($comando);
    return $servico; // array ou null
}

// ---------- cálculo dos horários ----------

// Expediente do profissional: ['seg' => [[540, 720], [810, 1080]], 'sab' => [[540, 780]], ...] (minutos)
function agendaExpediente($conexao, $idempresario) {
    $sql = "SELECT horarios_dia_semana, horarios_hora_inicio, horarios_hora_fim
            FROM horarios
            WHERE empresario_idempresario = ?
            ORDER BY horarios_hora_inicio";
    $comando = mysqli_prepare($conexao, $sql);
    mysqli_stmt_bind_param($comando, 'i', $idempresario);
    mysqli_stmt_execute($comando);
    $resultado = mysqli_stmt_get_result($comando);
    $expediente = [];
    while ($linha = mysqli_fetch_assoc($resultado)) {
        $dia = agendaNormalizarDia($linha['horarios_dia_semana']);
        $expediente[$dia][] = [agendaMinutos($linha['horarios_hora_inicio']), agendaMinutos($linha['horarios_hora_fim'])];
    }
    mysqli_stmt_close($comando);
    return $expediente;
}

// Intervalos [inicio, fim) em minutos já ocupados no dia (agendamentos não cancelados)
function agendaOcupados($conexao, $idempresario, $data) {
    $sql = "SELECT a.agend_horario, s.serv_tempo
            FROM agenda a
            JOIN servicos s ON s.idservicos = a.agend_idservicos
            WHERE a.agend_idempresario = ?
              AND a.agend_horario >= ? AND a.agend_horario <= ?
              AND a.agend_status <> 'cancelado'";
    $comando = mysqli_prepare($conexao, $sql);
    $inicioDia = $data . ' 00:00:00';
    $fimDia = $data . ' 23:59:59';
    mysqli_stmt_bind_param($comando, 'iss', $idempresario, $inicioDia, $fimDia);
    mysqli_stmt_execute($comando);
    $resultado = mysqli_stmt_get_result($comando);
    $ocupados = [];
    while ($linha = mysqli_fetch_assoc($resultado)) {
        $inicio = agendaMinutos(substr($linha['agend_horario'], 11, 5));
        $ocupados[] = [$inicio, $inicio + agendaBlocos($linha['serv_tempo']) * AGENDA_INTERVALO_MIN];
    }
    mysqli_stmt_close($comando);
    return $ocupados;
}

// Todos os horários do dia para aquele serviço, cada um marcado como livre ou não:
// [['hora' => '09:00', 'livre' => true, 'motivo' => null], ['hora' => '09:30', 'livre' => false, 'motivo' => 'ocupado'], ...]
// motivo: 'ocupado' (ele ou os horários seguintes que o serviço precisa já estão tomados)
//         'encerra' (o serviço não cabe antes do fim do turno)
// Horários que já passaram (hoje) não aparecem. Retorna [] se o profissional não atende no dia.
function agendaHorariosDoDia($conexao, $idempresario, $data, $idservico) {
    if (!agendaDataValida($data)) {
        return [];
    }
    $hoje = date('Y-m-d');
    $limite = date('Y-m-d', strtotime('+' . AGENDA_DIAS_MAX . ' days'));
    if ($data < $hoje || $data > $limite) {
        return [];
    }

    $servico = agendaBuscarServico($conexao, $idservico, $idempresario);
    if (!$servico) {
        return [];
    }

    $expediente = agendaExpediente($conexao, $idempresario);
    $turnos = $expediente[agendaCodigoDia($data)] ?? [];
    if (!$turnos) {
        return [];
    }

    $duracao = agendaBlocos($servico['serv_tempo']) * AGENDA_INTERVALO_MIN;
    $ocupados = agendaOcupados($conexao, $idempresario, $data);
    $agora = ($data === $hoje) ? ((int)date('G') * 60 + (int)date('i')) : -1;

    $horarios = [];
    foreach ($turnos as [$inicioTurno, $fimTurno]) {
        for ($inicio = $inicioTurno; $inicio < $fimTurno; $inicio += AGENDA_INTERVALO_MIN) {
            if ($inicio <= $agora) {
                continue; // já passou
            }
            $fim = $inicio + $duracao;
            $motivo = null;

            if ($fim > $fimTurno) {
                $motivo = 'encerra';
            } else {
                foreach ($ocupados as [$ocupadoInicio, $ocupadoFim]) {
                    if ($inicio < $ocupadoFim && $fim > $ocupadoInicio) {
                        $motivo = 'ocupado';
                        break;
                    }
                }
            }

            $horarios[] = ['hora' => agendaHoraTexto($inicio), 'livre' => ($motivo === null), 'motivo' => $motivo];
        }
    }
    return $horarios;
}

// ---------- criar / alterar agendamentos ----------

// Cria o agendamento (status 'pendente'). Retorna ['sucesso' => bool, 'mensagem' => string, 'idagenda' => int]
function agendaCriar($conexao, $idusuario, $idempresario, $idservico, $data, $hora) {
    if (!preg_match('/^\d{2}:\d{2}$/', $hora)) {
        return agendaResultado(false, 'Horário inválido.');
    }

    try {
        mysqli_begin_transaction($conexao);

        // Trava a linha do profissional até o fim da transação: se dois clientes clicarem no mesmo
        // horário ao mesmo tempo, o segundo espera o primeiro terminar e então enxerga o horário ocupado.
        // (Não faça nenhuma leitura comum antes desta linha.)
        $sql = "SELECT idempresario FROM empresario WHERE idempresario = ? FOR UPDATE";
        $comando = mysqli_prepare($conexao, $sql);
        mysqli_stmt_bind_param($comando, 'i', $idempresario);
        mysqli_stmt_execute($comando);
        $existe = mysqli_num_rows(mysqli_stmt_get_result($comando)) > 0;
        mysqli_stmt_close($comando);

        if (!$existe) {
            mysqli_rollback($conexao);
            return agendaResultado(false, 'Profissional não encontrado.');
        }

        // revalida com os dados atuais: o horário precisa estar livre pra esse serviço
        $livre = false;
        foreach (agendaHorariosDoDia($conexao, $idempresario, $data, $idservico) as $h) {
            if ($h['hora'] === $hora && $h['livre']) {
                $livre = true;
                break;
            }
        }
        if (!$livre) {
            mysqli_rollback($conexao);
            return agendaResultado(false, 'Esse horário não está mais disponível. Escolha outro.');
        }

        $dataHora = $data . ' ' . $hora . ':00';
        $sql = "INSERT INTO agenda (agend_horario, agend_status, agend_idusuarios, agend_idempresario, agend_idservicos)
                VALUES (?, 'pendente', ?, ?, ?)";
        $comando = mysqli_prepare($conexao, $sql);
        mysqli_stmt_bind_param($comando, 'siii', $dataHora, $idusuario, $idempresario, $idservico);
        mysqli_stmt_execute($comando);
        $idagenda = mysqli_stmt_insert_id($comando);
        mysqli_stmt_close($comando);

        mysqli_commit($conexao);
        return agendaResultado(true, 'Agendamento realizado! Você pode acompanhar na página Agenda.', $idagenda);

    } catch (Throwable $erro) {
        mysqli_rollback($conexao);
        error_log('[NEXORA] agendaCriar: ' . $erro->getMessage());
        return agendaResultado(false, 'Não foi possível agendar agora. Tente novamente.');
    }
}

// $acao: 'cancelar' (cliente ou profissional) ou 'confirmar' (só o profissional)
function agendaAlterarStatus($conexao, $idagenda, $acao, $idusuario) {
    $novoStatus = ['cancelar' => 'cancelado', 'confirmar' => 'confirmado'][(string)$acao] ?? null;
    if ($novoStatus === null) {
        return agendaResultado(false, 'Ação inválida.');
    }

    $sql = "SELECT a.agend_idusuarios AS id_cliente, e.usuarios_idusuarios AS id_profissional, a.agend_status
            FROM agenda a
            JOIN empresario e ON e.idempresario = a.agend_idempresario
            WHERE a.idagenda = ?";
    $comando = mysqli_prepare($conexao, $sql);
    mysqli_stmt_bind_param($comando, 'i', $idagenda);
    mysqli_stmt_execute($comando);
    $resultado = mysqli_stmt_get_result($comando);
    $agendamento = mysqli_fetch_assoc($resultado);
    mysqli_stmt_close($comando);

    if (!$agendamento) {
        return agendaResultado(false, 'Agendamento não encontrado.');
    }

    $ehCliente = ((int)$agendamento['id_cliente'] === (int)$idusuario);
    $ehProfissional = ((int)$agendamento['id_profissional'] === (int)$idusuario);
    $permitido = ($acao === 'cancelar') ? ($ehCliente || $ehProfissional) : $ehProfissional;

    if (!$permitido) {
        return agendaResultado(false, 'Você não tem permissão para fazer isso.');
    }
    if (in_array($agendamento['agend_status'], ['cancelado', 'concluido'], true)) {
        return agendaResultado(false, 'Esse agendamento não pode mais ser alterado.');
    }

    $sql = "UPDATE agenda SET agend_status = ? WHERE idagenda = ?";
    $comando = mysqli_prepare($conexao, $sql);
    mysqli_stmt_bind_param($comando, 'si', $novoStatus, $idagenda);
    $funcionou = mysqli_stmt_execute($comando);
    mysqli_stmt_close($comando);

    return agendaResultado($funcionou, $funcionou ? 'Agendamento atualizado.' : 'Não foi possível atualizar.', $idagenda);
}

// ---------- listas ----------

// agendamentos que o usuário fez como cliente
function agendaListarPorUsuario($conexao, $idusuario) {
    salaoGarantirEstrutura($conexao);
    $sql = "SELECT a.idagenda, a.agend_horario, a.agend_status,
                   e.idempresario, u.user_nome AS profissional, e.empre_tipo, e.empre_cidade,
                   sl.idsalao, sl.salao_nome,
                   s.serv_nome, s.serv_valor, s.serv_tempo
            FROM agenda a
            JOIN empresario e ON e.idempresario = a.agend_idempresario
            JOIN usuarios u ON u.idusuarios = e.usuarios_idusuarios
            LEFT JOIN saloes sl ON sl.idsalao = e.salao_idsalao
            JOIN servicos s ON s.idservicos = a.agend_idservicos
            WHERE a.agend_idusuarios = ?
            ORDER BY a.agend_horario DESC
            LIMIT 50";
    $comando = mysqli_prepare($conexao, $sql);
    mysqli_stmt_bind_param($comando, 'i', $idusuario);
    mysqli_stmt_execute($comando);
    $resultado = mysqli_stmt_get_result($comando);
    $lista = [];
    while ($linha = mysqli_fetch_assoc($resultado)) {
        $lista[] = $linha;
    }
    mysqli_stmt_close($comando);
    return $lista;
}

// agendamentos que o usuário recebeu como profissional (de hoje em diante, sem os cancelados)
function agendaListarRecebidos($conexao, $idusuario) {
    $sql = "SELECT a.idagenda, a.agend_horario, a.agend_status,
                   c.user_nome AS cliente, c.user_telefone,
                   s.serv_nome, s.serv_valor, s.serv_tempo
            FROM agenda a
            JOIN empresario e ON e.idempresario = a.agend_idempresario
            JOIN usuarios c ON c.idusuarios = a.agend_idusuarios
            JOIN servicos s ON s.idservicos = a.agend_idservicos
            WHERE e.usuarios_idusuarios = ?
              AND a.agend_horario >= ?
              AND a.agend_status <> 'cancelado'
            ORDER BY a.agend_horario ASC
            LIMIT 100";
    $comando = mysqli_prepare($conexao, $sql);
    $desdeHoje = date('Y-m-d') . ' 00:00:00';
    mysqli_stmt_bind_param($comando, 'is', $idusuario, $desdeHoje);
    mysqli_stmt_execute($comando);
    $resultado = mysqli_stmt_get_result($comando);
    $lista = [];
    while ($linha = mysqli_fetch_assoc($resultado)) {
        $lista[] = $linha;
    }
    mysqli_stmt_close($comando);
    return $lista;
}


//--------------------PAINEL DO EMPRESÁRIO (horários e serviços)-----------------------//
// Usado pelas páginas "Meus horários" e "Meus serviços" e pelos scripts em saves/.
// Só o empresário vê essas páginas: quem é empresário é decidido por agendaIdEmpresarioDoUsuario().
//--------------------PAINEL DO EMPRESÁRIO-----------------------//

const SERVICO_DURACAO_MIN = 30;   // menor duração e passo do campo (a agenda é de 30 em 30)
const SERVICO_DURACAO_MAX = 480;  // 8 horas

// ---------- segurança e mensagens ----------

function csrfToken() {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrfValido($token) {
    return is_string($token) && !empty($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $token);
}

// Mensagem que aparece UMA vez na próxima página (depois do redirect). $dados guarda o que a pessoa digitou.
function painelFlashDefinir($tipo, $texto, $dados = []) {
    $_SESSION['flash_painel'] = ['tipo' => $tipo, 'texto' => $texto, 'dados' => $dados];
}

function painelFlashLer() {
    $flash = $_SESSION['flash_painel'] ?? null;
    unset($_SESSION['flash_painel']);
    return $flash;
}

// ---------- horários de atendimento ----------

// Dias na ordem em que aparecem no formulário: código curto => [nome, abreviação, valor gravado no banco]
function painelDiasSemana() {
    return [
        'seg' => ['nome' => 'Segunda-feira', 'curto' => 'Seg', 'valor' => 'segunda'],
        'ter' => ['nome' => 'Terça-feira',   'curto' => 'Ter', 'valor' => 'terca'],
        'qua' => ['nome' => 'Quarta-feira',  'curto' => 'Qua', 'valor' => 'quarta'],
        'qui' => ['nome' => 'Quinta-feira',  'curto' => 'Qui', 'valor' => 'quinta'],
        'sex' => ['nome' => 'Sexta-feira',   'curto' => 'Sex', 'valor' => 'sexta'],
        'sab' => ['nome' => 'Sábado',        'curto' => 'Sáb', 'valor' => 'sabado'],
        'dom' => ['nome' => 'Domingo',       'curto' => 'Dom', 'valor' => 'domingo'],
    ];
}

// 'HH:MM' (só :00 ou :30) -> minutos; null se inválido
function painelHoraParaMinutos($texto) {
    if (!is_string($texto) || !preg_match('/^([01]\d|2[0-3]):(00|30)$/', $texto, $m)) {
        return null;
    }
    return ((int)$m[1]) * 60 + (int)$m[2];
}

// O que o formulário "Meus horários" deve mostrar: ['seg' => ['t1_ini'=>'09:00','t1_fim'=>'12:00','t2_ini'=>'','t2_fim'=>''], ...]
// Só dias que têm expediente aparecem no resultado.
function painelHorariosParaFormulario($conexao, $idempresario) {
    $expediente = agendaExpediente($conexao, $idempresario); // ['seg' => [[540,720],[810,1080]], ...] em minutos
    $formulario = [];
    foreach ($expediente as $codigo => $turnos) {
        $formulario[$codigo] = [
            't1_ini' => agendaHoraTexto($turnos[0][0]),
            't1_fim' => agendaHoraTexto($turnos[0][1]),
            't2_ini' => isset($turnos[1]) ? agendaHoraTexto($turnos[1][0]) : '',
            't2_fim' => isset($turnos[1]) ? agendaHoraTexto($turnos[1][1]) : '',
        ];
    }
    return $formulario;
}

// Valida o POST do formulário de horários.
// Retorna ['erro' => null, 'turnos' => ['segunda' => [[540,720],[810,1080]], ...], 'rotulos' => ['Seg','Ter']]
//      ou ['erro' => 'texto', ...]
function painelValidarHorarios($post) {
    $enviado = (isset($post['dia']) && is_array($post['dia'])) ? $post['dia'] : [];
    $turnos = [];
    $rotulos = [];

    foreach (painelDiasSemana() as $codigo => $info) {
        $linha = (isset($enviado[$codigo]) && is_array($enviado[$codigo])) ? $enviado[$codigo] : [];
        if (empty($linha['ativo'])) {
            continue; // dia sem atendimento
        }

        $nome = $info['nome'];
        $t1i = painelHoraParaMinutos($linha['t1_ini'] ?? '');
        $t1f = painelHoraParaMinutos($linha['t1_fim'] ?? '');
        if ($t1i === null || $t1f === null) {
            return ['erro' => $nome . ': informe o início e o fim do atendimento (horas cheias ou meias, ex.: 09:00 e 12:30).'];
        }
        if ($t1i >= $t1f) {
            return ['erro' => $nome . ': o início precisa ser antes do fim.'];
        }
        $dia = [[$t1i, $t1f]];

        $t2iTexto = is_string($linha['t2_ini'] ?? null) ? trim($linha['t2_ini']) : '';
        $t2fTexto = is_string($linha['t2_fim'] ?? null) ? trim($linha['t2_fim']) : '';
        if ($t2iTexto !== '' || $t2fTexto !== '') {
            $t2i = painelHoraParaMinutos($t2iTexto);
            $t2f = painelHoraParaMinutos($t2fTexto);
            if ($t2i === null || $t2f === null) {
                return ['erro' => $nome . ': no segundo turno, preencha o início e o fim (ou deixe os dois em branco).'];
            }
            if ($t2i >= $t2f) {
                return ['erro' => $nome . ': no segundo turno, o início precisa ser antes do fim.'];
            }
            if ($t2i < $t1f) {
                return ['erro' => $nome . ': o segundo turno precisa começar depois do fim do primeiro.'];
            }
            $dia[] = [$t2i, $t2f];
        }

        $turnos[$info['valor']] = $dia;
        $rotulos[] = $info['curto'];
    }

    return ['erro' => null, 'turnos' => $turnos, 'rotulos' => $rotulos];
}

// Troca TODOS os horários do empresário pelos novos (numa transação: ou grava tudo ou nada; se der erro, lança a exceção).
// Agendamentos que já existem não são alterados.
function painelSalvarHorarios($conexao, $idempresario, $turnos, $rotulos) {
    try {
        mysqli_begin_transaction($conexao);

        $comando = mysqli_prepare($conexao, "DELETE FROM horarios WHERE empresario_idempresario = ?");
        mysqli_stmt_bind_param($comando, 'i', $idempresario);
        mysqli_stmt_execute($comando);
        mysqli_stmt_close($comando);

        $comando = mysqli_prepare($conexao,
            "INSERT INTO horarios (horarios_dia_semana, horarios_hora_inicio, horarios_hora_fim, empresario_idempresario)
             VALUES (?, ?, ?, ?)");
        foreach ($turnos as $diaBanco => $lista) {
            foreach ($lista as [$inicio, $fim]) {
                $horaInicio = agendaHoraTexto($inicio) . ':00';
                $horaFim = agendaHoraTexto($fim) . ':00';
                mysqli_stmt_bind_param($comando, 'sssi', $diaBanco, $horaInicio, $horaFim, $idempresario);
                mysqli_stmt_execute($comando);
            }
        }
        mysqli_stmt_close($comando);

        // mantém o texto "Dias de trabalho" do cadastro do empresário coerente com os horários
        $resumo = $rotulos ? implode(', ', $rotulos) : 'Nenhum';
        $comando = mysqli_prepare($conexao, "UPDATE empresario SET empre_dias_trab = ? WHERE idempresario = ?");
        mysqli_stmt_bind_param($comando, 'si', $resumo, $idempresario);
        mysqli_stmt_execute($comando);
        mysqli_stmt_close($comando);

        mysqli_commit($conexao);
        return true;
    } catch (Throwable $erro) {
        mysqli_rollback($conexao);
        throw $erro; // quem chamou mostra a mensagem (painelErroParaTela)
    }
}

// ---------- serviços ----------

// Durações oferecidas no formulário: minutos => texto ("30 min", "1h", "1h 30min"...)
function painelOpcoesDuracao() {
    $opcoes = [];
    for ($min = SERVICO_DURACAO_MIN; $min <= SERVICO_DURACAO_MAX; $min += SERVICO_DURACAO_MIN) {
        $opcoes[$min] = agendaDuracaoTexto(agendaHoraTexto($min));
    }
    return $opcoes;
}

// Confere a foto do serviço. Retorna null se estiver ok OU se nenhum arquivo foi enviado (a foto é opcional);
// caso contrário, o texto do problema. Aceita jpg, png e webp de até 2 MB e confere o conteúdo real da imagem.
function servicoValidarFoto($arquivo) {
    if (!is_array($arquivo) || ($arquivo['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($arquivo['error'] === UPLOAD_ERR_INI_SIZE || $arquivo['error'] === UPLOAD_ERR_FORM_SIZE) {
        return 'A foto é grande demais. O limite do servidor é ' . ini_get('upload_max_filesize') . '.';
    }
    if ($arquivo['error'] !== UPLOAD_ERR_OK) {
        return 'Não foi possível enviar a foto (código ' . (int)$arquivo['error'] . '). Tente novamente.';
    }
    if ($arquivo['size'] > 2 * 1024 * 1024) {
        return 'A foto é grande demais. O limite é 2 MB.';
    }

    $info = @getimagesize($arquivo['tmp_name']);
    $tiposPermitidos = [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP];
    if (!$info || !in_array($info[2], $tiposPermitidos, true)) {
        return 'A foto precisa ser JPG, PNG ou WEBP.';
    }
    return null;
}

// Salva a foto. Retorna: null (nenhum arquivo enviado) | false (não foi possível salvar) | nome do arquivo salvo.
// Chame servicoValidarFoto() antes para ter a mensagem do motivo.
function servicoUploadFoto($arquivo) {
    if (!is_array($arquivo) || ($arquivo['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if (servicoValidarFoto($arquivo) !== null) {
        return false;
    }

    $pasta = __DIR__ . '/uploads/servicos/';
    if (!is_dir($pasta) && !mkdir($pasta, 0755, true)) {
        return false;
    }

    $info = getimagesize($arquivo['tmp_name']);
    $extensoes = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
    $nome = 'serv_' . bin2hex(random_bytes(8)) . '.' . $extensoes[$info[2]];
    if (!move_uploaded_file($arquivo['tmp_name'], $pasta . $nome)) {
        return false; // normalmente: o Apache não tem permissão de escrita em uploads/servicos
    }
    return $nome;
}

// Registra o erro técnico no log do servidor (docker compose logs) e devolve o texto para a tela.
// Em localhost o texto inclui o detalhe do erro, para achar o problema; fora dele fica genérico.
function painelErroParaTela($erro, $contexto) {
    error_log('[NEXORA] ' . $contexto . ': ' . $erro->getMessage());
    $host = $_SERVER['HTTP_HOST'] ?? '';
    $local = (strpos($host, 'localhost') === 0 || strpos($host, '127.0.0.1') === 0);
    return 'Não foi possível concluir agora.' . ($local ? ' Detalhe técnico: ' . $erro->getMessage() : ' Tente novamente.');
}

function servicoRemoverFoto($nome) {
    if (is_string($nome) && preg_match('/^serv_[a-f0-9]{16}\.(jpg|png|webp)$/', $nome)) {
        @unlink(__DIR__ . '/uploads/servicos/' . $nome);
    }
}

// Valida os campos de texto do formulário de serviço.
// Retorna ['erro' => null, 'nome' =>, 'descricao' =>, 'valor' => float, 'tempo' => 'HH:MM:SS']  ou ['erro' => 'texto'].
function servicoValidarCampos($post) {
    $nome = trim($post['nome'] ?? '');
    $descricao = trim($post['descricao'] ?? '');
    $valorTexto = str_replace(',', '.', trim($post['valor'] ?? ''));
    $minutos = (int)($post['duracao'] ?? 0);

    if (mb_strlen($nome) < 2 || mb_strlen($nome) > 100) {
        return ['erro' => 'Informe o nome do serviço (de 2 a 100 caracteres).'];
    }
    if ($descricao === '' || mb_strlen($descricao) > 255) {
        return ['erro' => 'Informe uma descrição de até 255 caracteres.'];
    }
    if (!is_numeric($valorTexto) || (float)$valorTexto <= 0 || (float)$valorTexto > 99999999.99) {
        return ['erro' => 'Informe um valor maior que zero.'];
    }
    if ($minutos < SERVICO_DURACAO_MIN || $minutos > SERVICO_DURACAO_MAX || $minutos % SERVICO_DURACAO_MIN !== 0) {
        return ['erro' => 'Escolha uma duração válida (de 30 em 30 minutos).'];
    }

    return [
        'erro' => null,
        'nome' => $nome,
        'descricao' => $descricao,
        'valor' => round((float)$valorTexto, 2),
        'tempo' => agendaHoraTexto($minutos) . ':00',
    ];
}

function servicoCriar($conexao, $idempresario, $nome, $valor, $descricao, $tempo, $foto) {
    $sql = "INSERT INTO servicos (serv_nome, serv_valor, serv_descricao, serv_tempo, serv_fotos, empresario_idempresario)
            VALUES (?, ?, ?, ?, ?, ?)";
    $comando = mysqli_prepare($conexao, $sql);
    mysqli_stmt_bind_param($comando, 'sdsssi', $nome, $valor, $descricao, $tempo, $foto, $idempresario);
    $funcionou = mysqli_stmt_execute($comando);
    $novoId = $funcionou ? (int)mysqli_stmt_insert_id($comando) : 0;
    mysqli_stmt_close($comando);
    return $funcionou ? ($novoId > 0 ? $novoId : true) : false;
}

// só devolve o serviço se ele for DESSE empresário
function servicoBuscarDoEmpresario($conexao, $idservico, $idempresario) {
    $sql = "SELECT idservicos, serv_nome, serv_valor, serv_descricao, serv_tempo, serv_fotos
            FROM servicos WHERE idservicos = ? AND empresario_idempresario = ?";
    $comando = mysqli_prepare($conexao, $sql);
    mysqli_stmt_bind_param($comando, 'ii', $idservico, $idempresario);
    mysqli_stmt_execute($comando);
    $resultado = mysqli_stmt_get_result($comando);
    $servico = mysqli_fetch_assoc($resultado);
    mysqli_stmt_close($comando);
    return $servico; // array ou null
}

// $foto: nome do arquivo novo, ou null para manter a foto atual
function servicoAtualizar($conexao, $idservico, $idempresario, $nome, $valor, $descricao, $tempo, $foto) {
    if ($foto === null) {
        $sql = "UPDATE servicos SET serv_nome = ?, serv_valor = ?, serv_descricao = ?, serv_tempo = ?
                WHERE idservicos = ? AND empresario_idempresario = ?";
        $comando = mysqli_prepare($conexao, $sql);
        mysqli_stmt_bind_param($comando, 'sdssii', $nome, $valor, $descricao, $tempo, $idservico, $idempresario);
    } else {
        $sql = "UPDATE servicos SET serv_nome = ?, serv_valor = ?, serv_descricao = ?, serv_tempo = ?, serv_fotos = ?
                WHERE idservicos = ? AND empresario_idempresario = ?";
        $comando = mysqli_prepare($conexao, $sql);
        mysqli_stmt_bind_param($comando, 'sdsssii', $nome, $valor, $descricao, $tempo, $foto, $idservico, $idempresario);
    }
    $funcionou = mysqli_stmt_execute($comando);
    mysqli_stmt_close($comando);
    return $funcionou;
}

// No banco, apagar um serviço apaga em cascata os agendamentos dele. Por isso a tela só deixa excluir
// serviços sem nenhum agendamento.
function servicoTemAgendamentos($conexao, $idservico) {
    $comando = mysqli_prepare($conexao, "SELECT COUNT(*) AS total FROM agenda WHERE agend_idservicos = ?");
    mysqli_stmt_bind_param($comando, 'i', $idservico);
    mysqli_stmt_execute($comando);
    $linha = mysqli_fetch_assoc(mysqli_stmt_get_result($comando));
    mysqli_stmt_close($comando);
    return (int)$linha['total'] > 0;
}

function servicoExcluirDoEmpresario($conexao, $idservico, $idempresario) {
    $comando = mysqli_prepare($conexao, "DELETE FROM servicos WHERE idservicos = ? AND empresario_idempresario = ?");
    mysqli_stmt_bind_param($comando, 'ii', $idservico, $idempresario);
    mysqli_stmt_execute($comando);
    $apagou = mysqli_stmt_affected_rows($comando) > 0;
    mysqli_stmt_close($comando);
    return $apagou;
}

// Para o aviso "falta cadastrar..." do painel: ['servicos' => int, 'horarios' => int]
function painelContagens($conexao, $idempresario) {
    $contagens = [];
    foreach (['servicos' => 'servicos', 'horarios' => 'horarios'] as $chave => $tabela) {
        $comando = mysqli_prepare($conexao, "SELECT COUNT(*) AS total FROM $tabela WHERE empresario_idempresario = ?");
        mysqli_stmt_bind_param($comando, 'i', $idempresario);
        mysqli_stmt_execute($comando);
        $linha = mysqli_fetch_assoc(mysqli_stmt_get_result($comando));
        mysqli_stmt_close($comando);
        $contagens[$chave] = (int)$linha['total'];
    }
    return $contagens;
}


// ---------- catálogo e lista de clientes ----------

// Clientes que já agendaram com esse empresário (sem contar agendamentos cancelados).
// Só nome e telefone: é o que o empresário precisa para entrar em contato.
function agendaListarClientesDoEmpresario($conexao, $idempresario) {
    $sql = "SELECT u.idusuarios, u.user_nome, u.user_telefone, u.user_fotos,
                   COUNT(*) AS total, MAX(a.agend_horario) AS mais_recente
            FROM agenda a
            JOIN usuarios u ON u.idusuarios = a.agend_idusuarios
            WHERE a.agend_idempresario = ? AND a.agend_status <> 'cancelado'
            GROUP BY u.idusuarios, u.user_nome, u.user_telefone, u.user_fotos
            ORDER BY mais_recente DESC";
    $comando = mysqli_prepare($conexao, $sql);
    mysqli_stmt_bind_param($comando, 'i', $idempresario);
    mysqli_stmt_execute($comando);
    $resultado = mysqli_stmt_get_result($comando);
    $lista = [];
    while ($linha = mysqli_fetch_assoc($resultado)) {
        $lista[] = $linha;
    }
    mysqli_stmt_close($comando);
    return $lista;
}


//--------------------ANAMNESE (exclusivo do profissional)-----------------------//

function anamneseGarantirTabela($conexao) {
    static $garantida = false;
    if ($garantida) {
        return true;
    }
    try {
        @mysqli_set_charset($conexao, 'utf8mb4');
        $sql = "CREATE TABLE IF NOT EXISTS anamnese (
            idanamnese INT NOT NULL AUTO_INCREMENT,
            empresario_idempresario INT NOT NULL,
            usuarios_idusuarios INT NOT NULL,
            anam_conteudo LONGTEXT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
            anam_criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            anam_atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (idanamnese),
            UNIQUE INDEX uk_anamnese_profissional_cliente (empresario_idempresario, usuarios_idusuarios),
            INDEX fk_anamnese_empresario_idx (empresario_idempresario),
            INDEX fk_anamnese_usuarios_idx (usuarios_idusuarios),
            CONSTRAINT fk_anamnese_empresario
                FOREIGN KEY (empresario_idempresario) REFERENCES empresario (idempresario)
                ON DELETE CASCADE ON UPDATE CASCADE,
            CONSTRAINT fk_anamnese_usuarios
                FOREIGN KEY (usuarios_idusuarios) REFERENCES usuarios (idusuarios)
                ON DELETE CASCADE ON UPDATE CASCADE
        ) ENGINE=InnoDB";
        if (@mysqli_query($conexao, $sql)) {
            $garantida = true;
            return true;
        }
    } catch (Throwable $e) {
        error_log('[NEXORA] anamneseGarantirTabela: ' . $e->getMessage());
    }
    return false;
}

/**
 * Busca os dados básicos de um cliente APENAS se ele possuir agendamento
 * registrado com o profissional informado. Impede acesso a clientes de terceiros.
 */
function anamneseBuscarClienteDoEmpresario($conexao, $idempresario, $idcliente) {
    $idempresario = (int)$idempresario;
    $idcliente = (int)$idcliente;
    if ($idempresario <= 0 || $idcliente <= 0) {
        return null;
    }
    anamneseGarantirTabela($conexao);

    $sql = "SELECT u.idusuarios, u.user_nome, u.user_telefone, u.user_fotos,
                   SUM(CASE WHEN a.agend_status <> 'cancelado' THEN 1 ELSE 0 END) AS total,
                   MAX(a.agend_horario) AS mais_recente
            FROM agenda a
            INNER JOIN usuarios u ON u.idusuarios = a.agend_idusuarios
            WHERE a.agend_idempresario = ?
              AND a.agend_idusuarios = ?
              AND (
                  a.agend_status <> 'cancelado'
                  OR EXISTS (
                      SELECT 1 FROM anamnese an
                      WHERE an.empresario_idempresario = ?
                        AND an.usuarios_idusuarios = u.idusuarios
                  )
              )
            GROUP BY u.idusuarios, u.user_nome, u.user_telefone, u.user_fotos";
    $comando = mysqli_prepare($conexao, $sql);
    if (!$comando) {
        return null;
    }
    mysqli_stmt_bind_param($comando, 'iii', $idempresario, $idcliente, $idempresario);
    mysqli_stmt_execute($comando);
    $resultado = mysqli_stmt_get_result($comando);
    $cliente = $resultado ? mysqli_fetch_assoc($resultado) : null;
    mysqli_stmt_close($comando);
    return $cliente ?: null;
}

/**
 * Retorna a ficha de anamnese ativa vinculada ao par (profissional, cliente), ou null se não existir.
 */
function anamneseBuscarFicha($conexao, $idempresario, $idcliente) {
    $idempresario = (int)$idempresario;
    $idcliente = (int)$idcliente;
    if ($idempresario <= 0 || $idcliente <= 0) {
        return null;
    }
    if (!anamneseGarantirTabela($conexao)) {
        return null;
    }

    $sql = "SELECT idanamnese, empresario_idempresario, usuarios_idusuarios,
                   anam_conteudo, anam_criado_em, anam_atualizado_em
            FROM anamnese
            WHERE empresario_idempresario = ? AND usuarios_idusuarios = ?
            LIMIT 1";
    $comando = mysqli_prepare($conexao, $sql);
    if (!$comando) {
        return null;
    }
    mysqli_stmt_bind_param($comando, 'ii', $idempresario, $idcliente);
    mysqli_stmt_execute($comando);
    $resultado = mysqli_stmt_get_result($comando);
    $ficha = $resultado ? mysqli_fetch_assoc($resultado) : null;
    mysqli_stmt_close($comando);
    return $ficha ?: null;
}

/**
 * Cria ou atualiza a ficha única de anamnese para o par (profissional, cliente).
 * Valida vínculo de agendamento no backend antes de persistir.
 */
function anamneseSalvarFicha($conexao, $idempresario, $idcliente, $conteudo) {
    $idempresario = (int)$idempresario;
    $idcliente = (int)$idcliente;
    if ($idempresario <= 0 || $idcliente <= 0) {
        return ['sucesso' => false, 'mensagem' => 'Dados inválidos.', 'codigo' => 'invalido'];
    }

    $clienteVinculado = anamneseBuscarClienteDoEmpresario($conexao, $idempresario, $idcliente);
    if (!$clienteVinculado) {
        return [
            'sucesso'  => false,
            'mensagem' => 'Acesso negado: você só pode registrar ficha de anamnese para clientes com agendamento registrado com você.',
            'codigo'   => 'sem_vinculo'
        ];
    }

    $textoNormalizado = str_replace(["\r\n", "\r"], "\n", (string)$conteudo);
    if (trim($textoNormalizado) === '') {
        return [
            'sucesso'  => false,
            'mensagem' => 'Escreva as anotações na ficha de anamnese antes de salvar.',
            'codigo'   => 'vazio'
        ];
    }

    if (mb_strlen($textoNormalizado, 'UTF-8') > 100000) {
        return [
            'sucesso'  => false,
            'mensagem' => 'O texto excedeu o limite máximo permitido (100.000 caracteres).',
            'codigo'   => 'tamanho'
        ];
    }

    if (!anamneseGarantirTabela($conexao)) {
        return [
            'sucesso'  => false,
            'mensagem' => 'Não foi possível inicializar o armazenamento da ficha de anamnese.',
            'codigo'   => 'banco'
        ];
    }

    $agora = date('Y-m-d H:i:s');
    $sql = "INSERT INTO anamnese (empresario_idempresario, usuarios_idusuarios, anam_conteudo, anam_criado_em, anam_atualizado_em)
            VALUES (?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                anam_conteudo = VALUES(anam_conteudo),
                anam_atualizado_em = VALUES(anam_atualizado_em)";
    $comando = mysqli_prepare($conexao, $sql);
    if (!$comando) {
        return ['sucesso' => false, 'mensagem' => 'Não foi possível preparar a gravação da ficha.', 'codigo' => 'banco'];
    }
    mysqli_stmt_bind_param($comando, 'iisss', $idempresario, $idcliente, $textoNormalizado, $agora, $agora);
    $funcionou = mysqli_stmt_execute($comando);
    mysqli_stmt_close($comando);

    if (!$funcionou) {
        return ['sucesso' => false, 'mensagem' => 'Não foi possível salvar a ficha agora. Tente novamente.', 'codigo' => 'banco'];
    }

    return ['sucesso' => true, 'mensagem' => 'Ficha de anamnese salva com sucesso!', 'codigo' => 'ok'];
}

/**
 * Retorna um mapa [idusuarios => ['idanamnese' => int, 'anam_atualizado_em' => string]]
 * apenas das fichas pertencentes ao profissional logado.
 */
function anamneseMapaPorEmpresario($conexao, $idempresario) {
    $idempresario = (int)$idempresario;
    if ($idempresario <= 0 || !anamneseGarantirTabela($conexao)) {
        return [];
    }

    $sql = "SELECT usuarios_idusuarios, idanamnese, anam_atualizado_em
            FROM anamnese
            WHERE empresario_idempresario = ?";
    $comando = mysqli_prepare($conexao, $sql);
    if (!$comando) {
        return [];
    }
    mysqli_stmt_bind_param($comando, 'i', $idempresario);
    mysqli_stmt_execute($comando);
    $resultado = mysqli_stmt_get_result($comando);
    $mapa = [];
    if ($resultado) {
        while ($linha = mysqli_fetch_assoc($resultado)) {
            $mapa[(int)$linha['usuarios_idusuarios']] = [
                'idanamnese'         => (int)$linha['idanamnese'],
                'anam_atualizado_em' => $linha['anam_atualizado_em'],
            ];
        }
    }
    mysqli_stmt_close($comando);
    return $mapa;
}


//--------------------SALÕES E EQUIPE-----------------------//

function salaoGarantirEstrutura($conexao) {
    static $garantida = false;
    if ($garantida) {
        return true;
    }
    try {
        @mysqli_set_charset($conexao, 'utf8mb4');

        $sqlTabela = "CREATE TABLE IF NOT EXISTS saloes (
            idsalao INT NOT NULL AUTO_INCREMENT,
            salao_nome VARCHAR(255) NOT NULL,
            salao_nicho VARCHAR(50) NOT NULL DEFAULT 'cabeleireiro',
            salao_cidade VARCHAR(255) NOT NULL,
            salao_descricao VARCHAR(500) NULL,
            salao_codigo VARCHAR(20) NOT NULL,
            dono_idempresario INT NULL,
            salao_criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (idsalao),
            UNIQUE INDEX uk_saloes_codigo (salao_codigo),
            INDEX idx_saloes_dono (dono_idempresario)
        ) ENGINE=InnoDB";
        @mysqli_query($conexao, $sqlTabela);

        $colSalao = @mysqli_query($conexao, "SHOW COLUMNS FROM empresario LIKE 'salao_idsalao'");
        if (!$colSalao || mysqli_num_rows($colSalao) === 0) {
            @mysqli_query($conexao, "ALTER TABLE empresario ADD COLUMN salao_idsalao INT NULL AFTER usuarios_idusuarios");
            @mysqli_query($conexao, "ALTER TABLE empresario ADD INDEX fk_empresario_salao_idx (salao_idsalao)");
        }

        $colPapel = @mysqli_query($conexao, "SHOW COLUMNS FROM empresario LIKE 'empre_papel'");
        if (!$colPapel || mysqli_num_rows($colPapel) === 0) {
            @mysqli_query($conexao, "ALTER TABLE empresario ADD COLUMN empre_papel ENUM('dono','funcionario') NOT NULL DEFAULT 'dono' AFTER salao_idsalao");
        }

        $garantida = true;
        return true;
    } catch (Throwable $e) {
        error_log('[NEXORA] salaoGarantirEstrutura: ' . $e->getMessage());
    }
    return false;
}

function salaoGerarCodigoUnico($conexao) {
    for ($i = 0; $i < 10; $i++) {
        $codigo = 'NX-' . strtoupper(bin2hex(random_bytes(3)));
        $cmd = mysqli_prepare($conexao, "SELECT idsalao FROM saloes WHERE salao_codigo = ? LIMIT 1");
        if ($cmd) {
            mysqli_stmt_bind_param($cmd, 's', $codigo);
            mysqli_stmt_execute($cmd);
            $res = mysqli_stmt_get_result($cmd);
            $existe = $res && mysqli_num_rows($res) > 0;
            mysqli_stmt_close($cmd);
            if (!$existe) {
                return $codigo;
            }
        }
    }
    return 'NX-' . strtoupper(substr(uniqid(), -6));
}

function salaoBuscar($conexao, $idsalao) {
    $idsalao = (int)$idsalao;
    if ($idsalao <= 0 || !salaoGarantirEstrutura($conexao)) {
        return null;
    }

    $sql = "SELECT sl.*,
                   du.idusuarios AS dono_usuario_id,
                   du.user_nome AS dono_nome,
                   du.user_fotos AS dono_foto,
                   de.empre_tipo AS dono_especialidade,
                   (SELECT COUNT(*) FROM empresario em WHERE em.salao_idsalao = sl.idsalao) AS total_profissionais
            FROM saloes sl
            LEFT JOIN empresario de ON de.idempresario = sl.dono_idempresario
            LEFT JOIN usuarios du ON du.idusuarios = de.usuarios_idusuarios
            WHERE sl.idsalao = ?
            LIMIT 1";
    $cmd = mysqli_prepare($conexao, $sql);
    if (!$cmd) {
        return null;
    }
    mysqli_stmt_bind_param($cmd, 'i', $idsalao);
    mysqli_stmt_execute($cmd);
    $res = mysqli_stmt_get_result($cmd);
    $salao = $res ? mysqli_fetch_assoc($res) : null;
    mysqli_stmt_close($cmd);
    return $salao ?: null;
}

function salaoBuscarPorCodigo($conexao, $codigo) {
    if (!salaoGarantirEstrutura($conexao)) {
        return null;
    }
    $codigo = strtoupper(trim((string)$codigo));
    if ($codigo === '') {
        return null;
    }

    $cmd = mysqli_prepare($conexao, "SELECT * FROM saloes WHERE UPPER(salao_codigo) = ? LIMIT 1");
    if (!$cmd) {
        return null;
    }
    mysqli_stmt_bind_param($cmd, 's', $codigo);
    mysqli_stmt_execute($cmd);
    $res = mysqli_stmt_get_result($cmd);
    $salao = $res ? mysqli_fetch_assoc($res) : null;
    mysqli_stmt_close($cmd);
    return $salao ?: null;
}

function salaoListar($conexao, $cidade = '', $nicho = '', $busca = '') {
    if (!salaoGarantirEstrutura($conexao)) {
        return [];
    }
    $cidade = trim((string)$cidade);
    $nicho = trim((string)$nicho);
    $busca = trim((string)$busca);

    $sql = "SELECT sl.*,
                   du.user_nome AS dono_nome,
                   du.user_fotos AS dono_foto,
                   (SELECT COUNT(*) FROM empresario em WHERE em.salao_idsalao = sl.idsalao) AS total_profissionais
            FROM saloes sl
            LEFT JOIN empresario de ON de.idempresario = sl.dono_idempresario
            LEFT JOIN usuarios du ON du.idusuarios = de.usuarios_idusuarios";

    $condicoes = [];
    $tipos = '';
    $valores = [];

    if ($cidade !== '') {
        $padraoCidade = '%' . addcslashes($cidade, '%_\\') . '%';
        $condicoes[] = "sl.salao_cidade LIKE ?";
        $tipos .= 's';
        $valores[] = $padraoCidade;
    }

    if ($busca !== '') {
        $padraoBusca = '%' . addcslashes($busca, '%_\\') . '%';
        $condicoes[] = "(sl.salao_nome LIKE ? OR du.user_nome LIKE ? OR EXISTS (
                            SELECT 1 FROM empresario em2
                            JOIN usuarios u2 ON u2.idusuarios = em2.usuarios_idusuarios
                            WHERE em2.salao_idsalao = sl.idsalao AND u2.user_nome LIKE ?
                        ))";
        $tipos .= 'sss';
        $valores[] = $padraoBusca;
        $valores[] = $padraoBusca;
        $valores[] = $padraoBusca;
    }

    if ($condicoes) {
        $sql .= " WHERE " . implode(' AND ', $condicoes);
    }
    $sql .= " ORDER BY sl.salao_nome ASC";

    $cmd = mysqli_prepare($conexao, $sql);
    if (!$cmd) {
        return [];
    }
    if ($tipos !== '') {
        mysqli_stmt_bind_param($cmd, $tipos, ...$valores);
    }
    mysqli_stmt_execute($cmd);
    $res = mysqli_stmt_get_result($cmd);
    $lista = [];
    while ($linha = mysqli_fetch_assoc($res)) {
        if ($nicho !== '') {
            $nichoEsperado = agendaNormalizarNicho($nicho);
            if (agendaNormalizarNicho($linha['salao_nicho'] ?? '') !== $nichoEsperado) {
                continue;
            }
        }
        $lista[] = $linha;
    }
    mysqli_stmt_close($cmd);
    return $lista;
}

function salaoListarMembros($conexao, $idsalao, $incluirServicos = false) {
    $idsalao = (int)$idsalao;
    if ($idsalao <= 0 || !salaoGarantirEstrutura($conexao)) {
        return [];
    }

    $sql = "SELECT e.*, u.user_nome, u.user_email, u.user_telefone, u.user_fotos,
                   (SELECT COUNT(*) FROM servicos sv WHERE sv.empresario_idempresario = e.idempresario) AS total_servicos
            FROM empresario e
            JOIN usuarios u ON u.idusuarios = e.usuarios_idusuarios
            WHERE e.salao_idsalao = ?
            ORDER BY FIELD(e.empre_papel, 'dono', 'funcionario'), u.user_nome ASC";
    $cmd = mysqli_prepare($conexao, $sql);
    if (!$cmd) {
        return [];
    }
    mysqli_stmt_bind_param($cmd, 'i', $idsalao);
    mysqli_stmt_execute($cmd);
    $res = mysqli_stmt_get_result($cmd);
    $membros = [];
    while ($linha = mysqli_fetch_assoc($res)) {
        if ($incluirServicos) {
            $linha['servicos'] = agendaServicosDoProfissional($conexao, (int)$linha['idempresario']);
        }
        $membros[] = $linha;
    }
    mysqli_stmt_close($cmd);
    return $membros;
}

function salaoCriarComDono($conexao, $idUsuario, $salaoNome, $nicho, $cidade, $tipo = null, $descricao = '') {
    $idUsuario = (int)$idUsuario;
    $salaoNome = trim((string)$salaoNome);
    $cidade = trim((string)$cidade);
    $descricao = trim((string)$descricao);
    $nichoNorm = agendaNormalizarNicho($nicho);
    if ($nichoNorm === 'neutro') {
        $nichoNorm = 'cabeleireiro';
    }
    $nichos = agendaListarNichos();
    $tipoFinal = trim((string)$tipo);
    if ($tipoFinal === '') {
        $tipoFinal = $nichos[$nichoNorm]['nome'] ?? 'Cabeleireiro';
    }

    if ($idUsuario <= 0 || $salaoNome === '' || $cidade === '') {
        return ['sucesso' => false, 'mensagem' => 'Preencha o nome do salão e a cidade de atendimento.'];
    }

    if (!salaoGarantirEstrutura($conexao)) {
        return ['sucesso' => false, 'mensagem' => 'Não foi possível preparar a estrutura de salões.'];
    }

    $idEmpresarioExistente = agendaIdEmpresarioDoUsuario($conexao, $idUsuario);
    if ($idEmpresarioExistente !== null) {
        $profExistente = agendaBuscarProfissional($conexao, $idEmpresarioExistente);
        if (!empty($profExistente['salao_idsalao'])) {
            return ['sucesso' => false, 'mensagem' => 'Você já está vinculado a um salão.'];
        }
    }

    try {
        mysqli_begin_transaction($conexao);
        $codigo = salaoGerarCodigoUnico($conexao);

        $sqlSalao = "INSERT INTO saloes (salao_nome, salao_nicho, salao_cidade, salao_descricao, salao_codigo)
                     VALUES (?, ?, ?, ?, ?)";
        $cmdSalao = mysqli_prepare($conexao, $sqlSalao);
        mysqli_stmt_bind_param($cmdSalao, 'sssss', $salaoNome, $nichoNorm, $cidade, $descricao, $codigo);
        mysqli_stmt_execute($cmdSalao);
        $idsalao = mysqli_stmt_insert_id($cmdSalao);
        mysqli_stmt_close($cmdSalao);

        if ($idEmpresarioExistente !== null) {
            $sqlEmp = "UPDATE empresario
                       SET salao_idsalao = ?, empre_papel = 'dono', empre_tipo = ?, empre_nicho = ?, empre_cidade = ?
                       WHERE idempresario = ?";
            $cmdEmp = mysqli_prepare($conexao, $sqlEmp);
            mysqli_stmt_bind_param($cmdEmp, 'isssi', $idsalao, $tipoFinal, $nichoNorm, $cidade, $idEmpresarioExistente);
            mysqli_stmt_execute($cmdEmp);
            mysqli_stmt_close($cmdEmp);
            $idempresario = $idEmpresarioExistente;
        } else {
            agendaColunaNichoExiste($conexao);
            $diasTrab = 'A definir';
            $sqlEmp = "INSERT INTO empresario (usuarios_idusuarios, salao_idsalao, empre_papel, empre_tipo, empre_nicho, empre_dias_trab, empre_cidade)
                       VALUES (?, ?, 'dono', ?, ?, ?, ?)";
            $cmdEmp = mysqli_prepare($conexao, $sqlEmp);
            mysqli_stmt_bind_param($cmdEmp, 'iissss', $idUsuario, $idsalao, $tipoFinal, $nichoNorm, $diasTrab, $cidade);
            mysqli_stmt_execute($cmdEmp);
            $idempresario = mysqli_stmt_insert_id($cmdEmp);
            mysqli_stmt_close($cmdEmp);
        }

        $cmdDono = mysqli_prepare($conexao, "UPDATE saloes SET dono_idempresario = ? WHERE idsalao = ?");
        mysqli_stmt_bind_param($cmdDono, 'ii', $idempresario, $idsalao);
        mysqli_stmt_execute($cmdDono);
        mysqli_stmt_close($cmdDono);

        mysqli_commit($conexao);
        return ['sucesso' => true, 'mensagem' => 'Salão cadastrado com sucesso!', 'idsalao' => (int)$idsalao, 'idempresario' => (int)$idempresario];
    } catch (Throwable $e) {
        mysqli_rollback($conexao);
        error_log('[NEXORA] salaoCriarComDono: ' . $e->getMessage());
        return ['sucesso' => false, 'mensagem' => 'Erro ao cadastrar o salão. Tente novamente.'];
    }
}

function salaoEntrarComoFuncionarioPorCodigo($conexao, $idUsuario, $codigoSalao, $especialidade = '') {
    $idUsuario = (int)$idUsuario;
    $especialidade = trim((string)$especialidade);

    if ($idUsuario <= 0 || trim((string)$codigoSalao) === '') {
        return ['sucesso' => false, 'mensagem' => 'Informe o código de convite do salão.'];
    }

    $salao = salaoBuscarPorCodigo($conexao, $codigoSalao);
    if (!$salao) {
        return ['sucesso' => false, 'mensagem' => 'Código do salão não encontrado. Verifique com o proprietário.'];
    }

    $idEmpExistente = agendaIdEmpresarioDoUsuario($conexao, $idUsuario);
    if ($idEmpExistente !== null) {
        $profExistente = agendaBuscarProfissional($conexao, $idEmpExistente);
        if (!empty($profExistente['salao_idsalao'])) {
            return ['sucesso' => false, 'mensagem' => 'Sua conta profissional já faz parte de um salão.'];
        }
    }

    $nichoNorm = agendaNormalizarNicho($salao['salao_nicho'] ?? 'cabeleireiro');
    if ($nichoNorm === 'neutro') {
        $nichoNorm = 'cabeleireiro';
    }
    $nichos = agendaListarNichos();
    $tipoFinal = $especialidade !== '' ? $especialidade : ($nichos[$nichoNorm]['nome'] ?? 'Cabeleireiro');
    $cidade = $salao['salao_cidade'];
    $idsalao = (int)$salao['idsalao'];

    try {
        if ($idEmpExistente !== null) {
            $sql = "UPDATE empresario
                    SET salao_idsalao = ?, empre_papel = 'funcionario', empre_tipo = ?, empre_nicho = ?, empre_cidade = ?
                    WHERE idempresario = ?";
            $cmd = mysqli_prepare($conexao, $sql);
            mysqli_stmt_bind_param($cmd, 'isssi', $idsalao, $tipoFinal, $nichoNorm, $cidade, $idEmpExistente);
            mysqli_stmt_execute($cmd);
            mysqli_stmt_close($cmd);
            $idempresario = $idEmpExistente;
        } else {
            agendaColunaNichoExiste($conexao);
            $diasTrab = 'A definir';
            $sql = "INSERT INTO empresario (usuarios_idusuarios, salao_idsalao, empre_papel, empre_tipo, empre_nicho, empre_dias_trab, empre_cidade)
                    VALUES (?, ?, 'funcionario', ?, ?, ?, ?)";
            $cmd = mysqli_prepare($conexao, $sql);
            mysqli_stmt_bind_param($cmd, 'iissss', $idUsuario, $idsalao, $tipoFinal, $nichoNorm, $diasTrab, $cidade);
            mysqli_stmt_execute($cmd);
            $idempresario = mysqli_stmt_insert_id($cmd);
            mysqli_stmt_close($cmd);
        }

        return [
            'sucesso'      => true,
            'mensagem'     => 'Você agora faz parte da equipe do salão ' . $salao['salao_nome'] . '!',
            'idsalao'      => $idsalao,
            'idempresario' => (int)$idempresario,
        ];
    } catch (Throwable $e) {
        error_log('[NEXORA] salaoEntrarComoFuncionarioPorCodigo: ' . $e->getMessage());
        return ['sucesso' => false, 'mensagem' => 'Não foi possível vincular sua conta ao salão agora.'];
    }
}

function salaoUsuarioEhDono($conexao, $idsalao, $idempresario) {
    $salao = salaoBuscar($conexao, (int)$idsalao);
    return $salao && (int)$salao['dono_idempresario'] === (int)$idempresario;
}

function salaoAtualizarDados($conexao, $idsalao, $donoIdEmpresario, $nome, $nicho, $cidade, $descricao) {
    $idsalao = (int)$idsalao;
    $donoIdEmpresario = (int)$donoIdEmpresario;
    $nome = trim((string)$nome);
    $cidade = trim((string)$cidade);
    $descricao = trim((string)$descricao);
    $nichoNorm = agendaNormalizarNicho($nicho);
    if ($nichoNorm === 'neutro') {
        $nichoNorm = 'cabeleireiro';
    }

    if (!salaoUsuarioEhDono($conexao, $idsalao, $donoIdEmpresario)) {
        return ['sucesso' => false, 'mensagem' => 'Apenas o proprietário pode editar os dados do salão.'];
    }
    if (mb_strlen($nome, 'UTF-8') < 2 || mb_strlen($nome, 'UTF-8') > 120) {
        return ['sucesso' => false, 'mensagem' => 'Informe um nome válido para o salão (2 a 120 caracteres).'];
    }
    if ($cidade === '' || mb_strlen($cidade, 'UTF-8') > 120) {
        return ['sucesso' => false, 'mensagem' => 'Informe a cidade de atendimento do salão.'];
    }
    if (mb_strlen($descricao, 'UTF-8') > 500) {
        return ['sucesso' => false, 'mensagem' => 'A descrição deve ter no máximo 500 caracteres.'];
    }

    try {
        mysqli_begin_transaction($conexao);

        $cmd = mysqli_prepare($conexao, "UPDATE saloes SET salao_nome = ?, salao_nicho = ?, salao_cidade = ?, salao_descricao = ? WHERE idsalao = ?");
        mysqli_stmt_bind_param($cmd, 'ssssi', $nome, $nichoNorm, $cidade, $descricao, $idsalao);
        mysqli_stmt_execute($cmd);
        mysqli_stmt_close($cmd);

        $cmdMembros = mysqli_prepare($conexao, "UPDATE empresario SET empre_nicho = ?, empre_cidade = ? WHERE salao_idsalao = ?");
        mysqli_stmt_bind_param($cmdMembros, 'ssi', $nichoNorm, $cidade, $idsalao);
        mysqli_stmt_execute($cmdMembros);
        mysqli_stmt_close($cmdMembros);

        mysqli_commit($conexao);
        return ['sucesso' => true, 'mensagem' => 'Informações do salão atualizadas com sucesso!'];
    } catch (Throwable $e) {
        mysqli_rollback($conexao);
        error_log('[NEXORA] salaoAtualizarDados: ' . $e->getMessage());
        return ['sucesso' => false, 'mensagem' => 'Erro ao atualizar os dados do salão.'];
    }
}

function salaoRegenerarCodigo($conexao, $idsalao, $donoIdEmpresario) {
    $idsalao = (int)$idsalao;
    if (!salaoUsuarioEhDono($conexao, $idsalao, $donoIdEmpresario)) {
        return ['sucesso' => false, 'mensagem' => 'Apenas o proprietário pode gerar um novo código.'];
    }
    $novoCodigo = salaoGerarCodigoUnico($conexao);
    $cmd = mysqli_prepare($conexao, "UPDATE saloes SET salao_codigo = ? WHERE idsalao = ?");
    mysqli_stmt_bind_param($cmd, 'si', $novoCodigo, $idsalao);
    $ok = mysqli_stmt_execute($cmd);
    mysqli_stmt_close($cmd);
    return $ok
        ? ['sucesso' => true, 'mensagem' => 'Novo código de convite gerado: ' . $novoCodigo]
        : ['sucesso' => false, 'mensagem' => 'Não foi possível gerar um novo código agora.'];
}

function salaoAdicionarFuncionarioPorEmail($conexao, $idsalao, $donoIdEmpresario, $email, $especialidade = '') {
    $idsalao = (int)$idsalao;
    $email = trim((string)$email);
    $especialidade = trim((string)$especialidade);

    if (!salaoUsuarioEhDono($conexao, $idsalao, $donoIdEmpresario)) {
        return ['sucesso' => false, 'mensagem' => 'Apenas o proprietário pode adicionar funcionários.'];
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return ['sucesso' => false, 'mensagem' => 'Informe um e-mail válido.'];
    }

    $salao = salaoBuscar($conexao, $idsalao);
    $cmdUser = mysqli_prepare($conexao, "SELECT idusuarios, user_nome FROM usuarios WHERE user_email = ? LIMIT 1");
    mysqli_stmt_bind_param($cmdUser, 's', $email);
    mysqli_stmt_execute($cmdUser);
    $resUser = mysqli_stmt_get_result($cmdUser);
    $usuario = $resUser ? mysqli_fetch_assoc($resUser) : null;
    mysqli_stmt_close($cmdUser);

    if (!$usuario) {
        return ['sucesso' => false, 'mensagem' => 'Nenhuma conta encontrada com esse e-mail. Use a opção de cadastrar novo funcionário ou envie o código do salão.'];
    }

    $idUser = (int)$usuario['idusuarios'];
    $idEmpExistente = agendaIdEmpresarioDoUsuario($conexao, $idUser);
    $nichoNorm = agendaNormalizarNicho($salao['salao_nicho'] ?? 'cabeleireiro');
    if ($nichoNorm === 'neutro') {
        $nichoNorm = 'cabeleireiro';
    }
    $nichos = agendaListarNichos();
    $tipoFinal = $especialidade !== '' ? $especialidade : ($nichos[$nichoNorm]['nome'] ?? 'Cabeleireiro');
    $cidade = $salao['salao_cidade'];

    if ($idEmpExistente !== null) {
        $profExistente = agendaBuscarProfissional($conexao, $idEmpExistente);
        if ((int)($profExistente['salao_idsalao'] ?? 0) === $idsalao) {
            return ['sucesso' => false, 'mensagem' => $usuario['user_nome'] . ' já faz parte da equipe deste salão.'];
        }
        if (!empty($profExistente['salao_idsalao'])) {
            return ['sucesso' => false, 'mensagem' => 'Este profissional já pertence a outro salão cadastrado.'];
        }

        $sqlUpd = "UPDATE empresario
                   SET salao_idsalao = ?, empre_papel = 'funcionario', empre_tipo = ?, empre_nicho = ?, empre_cidade = ?
                   WHERE idempresario = ?";
        $cmdUpd = mysqli_prepare($conexao, $sqlUpd);
        mysqli_stmt_bind_param($cmdUpd, 'isssi', $idsalao, $tipoFinal, $nichoNorm, $cidade, $idEmpExistente);
        $ok = mysqli_stmt_execute($cmdUpd);
        mysqli_stmt_close($cmdUpd);
        return $ok
            ? ['sucesso' => true, 'mensagem' => $usuario['user_nome'] . ' foi adicionado(a) como funcionário(a) do salão!']
            : ['sucesso' => false, 'mensagem' => 'Não foi possível vincular o funcionário agora.'];
    }

    agendaColunaNichoExiste($conexao);
    $diasTrab = 'A definir';
    $sqlIns = "INSERT INTO empresario (usuarios_idusuarios, salao_idsalao, empre_papel, empre_tipo, empre_nicho, empre_dias_trab, empre_cidade)
               VALUES (?, ?, 'funcionario', ?, ?, ?, ?)";
    $cmdIns = mysqli_prepare($conexao, $sqlIns);
    mysqli_stmt_bind_param($cmdIns, 'iissss', $idUser, $idsalao, $tipoFinal, $nichoNorm, $diasTrab, $cidade);
    $ok = mysqli_stmt_execute($cmdIns);
    mysqli_stmt_close($cmdIns);

    return $ok
        ? ['sucesso' => true, 'mensagem' => $usuario['user_nome'] . ' foi adicionado(a) como funcionário(a) do salão!']
        : ['sucesso' => false, 'mensagem' => 'Não foi possível adicionar o funcionário agora.'];
}

function salaoCadastrarNovoFuncionario($conexao, $idsalao, $donoIdEmpresario, $nome, $email, $telefone, $senhaPura, $especialidade = '') {
    $idsalao = (int)$idsalao;
    $nome = trim((string)$nome);
    $email = trim((string)$email);
    $telefone = trim((string)$telefone);
    $senhaPura = (string)$senhaPura;
    $especialidade = trim((string)$especialidade);

    if (!salaoUsuarioEhDono($conexao, $idsalao, $donoIdEmpresario)) {
        return ['sucesso' => false, 'mensagem' => 'Apenas o proprietário pode cadastrar funcionários.'];
    }
    if ($nome === '' || $email === '' || $telefone === '' || $senhaPura === '') {
        return ['sucesso' => false, 'mensagem' => 'Preencha nome, e-mail, telefone e senha do funcionário.'];
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return ['sucesso' => false, 'mensagem' => 'Informe um e-mail válido para o funcionário.'];
    }
    if (strlen($senhaPura) < 8 || !preg_match('/[0-9]/', $senhaPura) || !preg_match('/[A-Z]/', $senhaPura)) {
        return ['sucesso' => false, 'mensagem' => 'A senha do funcionário precisa ter 8+ caracteres, 1 número e 1 letra maiúscula.'];
    }

    $salao = salaoBuscar($conexao, $idsalao);
    $nichoNorm = agendaNormalizarNicho($salao['salao_nicho'] ?? 'cabeleireiro');
    if ($nichoNorm === 'neutro') {
        $nichoNorm = 'cabeleireiro';
    }
    $nichos = agendaListarNichos();
    $tipoFinal = $especialidade !== '' ? $especialidade : ($nichos[$nichoNorm]['nome'] ?? 'Cabeleireiro');
    $cidade = $salao['salao_cidade'];
    $senhaHash = password_hash($senhaPura, PASSWORD_DEFAULT);

    try {
        mysqli_begin_transaction($conexao);
        @mysqli_query($conexao, "ALTER TABLE usuarios MODIFY COLUMN user_telefone VARCHAR(20) NULL");

        $fotoNull = null;
        $cmdUser = mysqli_prepare($conexao, "INSERT INTO usuarios (user_nome, user_email, user_senha, user_telefone, user_fotos) VALUES (?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($cmdUser, 'sssss', $nome, $email, $senhaHash, $telefone, $fotoNull);
        mysqli_stmt_execute($cmdUser);
        $idNovoUser = mysqli_stmt_insert_id($cmdUser);
        mysqli_stmt_close($cmdUser);

        agendaColunaNichoExiste($conexao);
        $diasTrab = 'A definir';
        $cmdEmp = mysqli_prepare($conexao, "INSERT INTO empresario (usuarios_idusuarios, salao_idsalao, empre_papel, empre_tipo, empre_nicho, empre_dias_trab, empre_cidade)
                                            VALUES (?, ?, 'funcionario', ?, ?, ?, ?)");
        mysqli_stmt_bind_param($cmdEmp, 'iissss', $idNovoUser, $idsalao, $tipoFinal, $nichoNorm, $diasTrab, $cidade);
        mysqli_stmt_execute($cmdEmp);
        mysqli_stmt_close($cmdEmp);

        mysqli_commit($conexao);
        return ['sucesso' => true, 'mensagem' => 'Funcionário ' . $nome . ' cadastrado! Ele já pode fazer login, configurar os horários e moldar os próprios serviços.'];
    } catch (mysqli_sql_exception $e) {
        mysqli_rollback($conexao);
        if ((int)$e->getCode() === 1062) {
            return ['sucesso' => false, 'mensagem' => 'Já existe uma conta cadastrada com este e-mail. Use a aba "Vincular conta existente".'];
        }
        error_log('[NEXORA] salaoCadastrarNovoFuncionario: ' . $e->getMessage());
        return ['sucesso' => false, 'mensagem' => 'Erro ao cadastrar o funcionário.'];
    } catch (Throwable $e) {
        mysqli_rollback($conexao);
        error_log('[NEXORA] salaoCadastrarNovoFuncionario: ' . $e->getMessage());
        return ['sucesso' => false, 'mensagem' => 'Erro ao cadastrar o funcionário.'];
    }
}

function salaoRemoverFuncionario($conexao, $idsalao, $donoIdEmpresario, $idEmpresarioRemover) {
    $idsalao = (int)$idsalao;
    $donoIdEmpresario = (int)$donoIdEmpresario;
    $idEmpresarioRemover = (int)$idEmpresarioRemover;

    if (!salaoUsuarioEhDono($conexao, $idsalao, $donoIdEmpresario)) {
        return ['sucesso' => false, 'mensagem' => 'Apenas o proprietário pode remover funcionários do salão.'];
    }
    if ($idEmpresarioRemover <= 0 || $idEmpresarioRemover === $donoIdEmpresario) {
        return ['sucesso' => false, 'mensagem' => 'Não é possível remover o proprietário do salão.'];
    }

    $cmd = mysqli_prepare($conexao, "UPDATE empresario SET salao_idsalao = NULL, empre_papel = 'dono' WHERE idempresario = ? AND salao_idsalao = ?");
    mysqli_stmt_bind_param($cmd, 'ii', $idEmpresarioRemover, $idsalao);
    mysqli_stmt_execute($cmd);
    $afetou = mysqli_stmt_affected_rows($cmd) > 0;
    mysqli_stmt_close($cmd);

    return $afetou
        ? ['sucesso' => true, 'mensagem' => 'Funcionário desvinculado do salão.']
        : ['sucesso' => false, 'mensagem' => 'Funcionário não encontrado neste salão.'];
}

function salaoAtualizarEspecialidadeMembro($conexao, $idempresario, $especialidade) {
    $idempresario = (int)$idempresario;
    $especialidade = trim((string)$especialidade);
    if ($idempresario <= 0 || mb_strlen($especialidade, 'UTF-8') < 2 || mb_strlen($especialidade, 'UTF-8') > 120) {
        return ['sucesso' => false, 'mensagem' => 'Informe uma especialidade ou função válida (2 a 120 caracteres).'];
    }
    $cmd = mysqli_prepare($conexao, "UPDATE empresario SET empre_tipo = ? WHERE idempresario = ?");
    mysqli_stmt_bind_param($cmd, 'si', $especialidade, $idempresario);
    $ok = mysqli_stmt_execute($cmd);
    mysqli_stmt_close($cmd);
    return $ok
        ? ['sucesso' => true, 'mensagem' => 'Especialidade atualizada!']
        : ['sucesso' => false, 'mensagem' => 'Não foi possível atualizar agora.'];
}


//--------------------LOGIN-----------------------//
// ⡤⠒⢤⡀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⢀⡤⠒⢤
//⢣⡀⠀⠉⠲⢤⣀⡀⠀⠀⠀⠀⠀⠀⢀⣀⡤⠖⠉⠀⢀⡜
//⢸⡉⠒⠄⠀⠀⠀⢉⡙⢢⠀⠀⡔⢋⡉⠀⠀⠀⠠⠒⢉⡇
  //⠉⢖⠒⠀⠀⠀⣇⠀⣸⠀⠀⣇⠀⣸⠀⠀⠀⠒⡲⠉⠀
    //⠉⠙⠫⠤⠚⠉⠀⠀⠀⠀⠉⠓⠤⠝⠋⠉ 

//--------------------LOGIN-----------------------//

function verificartlogin(){
    return isset($_SESSION['usuario']);
}

function verificaradmin(){
    return (isset($_SESSION['tipo']) && $_SESSION['tipo'] == 'admin');
}

function verificarusuario(){
    return (isset($_SESSION['tipo']) && $_SESSION['tipo'] == 'usuario');
}

function logout(){
    session_destroy();
}

    //function login($conexao, $email, $senha) {
    //    $sql = "SELECT * FROM mydb.usuarios WHERE user_email = ? AND user_senha = ?";
    //    $stmt = $conexao ->prepare($sql);
    //    $stmt->bind_param("ss", $email, $senha);
    //    $stmt->execute();
//
    //    $resultado = $stmt->get_result();
    //    if ($resultado->num_rows > 0) {
    //        $usuario = $resultado->fetch_assoc();
    //        $_SESSION['usuario'] = $usuario['user_nome'];
    //        $_SESSION['id'] = $usuario['idusuarios'];
    //        return true;
    //    } 
    //        return false;
    //    }

    function login($conexao, $email, $senha) {
    $sql = "SELECT * FROM mydb.usuarios WHERE user_email = ?";
    $stmt = $conexao->prepare($sql);
    $stmt->bind_param("s", $email);
    $stmt->execute();

    $resultado = $stmt->get_result();

    if ($resultado->num_rows > 0) {
        $usuario = $resultado->fetch_assoc();                 //encontrar algum user com o email colocado

        if (password_verify($senha, $usuario['user_senha'])) {            //comparar a senha com o hash para permitir o login com a senha
            $_SESSION['usuario'] = $usuario['user_nome'];
            $_SESSION['id'] = $usuario['idusuarios'];
            return true;
        }
    }

    return false;
}

//--------------------IMAGEM-----------------------//
// ⡤⠒⢤⡀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⢀⡤⠒⢤
//⢣⡀⠀⠉⠲⢤⣀⡀⠀⠀⠀⠀⠀⠀⢀⣀⡤⠖⠉⠀⢀⡜
//⢸⡉⠒⠄⠀⠀⠀⢉⡙⢢⠀⠀⡔⢋⡉⠀⠀⠀⠠⠒⢉⡇
  //⠉⢖⠒⠀⠀⠀⣇⠀⣸⠀⠀⣇⠀⣸⠀⠀⠀⠒⡲⠉⠀
    //⠉⠙⠫⠤⠚⠉⠀⠀⠀⠀⠉⠓⠤⠝⠋⠉ 

//--------------------IMAGEM-----------------------//

        function uploadImg ($arquivo){
        $diretorio = '../imagens/';
        $extensao = strtolower(pathinfo($arquivo['name'], PATHINFO_EXTENSION));
        $permitidas = ['jpg', 'jpeg', 'png'];

        if(!in_array($extensao, $permitidas)){ 
            return false;
        }

        if($arquivo['size']> 1024 * 1024 * 2){ // permite até 2MB
            return false;
        }

        $nomeArquivo = uniqid() . "_" . $arquivo['name'];
        $caminho = $diretorio . $nomeArquivo;

        if (move_uploaded_file($arquivo['tmp_name'], $caminho)){
            return $caminho;
        }

        return false;
    }






//--------------------comentarios-----------------------//
// ⡤⠒⢤⡀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⢀⡤⠒⢤
//⢣⡀⠀⠉⠲⢤⣀⡀⠀⠀⠀⠀⠀⠀⢀⣀⡤⠖⠉⠀⢀⡜
//⢸⡉⠒⠄⠀⠀⠀⢉⡙⢢⠀⠀⡔⢋⡉⠀⠀⠀⠠⠒⢉⡇
  //⠉⢖⠒⠀⠀⠀⣇⠀⣸⠀⠀⣇⠀⣸⠀⠀⠀⠒⡲⠉⠀
    //⠉⠙⠫⠤⠚⠉⠀⠀⠀⠀⠉⠓⠤⠝⠋⠉ 

//--------------------comentarios-----------------------//

/**
 * Salva um novo comentário/avaliação.
 * Suporta assinaturas flexíveis para compatibilidade:
 * salvarcomentarios($conexao, $texto, $idusuario, $estrela = 5)
 */
function salvarcomentarios($conexao, $coment_texto, $coment_idusuarios, $comentarios_estrela = 5) {
    // Compatibilidade caso parâmetros tenham sido invertidos
    if ($coment_idusuarios <= 5 && is_numeric($comentarios_estrela) && (int)$comentarios_estrela > 5) {
        $temp = $coment_idusuarios;
        $coment_idusuarios = (int)$comentarios_estrela;
        $comentarios_estrela = $temp;
    }

    $coment_texto = trim((string)$coment_texto);
    $idusuario = (int)$coment_idusuarios;
    $estrela = (int)$comentarios_estrela;

    if ($coment_texto === '' || $idusuario <= 0) {
        return false;
    }

    if ($estrela < 1) $estrela = 1;
    if ($estrela > 5) $estrela = 5;

    $sql = "INSERT INTO comentarios (coment_texto, coment_idusuarios, comentarios_estrela) VALUES (?, ?, ?)";
    $comando = mysqli_prepare($conexao, $sql);
    if (!$comando) {
        return false;
    }
    mysqli_stmt_bind_param($comando, 'sii', $coment_texto, $idusuario, $estrela);
    $funcionou = mysqli_stmt_execute($comando);
    mysqli_stmt_close($comando);
    return $funcionou;
}

/**
 * Lista comentários cadastrados com os dados do usuário autor.
 */
function listarcomentarios($conexao, $limite = null) {
    $sql = "SELECT c.idcomentarios, c.coment_texto, c.coment_idusuarios, c.comentarios_estrela,
                   u.user_nome, u.user_fotos, u.user_email
            FROM comentarios c
            INNER JOIN usuarios u ON c.coment_idusuarios = u.idusuarios
            ORDER BY c.idcomentarios DESC";

    if ($limite !== null && (int)$limite > 0) {
        $sql .= " LIMIT " . (int)$limite;
    }

    $comando = mysqli_prepare($conexao, $sql);
    if (!$comando) {
        return [];
    }
    mysqli_stmt_execute($comando);
    $resultado = mysqli_stmt_get_result($comando);
    $lista_comentarios = [];
    if ($resultado) {
        while ($comentarios = mysqli_fetch_assoc($resultado)) {
            $lista_comentarios[] = $comentarios;
        }
    }
    mysqli_stmt_close($comando);
    return $lista_comentarios;
}

/**
 * Deleta comentário por ID, opcionalmente validando se pertence ao usuário logado.
 */
function deletarcomentarios($conexao, $idcomentarios, $idUsuarioLogado = null) {
    $idcomentarios = (int)$idcomentarios;
    if ($idcomentarios <= 0) {
        return false;
    }

    if ($idUsuarioLogado !== null && (int)$idUsuarioLogado > 0) {
        $sql = "DELETE FROM comentarios WHERE idcomentarios = ? AND coment_idusuarios = ?";
        $comando = mysqli_prepare($conexao, $sql);
        if (!$comando) return false;
        $idUser = (int)$idUsuarioLogado;
        mysqli_stmt_bind_param($comando, 'ii', $idcomentarios, $idUser);
    } else {
        $sql = "DELETE FROM comentarios WHERE idcomentarios = ?";
        $comando = mysqli_prepare($conexao, $sql);
        if (!$comando) return false;
        mysqli_stmt_bind_param($comando, 'i', $idcomentarios);
    }

    $funcionou = mysqli_stmt_execute($comando);
    mysqli_stmt_close($comando);
    return $funcionou;
}

/**
 * Atualiza um comentário existente.
 */
function editarcomentarios($conexao, $coment_texto, $comentarios_estrela, $idcomentarios, $coment_idusuarios = null) {
    $coment_texto = trim((string)$coment_texto);
    $estrela = (int)$comentarios_estrela;
    if ($estrela < 1) $estrela = 1;
    if ($estrela > 5) $estrela = 5;
    $idcomentarios = (int)$idcomentarios;

    if ($coment_idusuarios !== null && (int)$coment_idusuarios > 0) {
        $sql = "UPDATE comentarios SET coment_texto = ?, comentarios_estrela = ? WHERE idcomentarios = ? AND coment_idusuarios = ?";
        $comando = mysqli_prepare($conexao, $sql);
        if (!$comando) return false;
        $idUser = (int)$coment_idusuarios;
        mysqli_stmt_bind_param($comando, 'siii', $coment_texto, $estrela, $idcomentarios, $idUser);
    } else {
        $sql = "UPDATE comentarios SET coment_texto = ?, comentarios_estrela = ? WHERE idcomentarios = ?";
        $comando = mysqli_prepare($conexao, $sql);
        if (!$comando) return false;
        mysqli_stmt_bind_param($comando, 'sii', $coment_texto, $estrela, $idcomentarios);
    }

    $funcionou = mysqli_stmt_execute($comando);
    mysqli_stmt_close($comando);
    return $funcionou;
}

/**
 * Retorna estatísticas das avaliações (total, média e distribuição por estrela).
 */
function obterEstatisticasComentarios($conexao) {
    $sql = "SELECT 
                COUNT(*) as total,
                COALESCE(AVG(comentarios_estrela), 5) as media,
                SUM(CASE WHEN comentarios_estrela = 5 THEN 1 ELSE 0 END) as estrelas_5,
                SUM(CASE WHEN comentarios_estrela = 4 THEN 1 ELSE 0 END) as estrelas_4,
                SUM(CASE WHEN comentarios_estrela = 3 THEN 1 ELSE 0 END) as estrelas_3,
                SUM(CASE WHEN comentarios_estrela = 2 THEN 1 ELSE 0 END) as estrelas_2,
                SUM(CASE WHEN comentarios_estrela = 1 THEN 1 ELSE 0 END) as estrelas_1
            FROM comentarios";
    $resultado = mysqli_query($conexao, $sql);
    if ($resultado && $linha = mysqli_fetch_assoc($resultado)) {
        $total = (int)$linha['total'];
        $media = $total > 0 ? round((float)$linha['media'], 1) : 5.0;
        return [
            'total'      => $total,
            'media'      => $media,
            'estrelas_5' => (int)$linha['estrelas_5'],
            'estrelas_4' => (int)$linha['estrelas_4'],
            'estrelas_3' => (int)$linha['estrelas_3'],
            'estrelas_2' => (int)$linha['estrelas_2'],
            'estrelas_1' => (int)$linha['estrelas_1'],
        ];
    }
    return [
        'total' => 0, 'media' => 5.0,
        'estrelas_5' => 0, 'estrelas_4' => 0, 'estrelas_3' => 0, 'estrelas_2' => 0, 'estrelas_1' => 0
    ];
}


//--------------------PRODUTOS E BALANCEADOR DE SERVIÇOS (exclusivo do profissional)-----------------------//

function produtoGarantirEstrutura($conexao) {
    static $garantido = false;
    if ($garantido) {
        return true;
    }
    try {
        @mysqli_set_charset($conexao, 'utf8mb4');

        $colValor = @mysqli_query($conexao, "SHOW COLUMNS FROM produtos LIKE 'prod_valor'");
        if (!$colValor || mysqli_num_rows($colValor) === 0) {
            @mysqli_query($conexao, "ALTER TABLE produtos ADD COLUMN prod_valor DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER prod_marca");
        }

        $colMedQtd = @mysqli_query($conexao, "SHOW COLUMNS FROM produtos LIKE 'prod_medida_qtd'");
        if (!$colMedQtd || mysqli_num_rows($colMedQtd) === 0) {
            @mysqli_query($conexao, "ALTER TABLE produtos ADD COLUMN prod_medida_qtd DECIMAL(10,2) NULL AFTER prod_valor");
        }

        $colMedUn = @mysqli_query($conexao, "SHOW COLUMNS FROM produtos LIKE 'prod_medida_un'");
        if (!$colMedUn || mysqli_num_rows($colMedUn) === 0) {
            @mysqli_query($conexao, "ALTER TABLE produtos ADD COLUMN prod_medida_un VARCHAR(20) NULL AFTER prod_medida_qtd");
        }

        $sqlPivot = "CREATE TABLE IF NOT EXISTS servico_produtos (
            idservico_produto INT NOT NULL AUTO_INCREMENT,
            servicos_idservicos INT NOT NULL,
            produtos_idprodutos INT NOT NULL,
            sp_quantidade DECIMAL(10,3) NOT NULL DEFAULT 1.000,
            PRIMARY KEY (idservico_produto),
            UNIQUE INDEX uk_servico_produto (servicos_idservicos, produtos_idprodutos),
            INDEX fk_sp_servico_idx (servicos_idservicos),
            INDEX fk_sp_produto_idx (produtos_idprodutos),
            CONSTRAINT fk_sp_servico
                FOREIGN KEY (servicos_idservicos) REFERENCES servicos (idservicos)
                ON DELETE CASCADE ON UPDATE CASCADE,
            CONSTRAINT fk_sp_produto
                FOREIGN KEY (produtos_idprodutos) REFERENCES produtos (idprodutos)
                ON DELETE CASCADE ON UPDATE CASCADE
        ) ENGINE=InnoDB";
        @mysqli_query($conexao, $sqlPivot);

        $garantido = true;
        return true;
    } catch (Throwable $e) {
        error_log('[NEXORA] produtoGarantirEstrutura: ' . $e->getMessage());
    }
    return false;
}

function produtoUnidadesMedida() {
    return [
        'ml'   => 'ml (Mililitros)',
        'L'    => 'L (Litros)',
        'g'    => 'g (Gramas)',
        'kg'   => 'kg (Quilogramas)',
        'un'   => 'un (Unidades)',
        'dose' => 'dose (Doses/Aplicações)',
    ];
}

function produtoValidarFoto($arquivo) {
    return servicoValidarFoto($arquivo);
}

function produtoUploadFoto($arquivo) {
    if (!is_array($arquivo) || ($arquivo['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if (produtoValidarFoto($arquivo) !== null) {
        return false;
    }

    $pasta = __DIR__ . '/uploads/produtos/';
    if (!is_dir($pasta) && !mkdir($pasta, 0755, true)) {
        return false;
    }

    $info = getimagesize($arquivo['tmp_name']);
    $extensoes = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
    $nome = 'prod_' . bin2hex(random_bytes(8)) . '.' . $extensoes[$info[2]];
    if (!move_uploaded_file($arquivo['tmp_name'], $pasta . $nome)) {
        return false;
    }
    return $nome;
}

function produtoRemoverFoto($nome) {
    if (is_string($nome) && preg_match('/^prod_[a-f0-9]{16}\.(jpg|png|webp)$/', $nome)) {
        @unlink(__DIR__ . '/uploads/produtos/' . $nome);
    }
}

function produtoValidarCampos($post) {
    $nome = trim((string)($post['nome'] ?? ''));
    $marca = trim((string)($post['marca'] ?? ''));
    $valorTexto = str_replace(',', '.', trim((string)($post['valor'] ?? '')));
    $medidaQtdTexto = str_replace(',', '.', trim((string)($post['medida_qtd'] ?? '')));
    $medidaUn = trim((string)($post['medida_un'] ?? ''));
    $unidades = produtoUnidadesMedida();

    if (mb_strlen($nome, 'UTF-8') < 2 || mb_strlen($nome, 'UTF-8') > 120) {
        return ['erro' => 'Informe o nome do produto (de 2 a 120 caracteres).'];
    }
    if (mb_strlen($marca, 'UTF-8') < 1 || mb_strlen($marca, 'UTF-8') > 120) {
        return ['erro' => 'Informe a marca do produto (até 120 caracteres).'];
    }
    if (!is_numeric($valorTexto) || (float)$valorTexto <= 0 || (float)$valorTexto > 99999999.99) {
        return ['erro' => 'Informe um valor maior que zero para o produto.'];
    }

    // Medida é totalmente opcional: se não preencher, calcula por unidade/uso
    $medidaQtd = null;
    $medidaUnFinal = null;

    if ($medidaQtdTexto !== '' || $medidaUn !== '') {
        if ($medidaQtdTexto === '' || $medidaUn === '') {
            return ['erro' => 'Para usar medida no produto, preencha a quantidade e a unidade (ou deixe ambos em branco).'];
        }
        if (!is_numeric($medidaQtdTexto) || (float)$medidaQtdTexto <= 0 || (float)$medidaQtdTexto > 9999999.99) {
            return ['erro' => 'Informe uma quantidade de medida maior que zero.'];
        }
        if (!isset($unidades[$medidaUn])) {
            return ['erro' => 'Unidade de medida inválida.'];
        }
        $medidaQtd = round((float)$medidaQtdTexto, 2);
        $medidaUnFinal = $medidaUn;
    }

    return [
        'erro'       => null,
        'nome'       => $nome,
        'marca'      => $marca,
        'valor'      => round((float)$valorTexto, 2),
        'medida_qtd' => $medidaQtd,
        'medida_un'  => $medidaUnFinal,
    ];
}

function produtoListarDoEmpresario($conexao, $idempresario) {
    $idempresario = (int)$idempresario;
    if ($idempresario <= 0 || !produtoGarantirEstrutura($conexao)) {
        return [];
    }
    $sql = "SELECT idprodutos, prod_nome, prod_marca, prod_valor, prod_medida_qtd, prod_medida_un, prod_fotos
            FROM produtos
            WHERE empresario_idempresario = ?
            ORDER BY prod_nome ASC";
    $cmd = mysqli_prepare($conexao, $sql);
    if (!$cmd) {
        return [];
    }
    mysqli_stmt_bind_param($cmd, 'i', $idempresario);
    mysqli_stmt_execute($cmd);
    $res = mysqli_stmt_get_result($cmd);
    $lista = [];
    while ($linha = mysqli_fetch_assoc($res)) {
        $lista[] = $linha;
    }
    mysqli_stmt_close($cmd);
    return $lista;
}

function produtoBuscarDoEmpresario($conexao, $idproduto, $idempresario) {
    $idproduto = (int)$idproduto;
    $idempresario = (int)$idempresario;
    if ($idproduto <= 0 || $idempresario <= 0 || !produtoGarantirEstrutura($conexao)) {
        return null;
    }
    $sql = "SELECT idprodutos, prod_nome, prod_marca, prod_valor, prod_medida_qtd, prod_medida_un, prod_fotos
            FROM produtos
            WHERE idprodutos = ? AND empresario_idempresario = ?
            LIMIT 1";
    $cmd = mysqli_prepare($conexao, $sql);
    if (!$cmd) {
        return null;
    }
    mysqli_stmt_bind_param($cmd, 'ii', $idproduto, $idempresario);
    mysqli_stmt_execute($cmd);
    $res = mysqli_stmt_get_result($cmd);
    $prod = $res ? mysqli_fetch_assoc($res) : null;
    mysqli_stmt_close($cmd);
    return $prod ?: null;
}

function produtoCriar($conexao, $idempresario, $nome, $marca, $valor, $medidaQtd, $medidaUn, $foto) {
    if (!produtoGarantirEstrutura($conexao)) {
        return false;
    }
    $sql = "INSERT INTO produtos (prod_nome, prod_marca, prod_valor, prod_medida_qtd, prod_medida_un, prod_fotos, empresario_idempresario)
            VALUES (?, ?, ?, ?, ?, ?, ?)";
    $cmd = mysqli_prepare($conexao, $sql);
    if (!$cmd) {
        return false;
    }
    $qtdParam = $medidaQtd !== null ? (string)$medidaQtd : null;
    mysqli_stmt_bind_param($cmd, 'ssdsssi', $nome, $marca, $valor, $qtdParam, $medidaUn, $foto, $idempresario);
    $ok = mysqli_stmt_execute($cmd);
    mysqli_stmt_close($cmd);
    return $ok;
}

function produtoAtualizar($conexao, $idproduto, $idempresario, $nome, $marca, $valor, $medidaQtd, $medidaUn, $foto) {
    if (!produtoGarantirEstrutura($conexao)) {
        return false;
    }
    $qtdParam = $medidaQtd !== null ? (string)$medidaQtd : null;
    if ($foto === null) {
        $sql = "UPDATE produtos
                SET prod_nome = ?, prod_marca = ?, prod_valor = ?, prod_medida_qtd = ?, prod_medida_un = ?
                WHERE idprodutos = ? AND empresario_idempresario = ?";
        $cmd = mysqli_prepare($conexao, $sql);
        if (!$cmd) {
            return false;
        }
        mysqli_stmt_bind_param($cmd, 'ssdssii', $nome, $marca, $valor, $qtdParam, $medidaUn, $idproduto, $idempresario);
    } else {
        $sql = "UPDATE produtos
                SET prod_nome = ?, prod_marca = ?, prod_valor = ?, prod_medida_qtd = ?, prod_medida_un = ?, prod_fotos = ?
                WHERE idprodutos = ? AND empresario_idempresario = ?";
        $cmd = mysqli_prepare($conexao, $sql);
        if (!$cmd) {
            return false;
        }
        mysqli_stmt_bind_param($cmd, 'ssdsssii', $nome, $marca, $valor, $qtdParam, $medidaUn, $foto, $idproduto, $idempresario);
    }
    $ok = mysqli_stmt_execute($cmd);
    mysqli_stmt_close($cmd);
    return $ok;
}

function produtoExcluirDoEmpresario($conexao, $idproduto, $idempresario) {
    if (!produtoGarantirEstrutura($conexao)) {
        return false;
    }
    $cmd = mysqli_prepare($conexao, "DELETE FROM produtos WHERE idprodutos = ? AND empresario_idempresario = ?");
    if (!$cmd) {
        return false;
    }
    mysqli_stmt_bind_param($cmd, 'ii', $idproduto, $idempresario);
    mysqli_stmt_execute($cmd);
    $apagou = mysqli_stmt_affected_rows($cmd) > 0;
    mysqli_stmt_close($cmd);
    return $apagou;
}

function produtoCustoUnitario($produto) {
    $valor = (float)($produto['prod_valor'] ?? 0);
    $qtd = (float)($produto['prod_medida_qtd'] ?? 0);
    if ($qtd > 0) {
        return $valor / $qtd;
    }
    return $valor;
}

function produtoCalcularCustoItem($produto, $quantidadeUsada) {
    return round(produtoCustoUnitario($produto) * max(0, (float)$quantidadeUsada), 2);
}

function produtoFormatarQuantidade($numero) {
    $f = (float)$numero;
    if (abs($f - round($f)) < 0.0001) {
        return number_format($f, 0, ',', '.');
    }
    return rtrim(rtrim(number_format($f, 2, ',', '.'), '0'), ',');
}

function servicoValidarProdutosSelecionados($conexao, $idempresario, $postProdutos) {
    if (!is_array($postProdutos) || !$postProdutos) {
        return [];
    }
    $meusProdutos = produtoListarDoEmpresario($conexao, $idempresario);
    $mapa = [];
    foreach ($meusProdutos as $p) {
        $mapa[(int)$p['idprodutos']] = $p;
    }

    $itens = [];
    foreach ($postProdutos as $idProd => $dadosItem) {
        $idP = (int)$idProd;
        if ($idP <= 0 || !isset($mapa[$idP]) || !is_array($dadosItem)) {
            continue;
        }
        if (empty($dadosItem['usar'])) {
            continue;
        }
        $qtdTxt = str_replace(',', '.', trim((string)($dadosItem['qtd'] ?? '1')));
        $qtd = is_numeric($qtdTxt) ? (float)$qtdTxt : 0;
        if ($qtd <= 0) {
            continue;
        }
        $itens[$idP] = round($qtd, 3);
    }
    return $itens;
}

function servicoSalvarProdutos($conexao, $idservico, $idempresario, $itens) {
    $idservico = (int)$idservico;
    $idempresario = (int)$idempresario;
    if ($idservico <= 0 || !produtoGarantirEstrutura($conexao)) {
        return false;
    }

    if (!servicoBuscarDoEmpresario($conexao, $idservico, $idempresario)) {
        return false;
    }

    $cmdDel = mysqli_prepare($conexao, "DELETE FROM servico_produtos WHERE servicos_idservicos = ?");
    if ($cmdDel) {
        mysqli_stmt_bind_param($cmdDel, 'i', $idservico);
        mysqli_stmt_execute($cmdDel);
        mysqli_stmt_close($cmdDel);
    }

    if (empty($itens)) {
        return true;
    }

    $cmdIns = mysqli_prepare($conexao, "INSERT INTO servico_produtos (servicos_idservicos, produtos_idprodutos, sp_quantidade) VALUES (?, ?, ?)");
    if (!$cmdIns) {
        return false;
    }
    foreach ($itens as $idProd => $qtd) {
        $idP = (int)$idProd;
        $q = (float)$qtd;
        mysqli_stmt_bind_param($cmdIns, 'iid', $idservico, $idP, $q);
        mysqli_stmt_execute($cmdIns);
    }
    mysqli_stmt_close($cmdIns);
    return true;
}

function servicoListarProdutos($conexao, $idservico, $idempresario) {
    $idservico = (int)$idservico;
    $idempresario = (int)$idempresario;
    if ($idservico <= 0 || $idempresario <= 0 || !produtoGarantirEstrutura($conexao)) {
        return [];
    }
    $sql = "SELECT sp.produtos_idprodutos, sp.sp_quantidade,
                   p.prod_nome, p.prod_marca, p.prod_valor, p.prod_medida_qtd, p.prod_medida_un
            FROM servico_produtos sp
            JOIN produtos p ON p.idprodutos = sp.produtos_idprodutos
            JOIN servicos s ON s.idservicos = sp.servicos_idservicos
            WHERE sp.servicos_idservicos = ?
              AND s.empresario_idempresario = ?
              AND p.empresario_idempresario = ?
            ORDER BY p.prod_nome ASC";
    $cmd = mysqli_prepare($conexao, $sql);
    if (!$cmd) {
        return [];
    }
    mysqli_stmt_bind_param($cmd, 'iii', $idservico, $idempresario, $idempresario);
    mysqli_stmt_execute($cmd);
    $res = mysqli_stmt_get_result($cmd);
    $lista = [];
    while ($linha = mysqli_fetch_assoc($res)) {
        $linha['custo_estimado'] = produtoCalcularCustoItem($linha, $linha['sp_quantidade']);
        $lista[] = $linha;
    }
    mysqli_stmt_close($cmd);
    return $lista;
}

function servicoMapaProdutosDoEmpresario($conexao, $idempresario) {
    $idempresario = (int)$idempresario;
    if ($idempresario <= 0 || !produtoGarantirEstrutura($conexao)) {
        return [];
    }
    $sql = "SELECT sp.servicos_idservicos, sp.produtos_idprodutos, sp.sp_quantidade,
                   p.prod_nome, p.prod_marca, p.prod_valor, p.prod_medida_qtd, p.prod_medida_un
            FROM servico_produtos sp
            JOIN servicos s ON s.idservicos = sp.servicos_idservicos
            JOIN produtos p ON p.idprodutos = sp.produtos_idprodutos
            WHERE s.empresario_idempresario = ?
              AND p.empresario_idempresario = ?
            ORDER BY p.prod_nome ASC";
    $cmd = mysqli_prepare($conexao, $sql);
    if (!$cmd) {
        return [];
    }
    mysqli_stmt_bind_param($cmd, 'ii', $idempresario, $idempresario);
    mysqli_stmt_execute($cmd);
    $res = mysqli_stmt_get_result($cmd);
    $mapa = [];
    while ($linha = mysqli_fetch_assoc($res)) {
        $idServ = (int)$linha['servicos_idservicos'];
        $linha['custo_estimado'] = produtoCalcularCustoItem($linha, $linha['sp_quantidade']);
        $mapa[$idServ][] = $linha;
    }
    mysqli_stmt_close($cmd);
    return $mapa;
}

?>