//Centraliza funções auxiliares para retornar respostas da API em JSON e utilizar códigos HTTP apropriados.

<?php
function jsonResponse(int $statusCode, array $data): void {
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function getJsonBody(): array {
    $raw = file_get_contents('php://input');
    if (empty($raw)) {
        return [];
    }
    $data = json_decode($raw, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        jsonResponse(400, ['erro' => 'JSON malformado no corpo da requisição.']);
    }
    return is_array($data) ? $data : [];
}