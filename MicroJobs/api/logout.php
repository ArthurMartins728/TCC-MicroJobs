<?php
// Encerra a sessão do usuário.

require_once __DIR__ . '/_bootstrap.php';

$_SESSION = [];
session_destroy();

sucesso();
