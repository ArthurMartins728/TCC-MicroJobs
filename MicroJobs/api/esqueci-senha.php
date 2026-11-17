<?php
// Pede o link de recuperação de senha.   POST {"email": "..."}
// A resposta é sempre a mesma, para não revelar quais e-mails existem.

require_once __DIR__ . '/_bootstrap.php';
require_once __DIR__ . '/_email.php';

exigirMetodo('POST');
$email = strtolower(campo(corpoJson(), 'email', true));

$stmt = $pdo->prepare(
    'SELECT id, TIMESTAMPDIFF(SECOND, DATE_SUB(reset_expira, INTERVAL 1 HOUR), NOW()) AS segundos
     FROM usuarios WHERE email = ?'
);
$stmt->execute([$email]);
$usuario = $stmt->fetch();

$resposta = ['mensagem' => 'Se esse e-mail estiver cadastrado, enviamos um link para criar uma nova senha. Ele vale por 1 hora.'];

// No máximo um envio por minuto por conta.
if ($usuario && ($usuario['segundos'] === null || (int) $usuario['segundos'] >= 60)) {
    $link = enviarRecuperacao($pdo, (int) $usuario['id'], $email);
    $resposta += infoEnvio($link);
}
sucesso($resposta);
