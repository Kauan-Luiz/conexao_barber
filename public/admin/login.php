<?php
// Inicia a sessão de forma segura
session_start();
require_once '../../core/db.php';

// Se o cara já estiver logado, não tem por que ver o login de novo
if (isset($_SESSION['usuario_id'])) {
    header("Location: index.php");
    exit;
}

$erro = '';

// Processamento Seguro do Login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. Filtra o e-mail para evitar injeção de caracteres bizarros
    $email = filter_input(INPUT_POST, 'email', FILTER_VALIDATE_EMAIL);
    // A senha não filtramos, pois ela pode conter caracteres especiais válidos
    $senha = $_POST['senha'] ?? '';

    if ($email && $senha) {
        // 2. Prepara a query (Proteção total contra SQL Injection)
        $stmt = $pdo->prepare("SELECT id, nome, senha FROM usuarios WHERE email = ? LIMIT 1");
        $stmt->execute([$email]);
        $usuario = $stmt->fetch();

        // 3. O pulo do gato: password_verify compara a string com o hash do banco
        if ($usuario && password_verify($senha, $usuario['senha'])) {
            
            // 4. PREVENÇÃO MASTER: Troca o ID da sessão para evitar "Session Fixation"
            session_regenerate_id(true);
            
            // Registra os dados na sessão
            $_SESSION['usuario_id'] = $usuario['id'];
            $_SESSION['usuario_nome'] = $usuario['nome'];
            
            // Redireciona para o painel
            header("Location: index.php");
            exit;
        } else {
            // Dica de Sênior: Nunca diga "Senha incorreta" ou "Email não existe". 
            // Diga "Credenciais inválidas" para não dar dicas a hackers.
            $erro = "Credenciais inválidas. Tente novamente.";
        }
    } else {
        $erro = "Preencha um e-mail válido e a senha.";
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Sistema Mídia Indoor</title>
    <style>
        /* Reset básico e tipografia */
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        
        /* O Poder do Flexbox para centralizar tudo na tela */
        body {
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            background-color: #f0f2f5; /* Um cinza bem leve, estilo dashboard */
        }

        /* Container do Login usando Flexbox em Coluna */
        .login-container {
            display: flex;
            flex-direction: column;
            background: #ffffff;
            padding: 40px;
            border-radius: 12px;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.1);
            width: 100%;
            max-width: 400px;
        }

        .login-logo {
            display: flex;
            justify-content: center;
            margin-bottom: 30px;
        }

        .login-logo img {
            max-width: 180px;
            height: auto;
        }

        .erro-msg {
            background: #fee2e2;
            color: #dc2626;
            padding: 10px;
            border-radius: 6px;
            margin-bottom: 20px;
            text-align: center;
            font-size: 14px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            margin-bottom: 20px;
        }

        .form-group label {
            margin-bottom: 8px;
            color: #374151;
            font-weight: 600;
            font-size: 14px;
        }

        .form-group input {
            padding: 12px;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            font-size: 16px;
            transition: border-color 0.3s;
        }

        .form-group input:focus {
            outline: none;
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.2);
        }

        .btn-login {
            background-color: #2563eb;
            color: white;
            padding: 14px;
            border: none;
            border-radius: 6px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            transition: background-color 0.3s;
            margin-top: 10px;
        }

        .btn-login:hover {
            background-color: #1d4ed8;
        }
    </style>
</head>
<body>

    <div class="login-container">
        
        <div class="login-logo">
            <img src="../assets/img/logo-weblab.png" alt="Logo Web Lab">
        </div>

        <?php if ($erro): ?>
            <div class="erro-msg"><?= htmlspecialchars($erro) ?></div>
        <?php endif; ?>

        <form action="login.php" method="POST">
            <div class="form-group">
                <label for="email">E-mail</label>
                <input type="email" id="email" name="email" required placeholder="admin@weblab.com">
            </div>

            <div class="form-group">
                <label for="senha">Senha</label>
                <input type="password" id="senha" name="senha" required placeholder="••••••••">
            </div>

            <button type="submit" class="btn-login">Acessar Sistema</button>
        </form>
    </div>

</body>
</html>