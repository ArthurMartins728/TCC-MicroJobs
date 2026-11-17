<?php
// Autentica o usuário e inicia a sessão.

require_once __DIR__ . '/_bootstrap.php';

exigirMetodo('POST');

$dados = corpoJson();
$email = strtolower(campo($dados, 'email', true));
$senha = campo($dados, 'senha', true);
$tipo = campo($dados, 'tipo');

// Bloqueio de força bruta: 5 erros por e-mail ou 20 por IP em 15 minutos.
$ip = $_SERVER['REMOTE_ADDR'] ?? '';
$pdo->exec('DELETE FROM tentativas_login WHERE data_tentativa < DATE_SUB(NOW(), INTERVAL 1 DAY)');
$contar = function (string $coluna, string $valor) use ($pdo): int {
    $q = $pdo->prepare("SELECT COUNT(*) FROM tentativas_login WHERE $coluna = ? AND data_tentativa > DATE_SUB(NOW(), INTERVAL 15 MINUTE)");
    $q->execute([$valor]);
    return (int) $q->fetchColumn();
};
if ($contar('email', $email) >= 5 || $contar('ip', $ip) >= 20) {
    erro('Muitas tentativas de login. Aguarde 15 minutos ou use "Esqueci a senha".', 429);
}

$stmt = $pdo->prepare('SELECT id, tipo, email, senha, email_verificado FROM usuarios WHERE email = ?');
$stmt->execute([$email]);
$usuario = $stmt->fetch();

if (!$usuario || !password_verify($senha, $usuario['senha'])) {
    $pdo->prepare('INSERT INTO tentativas_login (email, ip) VALUES (?, ?)')->execute([$email, $ip]);
    erro('E-mail ou senha inválidos.', 401);
}

if ((int) $usuario['email_verificado'] === 0) {
    responder([
        'ok' => false,
        'erro' => 'Confirme seu e-mail antes de entrar. Enviamos um link para a sua caixa de entrada.',
        'verificar' => true,
        'email' => $usuario['email'],
    ], 403);
}

if ($tipo !== '' && $tipo !== $usuario['tipo']) {
    erro('Esta conta é do tipo ' . $usuario['tipo'] . '. Selecione o perfil correto para entrar.', 403);
}

$pdo->prepare('DELETE FROM tentativas_login WHERE email = ?')->execute([$email]);

session_regenerate_id(true);
$_SESSION['microvibe_usuario'] = montarSessao($pdo, (int) $usuario['id'], $usuario['tipo'], $usuario['email']);

sucesso(['usuario' => $_SESSION['microvibe_usuario']]);
