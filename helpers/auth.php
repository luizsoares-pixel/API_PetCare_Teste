//Reúne funções de apoio utilizadas na proteção dos endpoints.

<?php
function autenticar(PDO $pdo): array {
    $headers = getallheaders();
    $authHeader = $headers['Authorization'] ?? $headers['authorization'] ?? '';

    if (!preg_match('/Bearer\s(\S+)/', $authHeader, $matches)) {
        jsonResponse(401, ['erro' => 'Token de autenticação não fornecido.']);
    }

    $token = $matches[1];

    $stmt = $pdo->prepare("
        SELECT t.id_token, t.token, t.expira_em, u.id_usuario, u.nome_usuario, u.email_usuario, p.tipo AS perfil
        FROM tokens t
        INNER JOIN usuarios u ON t.usuario_id = u.id_usuario
        INNER JOIN perfil p ON u.id_perfil = p.perfil_id
        WHERE t.token = :token
    ");
    $stmt->execute([':token' => $token]);
    $sessao = $stmt->fetch();

    if (!$sessao) {
        jsonResponse(401, ['erro' => 'Token inválido.']);
    }

    if (strtotime($sessao['expira_em']) < time()) {
        $del = $pdo->prepare("DELETE FROM tokens WHERE id_token = :id");
        $del->execute([':id' => $sessao['id_token']]);
        jsonResponse(401, ['erro' => 'Token expirado. Faça login novamente.']);
    }

    return $sessao;
}