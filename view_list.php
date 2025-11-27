<?php
// Démarrer la session
session_start();

// Vérifier si l'utilisateur est connecté, sinon le rediriger vers la page de connexion
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("location: login.php");
    exit;
}

// Inclure le fichier de connexion à la base de données
require_once "db_connect.php";

// --- Fonctions de récupération des données ---

// Récupérer les catégories de l'utilisateur
function get_user_categories($conn, $user_id) {
    $categories = [];
    $sql = "SELECT id, name, color FROM categories WHERE user_id = ? OR user_id = 0 ORDER BY name ASC";
    if ($stmt = $conn->prepare($sql)) {
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $categories[$row['id']] = $row;
        }
        $stmt->close();
    }
    return $categories;
}

// Récupérer toutes les tâches de l'utilisateur
function get_user_tasks($conn, $user_id) {
    $tasks = [];
    $sql = "SELECT id, title, description, due_date, is_completed, category_id FROM tasks WHERE user_id = ? ORDER BY is_completed ASC, created_at DESC";
    if ($stmt = $conn->prepare($sql)) {
        $stmt->bind_param("i", $user_id);
        if ($stmt->execute()) {
            $result = $stmt->get_result();
            while ($row = $result->fetch_assoc()) {
                $tasks[] = $row;
            }
        } else {
            echo "Erreur lors de la récupération des tâches.";
        }
        $stmt->close();
    }
    return $tasks;
}

$categories = get_user_categories($conn, $_SESSION["id"]);
$tasks = get_user_tasks($conn, $_SESSION["id"]);

// Fermer la connexion
$conn->close();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Ma Liste de Tâches - ToDo App</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="container">
        <div class="header-actions">
            <h2>Bienvenue, <?php echo htmlspecialchars($_SESSION["username"]); ?>!</h2>
            <div>
                <a href="add_task.php" class="btn btn-primary">Ajouter une Tâche</a>
                <a href="logout.php" class="btn btn-danger">Déconnexion</a>
            </div>
        </div>

        <?php if (empty($tasks)): ?>
            <p>Votre liste de tâches est vide. Ajoutez une nouvelle tâche pour commencer !</p>
        <?php else: ?>
            <ul class="task-list" id="task-list">
                <?php foreach ($tasks as $task): ?>
                    <?php
                        $is_completed = $task['is_completed'];
                        $class = $is_completed ? 'task-completed' : '';
                        $category_info = $task['category_id'] ? $categories[$task['category_id']] : null;
                        $category_color = $category_info ? $category_info['color'] : '#cccccc';
                    ?>
                    <li class="task-item <?php echo $class; ?>" data-task-id="<?php echo $task['id']; ?>" style="border-left-color: <?php echo $category_color; ?>;">
                        <div class="task-content">
                            <div class="task-title"><?php echo htmlspecialchars($task['title']); ?></div>
                            <?php if ($category_info): ?>
                                <span class="task-category" style="background-color: <?php echo $category_color; ?>; color: white; padding: 2px 5px; border-radius: 3px; font-size: 10px; margin-right: 10px;"><?php echo htmlspecialchars($category_info['name']); ?></span>
                            <?php endif; ?>
                            <?php if (!empty($task['description'])): ?>
                                <div class="task-description"><?php echo htmlspecialchars($task['description']); ?></div>
                            <?php endif; ?>
                            <?php if (!empty($task['due_date'])): ?>
                                <div class="task-date">Échéance: <?php echo date('d/m/Y', strtotime($task['due_date'])); ?></div>
                            <?php endif; ?>
                        </div>
                        <div class="task-actions">
                            <button class="btn btn-toggle <?php echo $is_completed ? 'btn-danger' : 'btn-success'; ?>" data-action="toggle" data-id="<?php echo $task['id']; ?>" data-completed="<?php echo $is_completed ? '1' : '0'; ?>">
                                <?php echo $is_completed ? 'Incomplète' : 'Complétée'; ?>
                            </button>
                            <a href="edit_task.php?id=<?php echo $task['id']; ?>" class="btn btn-primary">Éditer</a>
                            <button class="btn btn-danger btn-delete" data-action="delete" data-id="<?php echo $task['id']; ?>">Supprimer</button>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
    <script src="js/script.js"></script>
</body>
</html>