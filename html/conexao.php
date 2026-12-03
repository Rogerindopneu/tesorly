<?php
    $host = "mysql_lab";
    $user = "root";
    $password = "123";
    $bd = "mydb";
    
    $conexao = new mysqli($host, $user, $password, $bd);

    if($conexao->connect_error){
        die("Erro na conexão" . $conexao->connect_error);
    }

    // Garante que a coluna user_telefone suporte números de 9 dígitos com máscara: (XX) 9XXXX-XXXX (15 chars)
    @mysqli_query($conexao, "ALTER TABLE usuarios MODIFY COLUMN user_telefone VARCHAR(20) NULL");

    function conexao(): mysqli {
        $conn = new mysqli('db', 'root', '123', 'mydb');
        if ($conn->connect_error) {
            die('Erro de conexão: ' . $conn->connect_error);
        }
        @mysqli_query($conn, "ALTER TABLE usuarios MODIFY COLUMN user_telefone VARCHAR(20) NULL");
        return $conn;
    }
    