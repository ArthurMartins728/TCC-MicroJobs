<?php
// Cria uma conta (profissional ou empresa) e já autentica o usuário.

require_once __DIR__ . '/_bootstrap.php';
require_once __DIR__ . '/_email.php';
require_once __DIR__ . '/_validacao.php';

exigirMetodo('POST');

$dados = corpoJson();

$tipo = campo($dados, 'tipo', true);
if (!in_array($tipo, ['profissional', 'empresa'], true)) {
    erro('Tipo de conta inválido.', 422);
}

$email = strtolower(campo($dados, 'email', true));
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    erro('Informe um e-mail válido.', 422);
}

if (!empty(configEmail()['validar_dominio'])) {
    $erroDominio = erroDominioEmail($email);
    if ($erroDominio !== null) {
        erro($erroDominio, 422);
    }
}

$senha = campo($dados, 'senha', true);
if (strlen($senha) < 8) {
    erro('A senha deve ter no mínimo 8 caracteres.', 422);
}

$telefone = campo($dados, 'telefone', true);
$cep = campo($dados, 'cep', true);
$rua = campo($dados, 'rua');
$numeroComplemento = campo($dados, 'numero_complemento');
$bairro = campo($dados, 'bairro');
$cidade = campo($dados, 'cidade', true);
$uf = strtoupper(campo($dados, 'uf', true));

if (campo($dados, 'aceite_termos') !== '1') {
    erro('Você precisa aceitar os Termos de Uso e a Política de Privacidade.', 422);
}

if ($tipo === 'profissional') {
    $cpf = campo($dados, 'cpf', true);
    if (!validarCpf($cpf)) {
        erro('CPF inválido. Confira os números digitados.', 422);
    }
    $cpf = formatarCpf($cpf);
} else {
    // Contratante: com CNPJ (validado e conferido na Receita) ou pessoa física.
    $temCnpj = campo($dados, 'tem_cnpj') !== '0';
    $cnpj = null;
    $razaoSocial = null;
    $cnpjVerificado = false;

    if ($temCnpj) {
        $cnpj = campo($dados, 'cnpj', true);
        if (!validarCnpj($cnpj)) {
            erro('CNPJ inválido. Confira os números digitados.', 422);
        }
        $cnpj = formatarCnpj($cnpj);
        $razaoSocial = campo($dados, 'razao_social', true);

        $ativo = situacaoCnpjAtiva($cnpj);
        if ($ativo === false) {
            erro('Este CNPJ não está ativo na Receita Federal. Se você não tem um CNPJ ativo, escolha "Não tenho CNPJ".', 422);
        }
        $cnpjVerificado = $ativo === true;
    }
}

$stmt = $pdo->prepare('SELECT id FROM usuarios WHERE email = ?');
$stmt->execute([$email]);
if ($stmt->fetch()) {
    erro('Este e-mail já está cadastrado.', 409);
}

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare('INSERT INTO usuarios (tipo, email, senha, email_verificado, aceite_termos_em) VALUES (?, ?, ?, 0, NOW())');
    $stmt->execute([$tipo, $email, password_hash($senha, PASSWORD_DEFAULT)]);
    $usuarioId = (int) $pdo->lastInsertId();

    if ($tipo === 'profissional') {
        $stmt = $pdo->prepare(
            'INSERT INTO profissionais
                (usuario_id, nome_completo, cpf, area_atuacao, resumo, telefone, cep, rua, numero_complemento, bairro, cidade, uf)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $usuarioId,
            campo($dados, 'nome_completo', true),
            $cpf,
            campo($dados, 'area_atuacao', true),
            campo($dados, 'resumo'),
            $telefone,
            $cep,
            $rua,
            $numeroComplemento,
            $bairro,
            $cidade,
            $uf,
        ]);
    } else {
        $stmt = $pdo->prepare(
            'INSERT INTO empresas
                (usuario_id, cnpj, razao_social, tem_cnpj, cnpj_verificado, nome_fantasia, segmento, descricao_cultura, telefone, cep, rua, numero_complemento, bairro, cidade, uf)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $usuarioId,
            $cnpj,
            $razaoSocial,
            $temCnpj ? 1 : 0,
            $cnpjVerificado ? 1 : 0,
            campo($dados, 'nome_fantasia', true),
            campo($dados, 'segmento', true),
            campo($dados, 'descricao_cultura'),
            $telefone,
            $cep,
            $rua,
            $numeroComplemento,
            $bairro,
            $cidade,
            $uf,
        ]);
    }

    $pdo->commit();
} catch (PDOException $e) {
    $pdo->rollBack();
    if ($e->getCode() === '23000') {
        erro('CPF, CNPJ ou e-mail já cadastrado.', 409);
    }
    erro('Não foi possível concluir o cadastro: ' . $e->getMessage(), 500);
}

// A conta só é liberada depois que o e-mail for confirmado (sem login automático).
$link = enviarVerificacao($pdo, $usuarioId, $email);

sucesso(['verificar' => true, 'email' => $email] + infoEnvio($link));
