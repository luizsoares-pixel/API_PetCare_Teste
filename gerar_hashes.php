//Script de apoio para gerar hashes de senhas que podem ser utilizados na preparação dos dados iniciais.

<?php
require_once __DIR__ . '/config/database.php';

$pdo = getConnection();
$hash = password_hash('123456', PASSWORD_DEFAULT);

$stmt = $pdo->prepare("UPDATE usuarios SET senha_hash = :hash");
$stmt->execute([':hash' => $hash]);

echo "Linhas atualizadas: " . $stmt->rowCount() . PHP_EOL;
echo "Hash gerado: " . $hash . PHP_EOL;