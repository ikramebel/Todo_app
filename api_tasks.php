<?php
// Fichier api_tasks.php - Gère les requêtes AJAX pour les tâches

session_start();
header('Content-Type: application/json');

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    http_response_code(401);
    echo json_encode(["success" => false, "message" => "Non autorisé."]);
    exit;
}

require_once "db_connect.php";

$user_id = $_SESSION["id"];
$method = $_SERVER['REQUEST_METHOD'];

// Récupérer les données JSON pour les méthodes POST, PUT, DELETE
$data = json_decode(file_get_contents("php://input"), true);

switch ($method) {
    case 'POST':
        // Gérer l'ajout de tâche (via AJAX)
        if (isset($data['action']) && $data['action'] === 'add') {
            $title = trim($data['title'] ?? '');
            $description = trim($data['description'] ?? '');
            $due_date = trim($data['due_date'] ?? '');
            $category_id = $data['category_id'] ?? NULL;

            if (empty($title)) {
                http_response_code(400);
                echo json_encode(["success" => false, "message" => "Le titre est requis."]);
                exit;
            }

            $sql = "INSERT INTO tasks (user_id, category_id, title, description, due_date) VALUES (?, ?, ?, ?, ?)";
            if ($stmt = $conn->prepare($sql)) {
                $stmt->bind_param("issss", $user_id, $category_id, $title, $description, $due_date);
                if ($stmt->execute()) {
                    $new_task_id = $conn->insert_id;
                    echo json_encode(["success" => true, "message" => "Tâche ajoutée.", "id" => $new_task_id]);
                } else {
                    http_response_code(500);
                    echo json_encode(["success" => false, "message" => "Erreur d'ajout de tâche."]);
                }
                $stmt->close();
            }
        }
        break;

    case 'PUT':
        // Gérer la modification de tâche (via AJAX)
        if (isset($data['action']) && $data['action'] === 'edit') {
            $task_id = $data['id'] ?? 0;
            $title = trim($data['title'] ?? '');
            $description = trim($data['description'] ?? '');
            $due_date = trim($data['due_date'] ?? '');
            $category_id = $data['category_id'] ?? NULL;

            if (empty($title) || $task_id == 0) {
                http_response_code(400);
                echo json_encode(["success" => false, "message" => "ID de tâche et titre requis."]);
                exit;
            }

            $sql = "UPDATE tasks SET title = ?, description = ?, due_date = ?, category_id = ? WHERE id = ? AND user_id = ?";
            if ($stmt = $conn->prepare($sql)) {
                $stmt->bind_param("ssssii", $title, $description, $due_date, $category_id, $task_id, $user_id);
                if ($stmt->execute()) {
                    echo json_encode(["success" => true, "message" => "Tâche modifiée."]);
                } else {
                    http_response_code(500);
                    echo json_encode(["success" => false, "message" => "Erreur de modification de tâche."]);
                }
                $stmt->close();
            }
        }
        // Gérer le basculement d'état (complété/incomplet)
        if (isset($data['action']) && $data['action'] === 'toggle') {
            $task_id = $data['id'] ?? 0;
            $is_completed = $data['is_completed'] ?? 0;

            if ($task_id == 0) {
                http_response_code(400);
                echo json_encode(["success" => false, "message" => "ID de tâche requis."]);
                exit;
            }

            $sql = "UPDATE tasks SET is_completed = ? WHERE id = ? AND user_id = ?";
            if ($stmt = $conn->prepare($sql)) {
                $stmt->bind_param("iii", $is_completed, $task_id, $user_id);
                if ($stmt->execute()) {
                    echo json_encode(["success" => true, "message" => "État de la tâche mis à jour."]);
                } else {
                    http_response_code(500);
                    echo json_encode(["success" => false, "message" => "Erreur de mise à jour de l'état."]);
                }
                $stmt->close();
            }
        }
        break;

    case 'DELETE':
        // Gérer la suppression de tâche (via AJAX)
        if (isset($data['action']) && $data['action'] === 'delete') {
            $task_id = $data['id'] ?? 0;

            if ($task_id == 0) {
                http_response_code(400);
                echo json_encode(["success" => false, "message" => "ID de tâche requis."]);
                exit;
            }

            $sql = "DELETE FROM tasks WHERE id = ? AND user_id = ?";
            if ($stmt = $conn->prepare($sql)) {
                $stmt->bind_param("ii", $task_id, $user_id);
                if ($stmt->execute()) {
                    echo json_encode(["success" => true, "message" => "Tâche supprimée."]);
                } else {
                    http_response_code(500);
                    echo json_encode(["success" => false, "message" => "Erreur de suppression de tâche."]);
                }
                $stmt->close();
            }
        }
        break;

    default:
        http_response_code(405);
        echo json_encode(["success" => false, "message" => "Méthode non autorisée."]);
        break;
}

$conn->close();
?>