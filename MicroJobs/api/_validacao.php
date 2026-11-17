<?php
// Validação de CPF e CNPJ pelos dígitos verificadores (módulo 11).
// Confere se o número é matematicamente válido; não prova que pertence à pessoa/empresa.

function validarCpf(string $valor): bool
{
    $n = preg_replace('/\D/', '', $valor);
    if (strlen($n) !== 11 || preg_match('/^(\d)\1{10}$/', $n)) {
        return false; // tamanho errado ou todos os dígitos iguais (111.111.111-11)
    }
    for ($t = 9; $t < 11; $t++) {
        $soma = 0;
        for ($i = 0; $i < $t; $i++) {
            $soma += (int) $n[$i] * ($t + 1 - $i);
        }
        if ((int) $n[$t] !== (($soma * 10) % 11) % 10) {
            return false;
        }
    }
    return true;
}

// Aceita o CNPJ numérico e o alfanumérico (novo formato da Receita, a partir de julho/2026).
function validarCnpj(string $valor): bool
{
    $n = strtoupper(preg_replace('/[^0-9A-Za-z]/', '', $valor));
    if (!preg_match('/^[0-9A-Z]{12}\d{2}$/', $n) || preg_match('/^(.)\1{13}$/', $n)) {
        return false;
    }
    foreach ([12, 13] as $t) {
        $pesos = $t === 12 ? [5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2] : [6, 5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2];
        $soma = 0;
        for ($i = 0; $i < $t; $i++) {
            $soma += (ord($n[$i]) - 48) * $pesos[$i];
        }
        $resto = $soma % 11;
        if ((int) $n[$t] !== ($resto < 2 ? 0 : 11 - $resto)) {
            return false;
        }
    }
    return true;
}

// Guarda sempre no mesmo formato, para o UNIQUE do banco pegar duplicados.
function formatarCpf(string $valor): string
{
    return preg_replace('/^(\d{3})(\d{3})(\d{3})(\d{2})$/', '$1.$2.$3-$4', preg_replace('/\D/', '', $valor));
}

function formatarCnpj(string $valor): string
{
    $n = strtoupper(preg_replace('/[^0-9A-Za-z]/', '', $valor));
    return preg_replace('/^(.{2})(.{3})(.{3})(.{4})(.{2})$/', '$1.$2.$3/$4-$5', $n);
}

// Consulta a situação cadastral na BrasilAPI.
// true = ativa | false = existe mas não está ativa | null = não foi possível confirmar (sem internet, fora do ar, não encontrado, CNPJ alfanumérico).
function situacaoCnpjAtiva(string $valor): ?bool
{
    $n = preg_replace('/\D/', '', $valor);
    if (strlen($n) !== 14) {
        return null;
    }
    $ctx = stream_context_create(['http' => ['timeout' => 4, 'ignore_errors' => true, 'header' => "User-Agent: MicroJobs\r\n"]]);
    $resposta = @file_get_contents('https://brasilapi.com.br/api/cnpj/v1/' . $n, false, $ctx);
    if ($resposta === false || !isset($http_response_header[0]) || !str_contains($http_response_header[0], ' 200')) {
        return null;
    }
    $d = json_decode($resposta, true);
    if (!is_array($d)) {
        return null;
    }
    return (int) ($d['situacao_cadastral'] ?? 0) === 2
        || strtoupper((string) ($d['descricao_situacao_cadastral'] ?? '')) === 'ATIVA';
}

// Confere o domínio do e-mail: bloqueia descartáveis e exige que o domínio receba e-mail (registro MX ou A).
// Retorna uma mensagem de erro, ou null se estiver tudo certo.
function erroDominioEmail(string $email): ?string
{
    $dominio = strtolower(substr(strrchr($email, '@'), 1));

    $descartaveis = [
        'mailinator.com', 'guerrillamail.com', 'guerrillamail.net', 'guerrillamail.org', 'sharklasers.com',
        '10minutemail.com', '10minutemail.net', 'tempmail.com', 'temp-mail.org', 'temp-mail.io',
        'yopmail.com', 'yopmail.fr', 'trashmail.com', 'throwawaymail.com', 'getnada.com', 'maildrop.cc',
        'dispostable.com', 'fakeinbox.com', 'mintemail.com', 'mohmal.com', 'emailondeck.com', 'spamgourmet.com',
        'tempinbox.com', 'burnermail.io', 'mailnesia.com', 'tmail.ws', 'moakt.com', 'discard.email',
    ];
    if (in_array($dominio, $descartaveis, true)) {
        return 'Use um e-mail pessoal ou profissional. E-mails temporários não são aceitos.';
    }

    // Se o servidor não consegue consultar DNS (ex.: sem internet), não bloqueia o cadastro.
    static $dnsFunciona = null;
    if ($dnsFunciona === null) {
        $dnsFunciona = function_exists('checkdnsrr') && (@checkdnsrr('gmail.com', 'MX') || @checkdnsrr('google.com', 'MX'));
    }
    if (!$dnsFunciona) {
        return null;
    }
    if (!@checkdnsrr($dominio, 'MX') && !@checkdnsrr($dominio, 'A')) {
        return 'O domínio "' . $dominio . '" não parece existir. Confira o e-mail digitado.';
    }
    return null;
}
