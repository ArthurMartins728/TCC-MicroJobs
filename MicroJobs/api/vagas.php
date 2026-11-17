<?php
// Lista, publica e remove vagas.
//   GET    api/vagas.php                -> vagas abertas (busca pública)
//   GET    api/vagas.php?minhas=1       -> vagas da empresa logada
//   POST   api/vagas.php                -> publica uma vaga (empresa logada)
//   DELETE api/vagas.php?id=1           -> remove uma vaga da empresa logada

require_once __DIR__ . '/_bootstrap.php';

$metodo = $_SERVER['REQUEST_METHOD'];

if ($metodo === 'GET') {
    $usuario = usuarioLogado();

    if (isset($_GET['minhas'])) {
        $empresa = exigirLogin('empresa');
        $stmt = $pdo->prepare(
            'SELECT v.*, e.nome_fantasia, e.tem_cnpj, e.cnpj_verificado,
                    (SELECT COUNT(*) FROM candidaturas c WHERE c.vaga_id = v.id) AS total_candidatos
             FROM vagas v
             JOIN empresas e ON e.id = v.empresa_id
             WHERE v.empresa_id = ?
             ORDER BY v.data_publicacao DESC'
        );
        $stmt->execute([$empresa['perfil_id']]);
        sucesso(['vagas' => $stmt->fetchAll()]);
    }

    $cargo = trim((string) ($_GET['cargo'] ?? ''));
    $local = trim((string) ($_GET['local'] ?? ''));
    $categoria = trim((string) ($_GET['categoria'] ?? ''));
    $idVaga = (int) ($_GET['id'] ?? 0);

    $sql =
        'SELECT v.*, e.nome_fantasia, e.tem_cnpj, e.cnpj_verificado,
                (SELECT COUNT(*) FROM candidaturas c WHERE c.vaga_id = v.id) AS total_candidatos
         FROM vagas v
         JOIN empresas e ON e.id = v.empresa_id
         WHERE v.status = "Aberta"
           AND (v.prazo_inscricao IS NULL OR v.prazo_inscricao >= CURDATE())
           AND v.titulo LIKE ?
           AND v.localizacao LIKE ?
           AND (? = \'\' OR v.categoria = ?)
           AND (? = 0 OR v.id = ?)
         ORDER BY v.data_publicacao DESC';
    $stmt = $pdo->prepare($sql);
    $stmt->execute(['%' . $cargo . '%', '%' . $local . '%', $categoria, $categoria, $idVaga, $idVaga]);
    $vagas = $stmt->fetchAll();

    // Marca as vagas em que o profissional logado já se candidatou.
    if ($usuario !== null && $usuario['tipo'] === 'profissional' && $usuario['perfil_id'] !== null) {
        $stmt = $pdo->prepare('SELECT vaga_id FROM candidaturas WHERE profissional_id = ?');
        $stmt->execute([$usuario['perfil_id']]);
        $inscritas = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
        foreach ($vagas as &$vaga) {
            $vaga['ja_candidatado'] = in_array((int) $vaga['id'], $inscritas, true);
        }
        unset($vaga);
    }

    // O WhatsApp da empresa só é entregue a quem está logado.
    if ($usuario === null) {
        $vagas = array_map(function ($v) {
            unset($v['whatsapp']);
            return $v;
        }, $vagas);
    }

    sucesso(['vagas' => $vagas]);
}

if ($metodo === 'POST') {
    $empresa = exigirLogin('empresa');
    $dados = corpoJson();

    // Contas novas sem CNPJ verificado: no máximo 2 vagas abertas nos primeiros 7 dias.
    $q = $pdo->prepare(
        'SELECT e.cnpj_verificado, u.data_cadastro >= DATE_SUB(NOW(), INTERVAL 7 DAY) AS conta_nova,
                (SELECT COUNT(*) FROM vagas v WHERE v.empresa_id = e.id AND v.status = "Aberta") AS abertas
         FROM empresas e JOIN usuarios u ON u.id = e.usuario_id WHERE e.id = ?'
    );
    $q->execute([$empresa['perfil_id']]);
    $info = $q->fetch();
    if (!$info) {
        // A sessão aponta para uma empresa que não existe mais no banco (ex.: dados apagados com a sessão aberta).
        unset($_SESSION['microvibe_usuario']);
        erro('Sua sessão está desatualizada. Saia, faça login novamente (ou cadastre a empresa de novo) e publique a vaga.', 401);
    }
    if ($info && !(int) $info['cnpj_verificado'] && (int) $info['conta_nova'] && (int) $info['abertas'] >= 2) {
        erro('Contas novas sem CNPJ verificado podem ter até 2 vagas abertas nos primeiros 7 dias. Exclua uma vaga ou aguarde.', 429);
    }

    $modalidade = campo($dados, 'modalidade') ?: 'Presencial';
    if (!in_array($modalidade, ['Presencial', 'Híbrido', 'Remoto'], true)) {
        erro('Modalidade inválida.', 422);
    }

    $contrato = campo($dados, 'tipo_contrato') ?: 'CLT';
    if (!in_array($contrato, ['CLT', 'PJ', 'Estágio', 'Temporário', 'Meio período', 'Freelancer'], true)) {
        erro('Tipo de contrato inválido.', 422);
    }
    $quantidade = max(1, min(999, (int) ($dados['quantidade'] ?? 1)));

    $prazo = campo($dados, 'prazo_inscricao');
    if ($prazo !== '') {
        $data = DateTime::createFromFormat('Y-m-d', $prazo);
        if (!$data || $data->format('Y-m-d') !== $prazo) {
            erro('Prazo de inscrição inválido.', 422);
        }
        $hoje = (new DateTime('now', new DateTimeZone('America/Sao_Paulo')))->format('Y-m-d');
        if ($prazo < $hoje) {
            erro('O prazo de inscrição não pode estar no passado.', 422);
        }
    }
    $whatsapp = preg_replace('/\D/', '', campo($dados, 'whatsapp'));
    if ($whatsapp !== '' && !preg_match('/^\d{10,13}$/', $whatsapp)) {
        erro('WhatsApp inválido. Informe o DDD e o número.', 422);
    }

    $stmt = $pdo->prepare(
        'INSERT INTO vagas (empresa_id, titulo, categoria, tipo_contrato, faixa_salarial, jornada, quantidade,
                            cep, endereco, localizacao, modalidade, descricao, requisitos, beneficios, prazo_inscricao, whatsapp)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([
        $empresa['perfil_id'],
        campo($dados, 'titulo', true),
        campo($dados, 'categoria') ?: 'Outros',
        $contrato,
        campo($dados, 'faixa_salarial') ?: 'A combinar',
        campo($dados, 'jornada') ?: null,
        $quantidade,
        campo($dados, 'cep') ?: null,
        campo($dados, 'endereco') ?: null,
        campo($dados, 'localizacao', true),
        $modalidade,
        campo($dados, 'descricao', true),
        campo($dados, 'requisitos') ?: null,
        campo($dados, 'beneficios') ?: null,
        $prazo ?: null,
        $whatsapp ?: null,
    ]);

    sucesso(['vaga_id' => (int) $pdo->lastInsertId()]);
}

if ($metodo === 'DELETE') {
    $empresa = exigirLogin('empresa');
    $id = (int) ($_GET['id'] ?? 0);
    if ($id <= 0) {
        erro('Informe o id da vaga.', 422);
    }

    $stmt = $pdo->prepare('DELETE FROM vagas WHERE id = ? AND empresa_id = ?');
    $stmt->execute([$id, $empresa['perfil_id']]);

    if ($stmt->rowCount() === 0) {
        erro('Vaga não encontrada para esta empresa.', 404);
    }

    sucesso();
}

erro('Método não permitido.', 405);
