<?php
// Configuração do envio de e-mail do MicroJobs.
// modo_dev = true  -> NÃO envia e-mail de verdade: grava em storage/emails.log e mostra o link na tela (bom para testar no XAMPP).
// modo_dev = false -> envia por SMTP usando PHPMailer. Use false ao publicar o site.
return [
    'modo_dev'       => false,
    'smtp_host'      => 'smtp.gmail.com',
    'smtp_porta'     => 587,
    'smtp_usuario'   => 'microjobs859@gmail.com',
    'smtp_senha'     => 'ihhm vmyj jyxw cfvm',   // 16 letras, sem espaços
    'remetente'      => 'microjobs859@gmail.com',
    'nome_remetente' => 'MicroJobs',
    'base_url'       => '',   // Local: deixe vazio. Em produção: https://seusite.com.br

    // Mostra na tela o motivo real quando o e-mail não sai. Use true para testar e false ao publicar.
    'mostrar_erro_envio' => true,
    // Confere se o domínio do e-mail existe (registro MX) e bloqueia e-mails descartáveis no cadastro.
    'validar_dominio'    => true,
];