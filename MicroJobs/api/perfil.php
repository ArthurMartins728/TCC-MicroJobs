<?php
// Atualiza os dados de perfil do usuário logado.

require_once __DIR__ . '/_bootstrap.php';

exigirMetodo('POST');

$usuario = exigirLogin();
$dados = corpoJson();

if ($usuario['tipo'] === 'profissional') {
    $stmt = $pdo->prepare(
        'UPDATE profissionais
            SET nome_completo = ?, area_atuacao = ?, resumo = ?, escolaridade = ?, experiencias = ?, disponibilidade = ?, telefone = ?,
                cep = ?, rua = ?, numero_complemento = ?, bairro = ?, cidade = ?, uf = ?
          WHERE id = ?'
    );
    $stmt->execute([
        campo($dados, 'nome_completo', true),
        campo($dados, 'area_atuacao', true),
        campo($dados, 'resumo'),
        mb_substr(campo($dados, 'escolaridade'), 0, 40),
        campo($dados, 'experiencias'),
        mb_substr(campo($dados, 'disponibilidade'), 0, 100),
        campo($dados, 'telefone', true),
        campo($dados, 'cep', true),
        campo($dados, 'rua'),
        campo($dados, 'numero_complemento'),
        campo($dados, 'bairro'),
        campo($dados, 'cidade', true),
        strtoupper(campo($dados, 'uf', true)),
        $usuario['perfil_id'],
    ]);
} else {
    $q = $pdo->prepare('SELECT tem_cnpj FROM empresas WHERE id = ?');
    $q->execute([$usuario['perfil_id']]);
    $temCnpj = (int) $q->fetchColumn() === 1;

    $stmt = $pdo->prepare(
        'UPDATE empresas
            SET razao_social = ?, nome_fantasia = ?, segmento = ?, descricao_cultura = ?, telefone = ?,
                cep = ?, rua = ?, numero_complemento = ?, bairro = ?, cidade = ?, uf = ?
          WHERE id = ?'
    );
    $stmt->execute([
        $temCnpj ? campo($dados, 'razao_social', true) : null,
        campo($dados, 'nome_fantasia', true),
        campo($dados, 'segmento', true),
        campo($dados, 'descricao_cultura'),
        campo($dados, 'telefone', true),
        campo($dados, 'cep', true),
        campo($dados, 'rua'),
        campo($dados, 'numero_complemento'),
        campo($dados, 'bairro'),
        campo($dados, 'cidade', true),
        strtoupper(campo($dados, 'uf', true)),
        $usuario['perfil_id'],
    ]);
}

$_SESSION['microvibe_usuario'] = montarSessao($pdo, (int) $usuario['usuario_id'], $usuario['tipo'], $usuario['email']);

sucesso(['usuario' => $_SESSION['microvibe_usuario']]);
