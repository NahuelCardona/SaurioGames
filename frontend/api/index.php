<?php
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");
header("Access-Control-Allow-Credentials: true");
header("Access-Control-Max-Age: 3600");

if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
	http_response_code(200);
	exit();
}

// Helper simple para responder JSON
function send_json($data, $status = 200)
{
	http_response_code($status);
	echo json_encode($data);
}

require_once "Database.php";
require_once "Usuario.php";
require_once "Partida.php";

$database = new Database();
$db = $database->connect();

// Si no hay conexión, respondemos error o
if (!$db) {
	send_json(["message" => "No se pudo conectar a la base de datos"], 500);
	exit();
}

$usuarios = new Usuario($db);
$partida = new Partida($db);

$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
	case 'GET':
		// ?nombre=...  devuelve 1 usuario por nombre o correo. Sin nombre, lista todos
		if (isset($_GET['nombre'])) {
			$nombre = trim((string)($_GET['nombre'] ?? ''));
			if ($nombre === '') {
				send_json(["message" => "Nombre inválido"], 400);
				break;
			}
			$user = $usuarios->getByNombreUsuario($nombre);
			if (!$user) { $user = $usuarios->getByCorreo($nombre); }
			send_json($user ?: ["message" => "Usuario no encontrado"]);
			break;
		}
		$stmt = $usuarios->getAll();
		send_json($stmt->fetchAll(PDO::FETCH_ASSOC));
		break;

	case 'POST':
		$raw = file_get_contents('php://input');
		$input = json_decode($raw, true);
		if (!is_array($input)) {
			send_json(["message" => "JSON inválido"], 400);
			break;
		}

		$action = isset($_GET['action']) ? strtolower($_GET['action']) : null;
		$entity = isset($_GET['entity']) ? strtolower($_GET['entity']) : null;

		if ($action === 'login') {
			try {
				if (!isset($input['nombre_usuario'], $input['contraseña'])) {
					send_json(["message" => "Faltan credenciales"], 400);
					break;
				}
				$identifier = (string)$input['nombre_usuario'];
				$plainPassword = (string)$input['contraseña'];
				$user = $usuarios->getByNombreUsuario($identifier);
				if (!$user) { $user = $usuarios->getByCorreo($identifier); }
				if (!$user) { send_json(["message" => "Usuario o contraseña incorrecta"], 401); break; }
				$stored = $user['contraseña'] ?? '';
				if ($plainPassword === $stored) {
					unset($user['contraseña']);
					send_json($user);
				} else {
					send_json(["message" => "Usuario o contraseña incorrecta"], 401);
				}
			} catch (Throwable $e) {
				send_json(["message" => "Error interno", "error" => $e->getMessage()], 500);
			}
			break;
		}

		if ($entity === 'usuarios') {
			try {
				if (!isset($input['correo'], $input['nombre_usuario'], $input['contraseña'])) {
					send_json(["message" => "Faltan campos requeridos"], 400);
					break;
				}
				$usuarios->correo = (string)$input['correo'];
				$usuarios->nombre_usuario = (string)$input['nombre_usuario'];
				$usuarios->contraseña = (string)$input['contraseña'];
				if ($usuarios->create()) { send_json(["message" => "Usuario creado"], 201); }
				else { send_json(["message" => "Error al crear usuario"], 500); }
			} catch (Throwable $e) {
				send_json(["message" => "Error interno", "error" => $e->getMessage()], 500);
			}
			break;
		}

		if ($entity === 'partida') {
			try {
				$partida->puntaje_partida = isset($input['puntaje_partida']) ? (int)$input['puntaje_partida'] : 0;
				$partida->can_jugadores = isset($input['can_jugadores']) ? (int)$input['can_jugadores'] : 2;
				$partida->estado = isset($input['estado']) ? (string)$input['estado'] : 'iniciada';
				if ($partida->create()) {
					$id = method_exists($db, 'lastInsertId') ? $db->lastInsertId() : null;
					send_json(["message" => "Partida creada", "id" => $id], 201);
				} else {
					send_json(["message" => "Error al crear partida"], 500);
				}
			} catch (Throwable $e) {
				send_json(["message" => "Error interno", "error" => $e->getMessage()], 500);
			}
			break;
		}

		send_json(["message" => "Acción o entidad no soportada"], 400);
		break;

	default:
		send_json(["message" => "Método no permitido"], 405);
		break;
}
