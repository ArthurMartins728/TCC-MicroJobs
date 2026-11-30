<?php
// Candidaturas e andamento da contratação.
//   GET  api/candidaturas.php  -> profissional: suas candidaturas, com o andamento
//                              -> contratante: candidatos das suas vagas (SEM telefone e e-mail)
//   POST {"vaga_id":1,"mensagem":"...","aceite":true}  -> profissional se candidata
//   POST {"acao":"ver","id":5}                         -> contratante abre o perfil completo (libera o contato e marca como "Vista")
//   POST {"acao":"status","id":5,"status":"Entrevista"} -> contratante muda o andamento (o candidato recebe um e-mail)

require_once __DIR__ . '/_bootstrap.php';
require_once __DIR__ . '/_email.php';

const STATUS_DO_CONTRATANTE = ['Em análise', 'Entrevista', 'Contratado', 'Não selecionado'];

// Busca uma candidatura garantindo que ela pertence a uma vaga desta empresa.
function candidaturaDaEmpresa(PDO $pdo, int $id, int $empresaId): array
{
    $stmt = $pdo->prepare(
        'SELECT c.id, c.status, c.mensagem, c.data_candidatura, c.visto_em, v.titulo,
                p.nome_completo, p.area_atuacao, p.resumo, p.escolaridade, p.experiencias, p.disponibilidade,
                p.cidade, p.uf, p.bairro, p.telefone,
                (p.curriculo_path IS NOT NULL AND p.curriculo_path <> "") AS tem_curriculo,
                u.email
         FROM candidaturas c
         JOIN vagas v ON v.id = c.vaga_id
         JOIN profissionais p ON p.id = c.profissional_id
         JOIN usuarios u ON u.id = p.usuario_id
         WHERE c.id = ? AND v.empresa_id = ?'
    );
    $stmt->execute([$id, $empresaId]);
    $candidatura = $stmt->fetch();
    if (!$candidatura) {
        erro('Candidatura não encontrada.', 404);
    }
    return $candidatura;
}

function avisarCandidato(string $email, string $nome, string $vaga, string $empresa, string $status): void
{
    $h = fn(string $t): string => htmlspecialchars($t, ENT_QUOTES, 'UTF-8');
    $frases = [
        'Em análise' => 'Sua candidatura está <b>em análise</b> por ' . $h($empresa) . '.',
        'Entrevista' => $h($empresa) . ' <b>quer conversar com você</b>! Fique de olho no WhatsApp e no telefone.',
        'Contratado' => $h($empresa) . ' <b>escolheu você para a vaga</b>. Parabéns!',
        'Não selecionado' => $h($empresa) . ' seguiu com outro candidato desta vez. Continue tentando: novas vagas aparecem todos os dias.',
    ];
    $html = '<div style="font-family:Arial,sans-serif;max-width:480px">'
        . '<h2>Atualização da sua candidatura</h2>'
        . '<p>Olá, ' . $h($nome) . '!</p>'
        . '<p>Sobre a vaga de <b>' . $h($vaga) . '</b>: ' . ($frases[$status] ?? '') . '</p>'
        . '<p><a href="' . urlBase() . '/login.html" style="background:#0f766e;color:#fff;padding:12px 22px;border-radius:999px;text-decoration:none;font-weight:bold;display:inline-block">Ver minhas candidaturas</a></p>'
        . '</div>';
    try {
        enviarEmail($email, 'Atualização da sua candidatura — MicroJobs', $html);
    } catch (Throwable $e) {
        error_log('MicroJobs aviso de candidatura: ' . $e->getMessage());
    }
}

$metodo = $_SERVER['REQUEST_METHOD'];

if ($metodo === 'GET') {
    $usuario = exigirLogin();

    if ($usuario['tipo'] === 'profissional') {
        $stmt = $pdo->prepare(
            'SELECT c.id, c.status, c.mensagem, c.data_candidatura, c.visto_em, c.atualizado_em,
                    v.id AS vaga_id, v.titulo, v.localizacao, v.modalidade, v.faixa_salarial,
                    e.nome_fantasia
             FROM candidaturas c
             JOIN vagas v ON v.id = c.vaga_id
             JOIN empresas e ON e.id = v.empresa_id
             WHERE c.profissional_id = ?
             ORDER BY c.data_candidatura DESC'
        );
        $stmt->execute([$usuario['perfil_id']]);
        sucesso(['candidaturas' => $stmt->fetchAll()]);
    }

    // Contratante: a lista NÃO traz telefone nem e-mail. O contato só é liberado em "ver".
    $stmt = $pdo->prepare(
        'SELECT c.id, c.status, c.data_candidatura, c.visto_em,
                v.id AS vaga_id, v.titulo,
                p.nome_completo, p.area_atuacao, p.cidade, p.uf, p.escolaridade
         FROM candidaturas c
         JOIN vagas v ON v.id = c.vaga_id
         JOIN profissionais p ON p.id = c.profissional_id
         WHERE v.empresa_id = ?
         ORDER BY c.data_candidatura DESC'
    );
    $stmt->execute([$usuario['perfil_id']]);
    sucesso(['candidatos' => $stmt->fetchAll()]);
}

if ($metodo === 'POST') {
    $dados = corpoJson();
    $acao = campo($dados, 'acao');

    // --- Contratante abre o perfil completo ---
    if ($acao === 'ver') {
        $usuario = exigirLogin('empresa');
        $id = (int) ($dados['id'] ?? 0);
        $candidato = candidaturaDaEmpresa($pdo, $id, (int) $usuario['perfil_id']);

        if ($candidato['visto_em'] === null) {
            $pdo->prepare('UPDATE candidaturas SET visto_em = NOW(), status = IF(status = "Enviada", "Vista", status) WHERE id = ?')
                ->execute([$id]);
            if ($candidato['status'] === 'Enviada') {
                $candidato['status'] = 'Vista';
            }
        }
        sucesso(['candidato' => $candidato]);
    }

    // --- Contratante muda o andamento ---
    if ($acao === 'status') {
        $usuario = exigirLogin('empresa');
        $id = (int) ($dados['id'] ?? 0);
        $novo = campo($dados, 'status', true);
        if (!in_array($novo, STATUS_DO_CONTRATANTE, true)) {
            erro('Status inválido.', 422);
        }
        $candidato = candidaturaDaEmpresa($pdo, $id, (int) $usuario['perfil_id']);

        if ($candidato['status'] !== $novo) {
            $pdo->prepare('UPDATE candidaturas SET status = ?, atualizado_em = NOW(), visto_em = COALESCE(visto_em, NOW()) WHERE id = ?')
                ->execute([$novo, $id]);
            $emailCandidato = $candidato['email'];
            $nomeCandidato = $candidato['nome_completo'];
            $tituloVaga = $candidato['titulo'];
            $nomeEmpresa = (string) $usuario['nome'];
            responderEDepois(['status' => $novo], function () use ($emailCandidato, $nomeCandidato, $tituloVaga, $nomeEmpresa, $novo) {
                avisarCandidato($emailCandidato, $nomeCandidato, $tituloVaga, $nomeEmpresa, $novo);
            });
        }
        sucesso(['status' => $novo]);
    }

    // --- Profissional se candidata ---
    $usuario = exigirLogin('profissional');
    $vagaId = (int) ($dados['vaga_id'] ?? 0);
    if ($vagaId <= 0) {
        erro('Informe a vaga.', 422);
    }
    if (!filter_var($dados['aceite'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
        erro('Para se candidatar, confirme que está ciente de que seus dados serão vistos pelo contratante.', 422);
    }
    $mensagem = mb_substr(campo($dados, 'mensagem'), 0, 300);

    $stmt = $pdo->prepare('SELECT id FROM vagas WHERE id = ? AND status = "Aberta" AND (prazo_inscricao IS NULL OR prazo_inscricao >= CURDATE())');
    $stmt->execute([$vagaId]);
    if (!$stmt->fetch()) {
        erro('Vaga não encontrada, encerrada ou com prazo expirado.', 404);
    }

    try {
        $stmt = $pdo->prepare('INSERT INTO candidaturas (vaga_id, profissional_id, mensagem) VALUES (?, ?, ?)');
        $stmt->execute([$vagaId, $usuario['perfil_id'], $mensagem !== '' ? $mensagem : null]);
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {
            erro('Você já se candidatou a esta vaga.', 409);
        }
        throw $e;
    }

    sucesso(['candidatura_id' => (int) $pdo->lastInsertId()]);
}

erro('Método não permitido.', 405);
