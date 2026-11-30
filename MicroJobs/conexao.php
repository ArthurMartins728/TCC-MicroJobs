<?php
// Conexão única com o banco de dados do MicroJobs.
// Os valores padrão funcionam no XAMPP/WAMP (usuário root sem senha).
// Para outro ambiente, defina as variáveis de ambiente MICROVIBE_DB_*.

$host = getenv('MICROVIBE_DB_HOST') ?: '127.0.0.1';
$port = getenv('MICROVIBE_DB_PORT') ?: '3306'; // Se o MySQL do XAMPP usa outra porta (ex.: 3307), mude aqui.
$dbname = getenv('MICROVIBE_DB_NAME') ?: 'microvibe_db';
$username = getenv('MICROVIBE_DB_USER') ?: 'root';
$password = getenv('MICROVIBE_DB_PASS') ?: '';

try {
    $pdo = new PDO(
        "mysql:host=$host;port=$port;dbname=$dbname;charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $e) {
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    $dica = '';
    $codigo = (string) $e->getCode();
    if ($codigo === '2002') {
        $dica = ' Dica: o MySQL não está ligado. Abra o XAMPP e clique em Start no módulo MySQL (veja se a porta é a 3306).';
    } elseif ($codigo === '1049') {
        $dica = ' Dica: o banco "' . $dbname . '" não existe. Importe o MicroJobs.sql no phpMyAdmin.';
    } elseif ($codigo === '1045') {
        $dica = ' Dica: usuário ou senha do MySQL incorretos. Ajuste $username/$password em conexao.php.';
    }
    echo json_encode([
        'ok' => false,
        'erro' => 'Erro na conexão com o banco de dados: ' . $e->getMessage() . $dica,
    ], JSON_UNESCAPED_UNICODE);
    exit;
}
