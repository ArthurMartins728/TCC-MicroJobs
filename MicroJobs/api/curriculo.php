<?php
// Currículo em PDF (opcional).
//   POST   api/curriculo.php         -> profissional envia ou troca o PDF (campo "arquivo", multipart)
//   DELETE api/curriculo.php         -> profissional remove o PDF
//   GET    api/curriculo.php?id=5    -> contratante abre o PDF de quem se candidatou à vaga dele,
//                                       somente depois de abrir o perfil do candidato
// Os PDFs ficam em storage/curriculos/ (pasta bloqueada ao acesso direto), com nome aleatório.

require_once __DIR__ . '/_bootstrap.php';

const PASTA_CV = __DIR__ . '/../storage/curriculos/';
const MAX_CV_BYTES = 2 * 1024 * 1024;

function nomeDeArquivoValido(string $nome): bool
{
    return (bool) preg_match('/^[a-f0-9]{32}\.pdf$/', $nome);
}

function apagarCurriculoAtual(PDO $pdo, int $perfilId): void
{
    $q = $pdo->prepare('SELECT curriculo_path FROM profissionais WHERE id = ?');
    $q->execute([$perfilId]);
    $nome = (string) $q->fetchColumn();
    if (nomeDeArquivoValido($nome)) {
        @unlink(PASTA_CV . $nome);
    }
}

function atualizarSessaoDoProfissional(PDO $pdo, array $usuario): void
{
    $_SESSION['microvibe_usuario'] = montarSessao($pdo, (int) $usuario['usuario_id'], 'profissional', (string) $usuario['email']);
}

$metodo = $_SERVER['REQUEST_METHOD'];

if ($metodo === 'POST') {
    $usuario = exigirLogin('profissional');
    $arquivo = $_FILES['arquivo'] ?? null;

    if (!$arquivo || $arquivo['error'] !== UPLOAD_ERR_OK) {
        erro('Não foi possível receber o arquivo. Tente novamente.', 422);
    }
    if ($arquivo['size'] > MAX_CV_BYTES) {
        erro('O PDF deve ter no máximo 2 MB.', 422);
    }

    // Confere o conteúdo de verdade (não só a extensão): precisa começar com %PDF- e ser reconhecido como PDF.
    $inicio = (string) file_get_contents($arquivo['tmp_name'], false, null, 0, 5);
    $tipo = function_exists('finfo_open') ? (new finfo(FILEINFO_MIME_TYPE))->file($arquivo['tmp_name']) : 'application/pdf';
    if ($inicio !== '%PDF-' || $tipo !== 'application/pdf') {
        erro('Envie um arquivo PDF válido.', 422);
    }

    if (!is_dir(PASTA_CV)) {
        @mkdir(PASTA_CV, 0755, true);
    }
    $nome = bin2hex(random_bytes(16)) . '.pdf';
    if (!move_uploaded_file($arquivo['tmp_name'], PASTA_CV . $nome)) {
        erro('Não foi possível salvar o arquivo.', 500);
    }

    apagarCurriculoAtual($pdo, (int) $usuario['perfil_id']); // remove o PDF anterior
    $pdo->prepare('UPDATE profissionais SET curriculo_path = ? WHERE id = ?')->execute([$nome, $usuario['perfil_id']]);
    atualizarSessaoDoProfissional($pdo, $usuario);
    sucesso();
}

if ($metodo === 'DELETE') {
    $usuario = exigirLogin('profissional');
    apagarCurriculoAtual($pdo, (int) $usuario['perfil_id']);
    $pdo->prepare('UPDATE profissionais SET curriculo_path = NULL WHERE id = ?')->execute([$usuario['perfil_id']]);
    atualizarSessaoDoProfissional($pdo, $usuario);
    sucesso();
}

if ($metodo === 'GET') {
    $usuario = exigirLogin('empresa');
    $id = (int) ($_GET['id'] ?? 0);

    $stmt = $pdo->prepare(
        'SELECT p.curriculo_path, p.nome_completo
         FROM candidaturas c
         JOIN vagas v ON v.id = c.vaga_id
         JOIN profissionais p ON p.id = c.profissional_id
         WHERE c.id = ? AND v.empresa_id = ? AND c.visto_em IS NOT NULL'
    );
    $stmt->execute([$id, $usuario['perfil_id']]);
    $registro = $stmt->fetch();

    if (!$registro || !nomeDeArquivoValido((string) $registro['curriculo_path']) || !is_file(PASTA_CV . $registro['curriculo_path'])) {
        erro('Currículo não encontrado.', 404);
    }

    $caminho = PASTA_CV . $registro['curriculo_path'];
    $nomeLimpo = trim((string) preg_replace('/[^a-z0-9]+/', '-', strtolower((string) @iconv('UTF-8', 'ASCII//TRANSLIT', $registro['nome_completo']))), '-');
    header('Content-Type: application/pdf');
    header('Content-Disposition: inline; filename="curriculo-' . ($nomeLimpo ?: 'candidato') . '.pdf"');
    header('Content-Length: ' . filesize($caminho));
    header('X-Content-Type-Options: nosniff');
    readfile($caminho);
    exit;
}

erro('Método não permitido.', 405);
