<?php
// Denuncia uma vaga.   POST {"vaga_id": 1, "motivo": "...", "descricao": "..."}
// Com 3 denúncias de profissionais diferentes, a vaga é suspensa até análise.

require_once __DIR__ . '/_bootstrap.php';

exigirMetodo('POST');
$profissional = exigirLogin('profissional');
$dados = corpoJson();

$vagaId = (int) ($dados['vaga_id'] ?? 0);
$motivo = campo($dados, 'motivo', true);
if (!in_array($motivo, ['Pede pagamento ou taxa', 'Golpe ou fraude', 'Vaga falsa ou enganosa', 'Conteúdo ofensivo', 'Outro'], true)) {
    erro('Motivo inválido.', 422);
}
$descricao = mb_substr(campo($dados, 'descricao'), 0, 500) ?: null;

$stmt = $pdo->prepare('SELECT id FROM vagas WHERE id = ?');
$stmt->execute([$vagaId]);
if (!$stmt->fetch()) {
    erro('Vaga não encontrada.', 404);
}

try {
    $pdo->prepare('INSERT INTO denuncias (vaga_id, profissional_id, motivo, descricao) VALUES (?, ?, ?, ?)')
        ->execute([$vagaId, $profissional['perfil_id'], $motivo, $descricao]);
} catch (PDOException $e) {
    if ($e->getCode() === '23000') {
        erro('Você já denunciou esta vaga.', 409);
    }
    throw $e;
}

$stmt = $pdo->prepare('SELECT COUNT(*) FROM denuncias WHERE vaga_id = ?');
$stmt->execute([$vagaId]);
if ((int) $stmt->fetchColumn() >= 3) {
    $pdo->prepare('UPDATE vagas SET status = "Suspensa" WHERE id = ? AND status = "Aberta"')->execute([$vagaId]);
}

sucesso();
