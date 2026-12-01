//Implementa as operações e regras relacionadas aos animais cadastrados.

<?php
class PetController {
    // 1. GET /pets (com JOIN com tutor e filtro opcional ?especie=)
    public static function listar(PDO $pdo): void {
        $especie = isset($_GET['especie']) ? trim($_GET['especie']) : '';

        $sql = "
            SELECT 
                p.id_pet, p.nome_pet, p.especie, p.raca, p.data_nascimento, p.peso_kg,
                u.id_usuario AS tutor_id, u.nome_usuario AS tutor_nome, u.email_usuario AS tutor_email, u.telefone AS tutor_telefone
            FROM pets p
            INNER JOIN usuarios u ON p.usuario_id = u.id_usuario
        ";

        $params = [];
        if ($especie !== '') {
            $sql .= " WHERE p.especie = :especie";
            $params[':especie'] = $especie;
        }

        $sql .= " ORDER BY p.id_pet ASC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        jsonResponse(200, $stmt->fetchAll());
    }

    // 2. GET /pets/{id}
    public static function buscarPorId(PDO $pdo, int $id): void {
        $stmt = $pdo->prepare("
            SELECT 
                p.id_pet, p.nome_pet, p.especie, p.raca, p.data_nascimento, p.peso_kg,
                u.id_usuario AS tutor_id, u.nome_usuario AS tutor_nome, u.email_usuario AS tutor_email, u.telefone AS tutor_telefone
            FROM pets p
            INNER JOIN usuarios u ON p.usuario_id = u.id_usuario
            WHERE p.id_pet = :id
        ");
        $stmt->execute([':id' => $id]);
        $pet = $stmt->fetch();

        if (!$pet) {
            jsonResponse(404, ['erro' => 'Pet não encontrado.']);
        }

        jsonResponse(200, $pet);
    }

    // 3. POST /pets
    public static function criar(PDO $pdo): void {
        $body = getJsonBody();
        $erros = self::validarDados($body);

        if (!empty($erros)) {
            jsonResponse(422, ['erro' => 'Dados inválidos.', 'detalhes' => $erros]);
        }

        // Verifica se o tutor existe e tem perfil de tutor (ou existe no banco)
        $stmtTutor = $pdo->prepare("SELECT id_usuario FROM usuarios WHERE id_usuario = :id");
        $stmtTutor->execute([':id' => (int)$body['usuario_id']]);
        if (!$stmtTutor->fetch()) {
            jsonResponse(404, ['erro' => 'Tutor (usuario_id) não encontrado.']);
        }

        // Verifica conflito (409): mesmo tutor não pode ter dois pets com o mesmo nome e espécie
        $stmtDup = $pdo->prepare("SELECT id_pet FROM pets WHERE nome_pet = :nome AND especie = :especie AND usuario_id = :uid");
        $stmtDup->execute([
            ':nome'    => trim($body['nome_pet']),
            ':especie' => trim($body['especie']),
            ':uid'     => (int)$body['usuario_id']
        ]);
        if ($stmtDup->fetch()) {
            jsonResponse(409, ['erro' => 'Este tutor já possui um pet cadastrado com este nome e espécie.']);
        }

        $stmt = $pdo->prepare("
            INSERT INTO pets (nome_pet, especie, raca, data_nascimento, peso_kg, usuario_id)
            VALUES (:nome_pet, :especie, :raca, :data_nascimento, :peso_kg, :usuario_id)
        ");
        $stmt->execute([
            ':nome_pet'        => trim($body['nome_pet']),
            ':especie'         => trim($body['especie']),
            ':raca'            => isset($body['raca']) && trim($body['raca']) !== '' ? trim($body['raca']) : null,
            ':data_nascimento' => $body['data_nascimento'],
            ':peso_kg'         => (float)$body['peso_kg'],
            ':usuario_id'      => (int)$body['usuario_id']
        ]);

        $novoId = (int)$pdo->lastInsertId();
        self::buscarPorId($pdo, $novoId);
    }

    // 4. PUT /pets/{id}
    public static function atualizar(PDO $pdo, int $id): void {
        $stmtExiste = $pdo->prepare("SELECT id_pet FROM pets WHERE id_pet = :id");
        $stmtExiste->execute([':id' => $id]);
        if (!$stmtExiste->fetch()) {
            jsonResponse(404, ['erro' => 'Pet não encontrado.']);
        }

        $body = getJsonBody();
        $erros = self::validarDados($body);

        if (!empty($erros)) {
            jsonResponse(422, ['erro' => 'Dados inválidos.', 'detalhes' => $erros]);
        }

        $stmtTutor = $pdo->prepare("SELECT id_usuario FROM usuarios WHERE id_usuario = :id");
        $stmtTutor->execute([':id' => (int)$body['usuario_id']]);
        if (!$stmtTutor->fetch()) {
            jsonResponse(404, ['erro' => 'Tutor (usuario_id) não encontrado.']);
        }

        // Conflito 409 ao atualizar para nome/espécie já existentes no mesmo tutor (ignorando o próprio ID)
        $stmtDup = $pdo->prepare("SELECT id_pet FROM pets WHERE nome_pet = :nome AND especie = :especie AND usuario_id = :uid AND id_pet != :id");
        $stmtDup->execute([
            ':nome'    => trim($body['nome_pet']),
            ':especie' => trim($body['especie']),
            ':uid'     => (int)$body['usuario_id'],
            ':id'      => $id
        ]);
        if ($stmtDup->fetch()) {
            jsonResponse(409, ['erro' => 'Este tutor já possui outro pet cadastrado com este nome e espécie.']);
        }

        $stmt = $pdo->prepare("
            UPDATE pets
            SET nome_pet = :nome_pet, especie = :especie, raca = :raca,
                data_nascimento = :data_nascimento, peso_kg = :peso_kg, usuario_id = :usuario_id
            WHERE id_pet = :id
        ");
        $stmt->execute([
            ':nome_pet'        => trim($body['nome_pet']),
            ':especie'         => trim($body['especie']),
            ':raca'            => isset($body['raca']) && trim($body['raca']) !== '' ? trim($body['raca']) : null,
            ':data_nascimento' => $body['data_nascimento'],
            ':peso_kg'         => (float)$body['peso_kg'],
            ':usuario_id'      => (int)$body['usuario_id'],
            ':id'              => $id
        ]);

        self::buscarPorId($pdo, $id);
    }

    // 5. DELETE /pets/{id}
    public static function deletar(PDO $pdo, int $id): void {
        $stmt = $pdo->prepare("DELETE FROM pets WHERE id_pet = :id");
        $stmt->execute([':id' => $id]);

        if ($stmt->rowCount() === 0) {
            jsonResponse(404, ['erro' => 'Pet não encontrado.']);
        }

        jsonResponse(200, ['mensagem' => 'Pet removido com sucesso.']);
    }

    private static function validarDados(array $dados): array {
        $erros = [];

        if (empty(trim($dados['nome_pet'] ?? ''))) {
            $erros[] = 'O campo nome_pet é obrigatório.';
        }

        if (empty(trim($dados['especie'] ?? ''))) {
            $erros[] = 'O campo especie é obrigatório.';
        }

        if (empty($dados['data_nascimento'])) {
            $erros[] = 'O campo data_nascimento é obrigatório.';
        } else {
            $d = DateTime::createFromFormat('Y-m-d', $dados['data_nascimento']);
            if (!$d || $d->format('Y-m-d') !== $dados['data_nascimento']) {
                $erros[] = 'O campo data_nascimento deve estar no formato YYYY-MM-DD.';
            } elseif ($d > new DateTime()) {
                $erros[] = 'A data_nascimento não pode ser uma data futura.';
            }
        }

        if (!isset($dados['peso_kg']) || !is_numeric($dados['peso_kg']) || (float)$dados['peso_kg'] <= 0) {
            $erros[] = 'O campo peso_kg é obrigatório e deve ser um número maior que zero.';
        }

        if (!isset($dados['usuario_id']) || !filter_var($dados['usuario_id'], FILTER_VALIDATE_INT) || (int)$dados['usuario_id'] <= 0) {
            $erros[] = 'O campo usuario_id é obrigatório e deve ser um inteiro válido.';
        }

        return $erros;
    }
}