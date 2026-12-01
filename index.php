
//É o ponto de entrada da API. Recebe as requisições HTTP, identifica o método 
//(GET, POST, PUT ou DELETE) e a rota solicitada, e encaminha a execução para o 
//controlador responsável.
<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/helpers/response.php';
require_once __DIR__ . '/helpers/auth.php';
require_once __DIR__ . '/controllers/AuthController.php';
require_once __DIR__ . '/controllers/TutorController.php';
require_once __DIR__ . '/controllers/PetController.php';

$method = $_SERVER['REQUEST_METHOD'];

$requestPath = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$scriptName = $_SERVER['SCRIPT_NAME'];

// Remove o caminho do index.php para identificar a rota corretamente
$path = str_replace($scriptName, '', $requestPath);

// Se a rota ficar vazia, considera a raiz
if ($path === '') {
    $path = '/';
}

try {
    $pdo = getConnection();

    // Rota pública
if ($method === 'POST' && $path === '/login') {
    AuthController::login($pdo);
    exit;
}

    // Rotas protegidas por token
    $sessao = autenticar($pdo);

    if ($method === 'POST' && $path === '/logout') {
        AuthController::logout($pdo, $sessao['token']);
    }

    // --- ROTAS DE TUTORES (6 rotas) ---
    if ($path === '/tutores') {
        if ($method === 'GET') {
            TutorController::listar($pdo);
        } elseif ($method === 'POST') {
            TutorController::criar($pdo);
        } else {
            jsonResponse(405, ['erro' => 'Método não permitido.']);
        }
    }

    if (preg_match('#^/tutores/(\d+)$#', $path, $matches)) {
        $id = (int)$matches[1];
        if ($method === 'GET') {
            TutorController::buscarPorId($pdo, $id);
        } elseif ($method === 'PUT') {
            TutorController::atualizar($pdo, $id);
        } elseif ($method === 'DELETE') {
            TutorController::deletar($pdo, $id);
        } else {
            jsonResponse(405, ['erro' => 'Método não permitido.']);
        }
    }

    if (preg_match('#^/tutores/(\d+)/pets$#', $path, $matches)) {
        if ($method === 'GET') {
            TutorController::listarPetsDoTutor($pdo, (int)$matches[1]);
        } else {
            jsonResponse(405, ['erro' => 'Método não permitido.']);
        }
    }

    // --- ROTAS DE PETS (5 rotas) ---
    if ($path === '/pets') {
        if ($method === 'GET') {
            PetController::listar($pdo);
        } elseif ($method === 'POST') {
            PetController::criar($pdo);
        } else {
            jsonResponse(405, ['erro' => 'Método não permitido.']);
        }
    }

    if (preg_match('#^/pets/(\d+)$#', $path, $matches)) {
        $id = (int)$matches[1];
        if ($method === 'GET') {
            PetController::buscarPorId($pdo, $id);
        } elseif ($method === 'PUT') {
            PetController::atualizar($pdo, $id);
        } elseif ($method === 'DELETE') {
            PetController::deletar($pdo, $id);
        } else {
            jsonResponse(405, ['erro' => 'Método não permitido.']);
        }
    }

    jsonResponse(404, ['erro' => 'Rota não encontrada.']);
} catch (PDOException $e) {
    jsonResponse(500, ['erro' => 'Erro interno no banco de dados.']);
}