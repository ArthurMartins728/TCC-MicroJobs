<?php
// Infraestrutura comum a todos os endpoints da API do MicroJobs.

declare(strict_types=1);

session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
]);
session_start();
header('Content-Type: application/json; charset=utf-8');

// Avisos/erros do PHP nunca podem vazar como HTML no meio da resposta JSON.
ini_set('display_errors', '0');

// Qualquer erro não tratado (ex.: coluna que não existe no banco) vira JSON, em vez de uma página de erro.
// O detalhe técnico só aparece quando o site roda na própria máquina (localhost).
set_exception_handler(function (Throwable $e): void {
    error_log('MicroJobs: ' . $e->getMessage() . ' em ' . $e->getFile() . ':' . $e->getLine());
    $local = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
    http_response_code(500);
    echo json_encode([
        'ok' => false,
        'erro' => 'Erro interno do servidor.' . ($local ? ' Detalhe: ' . $e->getMessage() : ''),
    ], JSON_UNESCAPED_UNICODE);
    exit;
});

require_once __DIR__ . '/../conexao.php';

function responder(array $dados, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($dados, JSON_UNESCAPED_UNICODE);
    exit;
}

// Responde ao navegador AGORA e só depois faz a tarefa lenta (ex.: enviar e-mail).
function responderEDepois(array $dados, callable $depois): void
{
    session_write_close();
    ignore_user_abort(true);
    set_time_limit(60);
    $corpo = json_encode(['ok' => true] + $dados, JSON_UNESCAPED_UNICODE);
    http_response_code(200);
    header('Content-Length: ' . strlen($corpo));
    header('Connection: close');
    echo $corpo;
    while (ob_get_level() > 0) {
        ob_end_flush();
    }
    flush();
    if (function_exists('fastcgi_finish_request')) {
        fastcgi_finish_request();
    }
    try {
        $depois();
    } catch (Throwable $e) {
        error_log('MicroJobs (tarefa em segundo plano): ' . $e->getMessage());
    }
    exit;
}

function sucesso(array $dados = []): void
{
    responder(['ok' => true] + $dados);
}

function erro(string $mensagem, int $status = 400): void
{
    responder(['ok' => false, 'erro' => $mensagem], $status);
}

function corpoJson(): array
{
    $bruto = file_get_contents('php://input');
    if ($bruto === false || trim($bruto) === '') {
        return $_POST;
    }
    $dados = json_decode($bruto, true);
    return is_array($dados) ? $dados : [];
}

function campo(array $dados, string $nome, bool $obrigatorio = false): string
{
    $valor = isset($dados[$nome]) ? trim((string) $dados[$nome]) : '';
    if ($obrigatorio && $valor === '') {
        erro("O campo \"$nome\" é obrigatório.", 422);
    }
    return $valor;
}

function exigirMetodo(string $metodo): void
{
    if ($_SERVER['REQUEST_METHOD'] !== $metodo) {
        erro('Método não permitido.', 405);
    }
}

function usuarioLogado(): ?array
{
    return $_SESSION['microvibe_usuario'] ?? null;
}

function exigirLogin(?string $tipo = null): array
{
    $usuario = usuarioLogado();
    if ($usuario === null) {
        erro('Sessão expirada. Faça login novamente.', 401);
    }
    if ($tipo !== null && $usuario['tipo'] !== $tipo) {
        erro('Esta ação é permitida apenas para contas do tipo ' . $tipo . '.', 403);
    }
    return $usuario;
}

/**
 * Monta o payload de sessão a partir do registro do usuário.
 */
function montarSessao(PDO $pdo, int $usuarioId, string $tipo, string $email): array
{
    if ($tipo === 'profissional') {
        $stmt = $pdo->prepare('SELECT id, nome_completo, area_atuacao, resumo, escolaridade, experiencias, disponibilidade, (curriculo_path IS NOT NULL AND curriculo_path <> \'\') AS tem_curriculo, telefone, cep, rua, numero_complemento, bairro, cidade, uf FROM profissionais WHERE usuario_id = ?');
        $stmt->execute([$usuarioId]);
        $perfil = $stmt->fetch() ?: [];
        return [
            'usuario_id' => $usuarioId,
            'tipo' => $tipo,
            'email' => $email,
            'perfil_id' => isset($perfil['id']) ? (int) $perfil['id'] : null,
            'nome' => $perfil['nome_completo'] ?? $email,
            'detalhes' => $perfil,
        ];
    }

    $stmt = $pdo->prepare('SELECT id, nome_fantasia, razao_social, cnpj, tem_cnpj, cnpj_verificado, segmento, descricao_cultura, telefone, cep, rua, numero_complemento, bairro, cidade, uf FROM empresas WHERE usuario_id = ?');
    $stmt->execute([$usuarioId]);
    $perfil = $stmt->fetch() ?: [];
    return [
        'usuario_id' => $usuarioId,
        'tipo' => $tipo,
        'email' => $email,
        'perfil_id' => isset($perfil['id']) ? (int) $perfil['id'] : null,
        'nome' => $perfil['nome_fantasia'] ?? $email,
        'detalhes' => $perfil,
    ];
}
