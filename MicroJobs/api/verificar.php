<?php
// Confirma o e-mail a partir do token enviado por e-mail.   POST {"token": "..."}

require_once __DIR__ . '/_bootstrap.php';

exigirMetodo('POST');
$token = campo(corpoJson(), 'token', true);

$stmt = $pdo->prepare(
    'UPDATE usuarios SET email_verificado = 1, token_verificacao = NULL, token_expira = NULL
     WHERE token_verificacao = ? AND token_expira > NOW() AND email_verificado = 0'
);
$stmt->execute([hash('sha256', $token)]);

if ($stmt->rowCount() === 0) {
    erro('Link inválido, expirado ou já utilizado. Se você já confirmou, é só entrar.', 400);
}
sucesso();
