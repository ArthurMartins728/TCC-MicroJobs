<?php
// Reenvia o e-mail de confirmação.   POST {"email": "..."}
// A resposta é sempre a mesma, para não revelar quais e-mails existem.

require_once __DIR__ . '/_bootstrap.php';
require_once __DIR__ . '/_email.php';

exigirMetodo('POST');
$email = strtolower(campo(corpoJson(), 'email', true));

$stmt = $pdo->prepare(
    'SELECT id, TIMESTAMPDIFF(SECOND, DATE_SUB(token_expira, INTERVAL 24 HOUR), NOW()) AS segundos
     FROM usuarios WHERE email = ? AND email_verificado = 0'
);
$stmt->execute([$email]);
$usuario = $stmt->fetch();

$resposta = ['mensagem' => 'Se existir uma conta pendente com esse e-mail, enviamos um novo link.'];

// No máximo um envio por minuto por conta.
if ($usuario && ($usuario['segundos'] === null || (int) $usuario['segundos'] >= 60)) {
    $link = enviarVerificacao($pdo, (int) $usuario['id'], $email);
    $resposta += infoEnvio($link);
}
sucesso($resposta);
