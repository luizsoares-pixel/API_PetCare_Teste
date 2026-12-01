
//Concentra as operações relacionadas à autenticação de usuários.

<?php
class AuthController {
    public static function login(PDO $pdo): void {
        $body = getJsonBody();
        $email = trim($body['email_usuario'] ?? '');
        $senha = $body['senha'] ?? '';

        if ($email === '' || $senha === '') {
            jsonResponse(400, ['erro' => 'Email e senha são obrigatórios.']);
        }

        $stmt = $pdo->prepare("SELECT id_usuario, nome_usuario, email_usuario, senha_hash FROM usuarios WHERE email_usuario = :email");
        $stmt->execute([':email' => $email]);
        $usuario = $stmt->fetch();

        if (!$usuario || !password_verify($senha, $usuario['senha_hash'])) {
            jsonResponse(401, ['erro' => 'Credenciais inválidas.']);
        }

        $token = bin2hex(random_bytes(32));
        $expiraEm = date('Y-m-d H:i:s', strtotime('+2 hours'));

        $insert = $pdo->prepare("INSERT INTO tokens (token, expira_em, usuario_id) VALUES (:token, :expira_em, :usuario_id)");
        $insert->execute([
            ':token'      => $token,
            ':expira_em'  => $expiraEm,
            ':usuario_id' => $usuario['id_usuario']
        ]);

        jsonResponse(200, [
            'mensagem'  => 'Login realizado com sucesso.',
            'token'     => $token,
            'expira_em' => $expiraEm
        ]);
    }

    public static function logout(PDO $pdo, string $token): void {
        $stmt = $pdo->prepare("DELETE FROM tokens WHERE token = :token");
        $stmt->execute([':token' => $token]);
        jsonResponse(200, ['mensagem' => 'Logout realizado com sucesso.']);
    }
}