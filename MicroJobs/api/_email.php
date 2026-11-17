<?php
// Envio de e-mail e geração do link de confirmação.

function configEmail(): array
{
    static $cfg = null;
    return $cfg ??= require __DIR__ . '/../email-config.php';
}

function urlBase(): string
{
    $cfg = configEmail();
    if (!empty($cfg['base_url'])) {
        return rtrim($cfg['base_url'], '/');
    }
    $esquema = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    return $esquema . '://' . $_SERVER['HTTP_HOST'] . rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'])), '/');
}

// Guarda o motivo da última falha de envio (usado para avisar na tela e gravar no log).
function registrarErroEmail(?string $mensagem): void
{
    $GLOBALS['mj_erro_email'] = $mensagem;
    if ($mensagem === null) {
        return;
    }
    error_log('MicroJobs e-mail: ' . $mensagem);
    $pasta = __DIR__ . '/../storage';
    if (!is_dir($pasta)) {
        @mkdir($pasta, 0755, true);
    }
    @file_put_contents($pasta . '/erros-email.log', '[' . date('Y-m-d H:i:s') . '] ' . $mensagem . "\n", FILE_APPEND);
}

function ultimoErroEmail(): ?string
{
    return $GLOBALS['mj_erro_email'] ?? null;
}

// Campos extras para a resposta da API: link de teste (modo dev) e/ou aviso de falha no envio.
function infoEnvio(string $link): array
{
    $cfg = configEmail();
    $extra = [];
    if ($cfg['modo_dev']) {
        $extra['link_dev'] = $link;
    }
    $erro = ultimoErroEmail();
    if ($erro !== null) {
        $extra['email_enviado'] = false;
        if (!empty($cfg['mostrar_erro_envio'])) {
            $extra['email_erro'] = $erro;
        }
    }
    return $extra;
}

function enviarEmail(string $para, string $assunto, string $html): bool
{
    $cfg = configEmail();
    registrarErroEmail(null);

    if ($cfg['modo_dev']) {
        $pasta = __DIR__ . '/../storage';
        if (!is_dir($pasta)) {
            @mkdir($pasta, 0755, true);
        }
        file_put_contents($pasta . '/emails.log', '[' . date('Y-m-d H:i:s') . "] Para: $para | $assunto\n$html\n\n", FILE_APPEND);
        return true;
    }

    $dir = __DIR__ . '/PHPMailer/src/';
    if (!is_file($dir . 'PHPMailer.php') || !is_file($dir . 'SMTP.php') || !is_file($dir . 'Exception.php')) {
        registrarErroEmail('PHPMailer não encontrado. Copie Exception.php, PHPMailer.php e SMTP.php para api/PHPMailer/src/.');
        return false;
    }
    if ($cfg['smtp_usuario'] === '' || $cfg['smtp_senha'] === '') {
        registrarErroEmail('SMTP não configurado: preencha smtp_usuario e smtp_senha em email-config.php.');
        return false;
    }
    require_once $dir . 'Exception.php';
    require_once $dir . 'PHPMailer.php';
    require_once $dir . 'SMTP.php';

    try {
        $m = new PHPMailer\PHPMailer\PHPMailer(true);
        $m->isSMTP();
        $m->Host = $cfg['smtp_host'];
        $m->SMTPAuth = true;
        $m->Username = $cfg['smtp_usuario'];
        $m->Password = $cfg['smtp_senha'];
        $m->Port = (int) $cfg['smtp_porta'];
        $m->SMTPSecure = $m->Port === 465 ? 'ssl' : 'tls';
        $m->CharSet = 'UTF-8';
        $m->Timeout = 15;
        $m->setFrom($cfg['remetente'] ?: $cfg['smtp_usuario'], $cfg['nome_remetente']);
        $m->addAddress($para);
        $m->isHTML(true);
        $m->Subject = $assunto;
        $m->Body = $html;
        $m->send();
        return true;
    } catch (Throwable $e) {
        registrarErroEmail($e->getMessage());
        return false;
    }
}

// Gera um token (guardado só como hash), envia o e-mail e devolve o link.
function enviarVerificacao(PDO $pdo, int $usuarioId, string $email): string
{
    $token = bin2hex(random_bytes(32));
    $pdo->prepare('UPDATE usuarios SET token_verificacao = ?, token_expira = DATE_ADD(NOW(), INTERVAL 24 HOUR) WHERE id = ?')
        ->execute([hash('sha256', $token), $usuarioId]);

    $link = urlBase() . '/verificar-email.html?token=' . $token;
    $html = '<div style="font-family:Arial,sans-serif;max-width:480px">'
        . '<h2>Confirme seu e-mail</h2>'
        . '<p>Falta só um passo para ativar sua conta no MicroJobs.</p>'
        . '<p><a href="' . $link . '" style="background:#0f766e;color:#fff;padding:12px 22px;border-radius:999px;text-decoration:none;font-weight:bold;display:inline-block">Confirmar e-mail</a></p>'
        . '<p style="font-size:13px;color:#57534e">Ou copie este endereço no navegador:<br>' . $link . '</p>'
        . '<p style="font-size:13px;color:#57534e">O link vale por 24 horas. Se você não criou esta conta, ignore este e-mail.</p></div>';

    enviarEmail($email, 'Confirme seu e-mail — MicroJobs', $html);
    return $link;
}

// Gera o token de recuperação (válido por 1 hora, guardado só como hash) e envia o e-mail.
function enviarRecuperacao(PDO $pdo, int $usuarioId, string $email): string
{
    $token = bin2hex(random_bytes(32));
    $pdo->prepare('UPDATE usuarios SET reset_token = ?, reset_expira = DATE_ADD(NOW(), INTERVAL 1 HOUR) WHERE id = ?')
        ->execute([hash('sha256', $token), $usuarioId]);

    $link = urlBase() . '/redefinir-senha.html?token=' . $token;
    $html = '<div style="font-family:Arial,sans-serif;max-width:480px">'
        . '<h2>Redefinir senha</h2>'
        . '<p>Recebemos um pedido para criar uma nova senha na sua conta do MicroJobs.</p>'
        . '<p><a href="' . $link . '" style="background:#0f766e;color:#fff;padding:12px 22px;border-radius:999px;text-decoration:none;font-weight:bold;display:inline-block">Criar nova senha</a></p>'
        . '<p style="font-size:13px;color:#57534e">Ou copie este endereço no navegador:<br>' . $link . '</p>'
        . '<p style="font-size:13px;color:#57534e">O link vale por 1 hora. Se não foi você, ignore este e-mail: sua senha atual continua valendo.</p></div>';

    enviarEmail($email, 'Redefinir sua senha — MicroJobs', $html);
    return $link;
}
