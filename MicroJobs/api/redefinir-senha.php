<?php
// Define a nova senha a partir do token enviado por e-mail.   POST {"token": "...", "senha": "..."}

require_once __DIR__ . '/_bootstrap.php';

exigirMetodo('POST');
$dados = corpoJson();
$token = campo($dados, 'token', true);
$senha = campo($dados, 'senha', true);

if (strlen($senha) < 8) {
    erro('A senha deve ter no mínimo 8 caracteres.', 422);
}

$stmt = $pdo->prepare('SELECT id, email FROM usuarios WHERE reset_token = ? AND reset_expira > NOW()');
$stmt->execute([hash('sha256', $token)]);
$usuario = $stmt->fetch();

if (!$usuario) {
    erro('Link inválido ou expirado. Peça um novo em "Esqueci a senha".', 400);
}

// Quem recebeu o link no e-mail também prova que o e-mail é dele.
$pdo->prepare(
    'UPDATE usuarios SET senha = ?, reset_token = NULL, reset_expira = NULL,
            email_verificado = 1, token_verificacao = NULL, token_expira = NULL
     WHERE id = ?'
)->execute([password_hash($senha, PASSWORD_DEFAULT), $usuario['id']]);

$pdo->prepare('DELETE FROM tentativas_login WHERE email = ?')->execute([$usuario['email']]);

sucesso();
