<?php
// Retorna o usuário autenticado na sessão atual (ou null).

require_once __DIR__ . '/_bootstrap.php';

sucesso(['usuario' => usuarioLogado()]);
