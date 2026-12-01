//Implementa as operações e regras relacionadas aos tutores.

<?php
class TutorController {
    // 1. GET /tutores - Lista todos os tutores (id_perfil = 2)
    public static function listar(PDO $pdo): void {
        $stmt = $pdo->query("
            SELECT id_usuario, nome_usuario, email_usuario, telefone
            FROM usuarios
            WHERE id_perfil = 2
            ORDER BY id_usuario ASC
        ");
        jsonResponse(200, $stmt->fetchAll());
    }

    // 2. GET /tutores/{id} - Busca um tutor específico
    public static function buscarPorId(PDO $pdo, int $id): void {
        $stmt = $pdo->prepare("
            SELECT id_usuario, nome_usuario, email_usuario, telefone
            FROM usuarios
            WHERE id_usuario = :id AND id_perfil = 2
        ");
        $stmt->execute([':id' => $id]);
        $tutor = $stmt->fetch();

        if (!$tutor) {
            jsonResponse(404, ['erro' => 'Tutor não encontrado.']);
        }

        jsonResponse(200, $tutor);
    }

    // 3. GET /tutores/{id}/pets - Lista os pets de um tutor específico
    public static function listarPetsDoTutor(PDO $pdo, int $id): void {
        $stmtTutor = $pdo->prepare("SELECT id_usuario FROM usuarios WHERE id_usuario = :id AND id_perfil = 2");
        $stmtTutor->execute([':id' => $id]);
        if (!$stmtTutor->fetch()) {
            jsonResponse(404, ['erro' => 'Tutor não encontrado.']);
        }

        $stmt = $pdo->prepare("
            SELECT id_pet, nome_pet, especie, raca, data_nascimento, peso_kg
            FROM pets
            WHERE usuario_id = :id
            ORDER BY id_pet ASC
        ");
        $stmt->execute([':id' => $id]);
        jsonResponse(200, $stmt->fetchAll());
    }

    // 4. POST /tutores - Cria um novo tutor
    public static function criar(PDO $pdo): void {
        $body = getJsonBody();
        $erros = self::validarDados($body, true);

        if (!empty($erros)) {
            jsonResponse(422, ['erro' => 'Dados inválidos.', 'detalhes' => $erros]);
        }

        // Conflito 409: E-mail já cadastrado
        $stmtEmail = $pdo->prepare("SELECT id_usuario FROM usuarios WHERE email_usuario = :email");
        $stmtEmail->execute([':email' => trim($body['email_usuario'])]);
        if ($stmtEmail->fetch()) {
            jsonResponse(409, ['erro' => 'Já existe um usuário cadastrado com este e-mail.']);
        }

        $hash = password_hash($body['senha'], PASSWORD_DEFAULT);

        $stmt = $pdo->prepare("
            INSERT INTO usuarios (nome_usuario, email_usuario, telefone, senha_hash, id_perfil)
            VALUES (:nome, :email, :telefone, :hash, 2)
        ");
        $stmt->execute([
            ':nome'     => trim($body['nome_usuario']),
            ':email'    => trim($body['email_usuario']),
            ':telefone' => isset($body['telefone']) && trim($body['telefone']) !== '' ? trim($body['telefone']) : null,
            ':hash'     => $hash
        ]);

        $novoId = (int)$pdo->lastInsertId();
        $stmtNovo = $pdo->prepare("SELECT id_usuario, nome_usuario, email_usuario, telefone FROM usuarios WHERE id_usuario = :id");
        $stmtNovo->execute([':id' => $novoId]);

        jsonResponse(201, $stmtNovo->fetch());
    }

    // 5. PUT /tutores/{id} - Atualiza os dados de um tutor
    public static function atualizar(PDO $pdo, int $id): void {
        $stmtExiste = $pdo->prepare("SELECT id_usuario FROM usuarios WHERE id_usuario = :id AND id_perfil = 2");
        $stmtExiste->execute([':id' => $id]);
        if (!$stmtExiste->fetch()) {
            jsonResponse(404, ['erro' => 'Tutor não encontrado.']);
        }

        $body = getJsonBody();
        $erros = self::validarDados($body, false);

        if (!empty($erros)) {
            jsonResponse(422, ['erro' => 'Dados inválidos.', 'detalhes' => $erros]);
        }

        // Conflito 409: E-mail já em uso por outro usuário
        $stmtEmail = $pdo->prepare("SELECT id_usuario FROM usuarios WHERE email_usuario = :email AND id_usuario != :id");
        $stmtEmail->execute([
            ':email' => trim($body['email_usuario']),
            ':id'    => $id
        ]);
        if ($stmtEmail->fetch()) {
            jsonResponse(409, ['erro' => 'Este e-mail já está sendo utilizado por outro usuário.']);
        }

        if (!empty($body['senha'])) {
            $stmt = $pdo->prepare("
                UPDATE usuarios
                SET nome_usuario = :nome, email_usuario = :email, telefone = :telefone, senha_hash = :hash
                WHERE id_usuario = :id AND id_perfil = 2
            ");
            $stmt->execute([
                ':nome'     => trim($body['nome_usuario']),
                ':email'    => trim($body['email_usuario']),
                ':telefone' => isset($body['telefone']) && trim($body['telefone']) !== '' ? trim($body['telefone']) : null,
                ':hash'     => password_hash($body['senha'], PASSWORD_DEFAULT),
                ':id'       => $id
            ]);
        } else {
            $stmt = $pdo->prepare("
                UPDATE usuarios
                SET nome_usuario = :nome, email_usuario = :email, telefone = :telefone
                WHERE id_usuario = :id AND id_perfil = 2
            ");
            $stmt->execute([
                ':nome'     => trim($body['nome_usuario']),
                ':email'    => trim($body['email_usuario']),
                ':telefone' => isset($body['telefone']) && trim($body['telefone']) !== '' ? trim($body['telefone']) : null,
                ':id'       => $id
            ]);
        }

        self::buscarPorId($pdo, $id);
    }

    // 6. DELETE /tutores/{id} - Remove um tutor (respeitando ON DELETE RESTRICT dos pets)
    public static function deletar(PDO $pdo, int $id): void {
        $stmtExiste = $pdo->prepare("SELECT id_usuario FROM usuarios WHERE id_usuario = :id AND id_perfil = 2");
        $stmtExiste->execute([':id' => $id]);
        if (!$stmtExiste->fetch()) {
            jsonResponse(404, ['erro' => 'Tutor não encontrado.']);
        }

        // Verifica se possui pets vinculados (409 Conflict)
        $stmtPets = $pdo->prepare("SELECT COUNT(*) FROM pets WHERE usuario_id = :id");
        $stmtPets->execute([':id' => $id]);
        if ((int)$stmtPets->fetchColumn() > 0) {
            jsonResponse(409, ['erro' => 'Não é possível excluir este tutor pois ele possui pets cadastrados.']);
        }

        $stmt = $pdo->prepare("DELETE FROM usuarios WHERE id_usuario = :id AND id_perfil = 2");
        $stmt->execute([':id' => $id]);

        jsonResponse(200, ['mensagem' => 'Tutor removido com sucesso.']);
    }

    private static function validarDados(array $dados, bool $senhaObrigatoria): array {
        $erros = [];

        if (empty(trim($dados['nome_usuario'] ?? ''))) {
            $erros[] = 'O campo nome_usuario é obrigatório.';
        }

        $email = trim($dados['email_usuario'] ?? '');
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $erros[] = 'O campo email_usuario é obrigatório e deve ser um e-mail válido.';
        }

        if ($senhaObrigatoria && strlen($dados['senha'] ?? '') < 6) {
            $erros[] = 'O campo senha é obrigatório e deve ter pelo menos 6 caracteres.';
        } elseif (!$senhaObrigatoria && isset($dados['senha']) && $dados['senha'] !== '' && strlen($dados['senha']) < 6) {
            $erros[] = 'A nova senha deve ter pelo menos 6 caracteres.';
        }

        return $erros;
    }
}