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

$task_id = $_GET['id'] ?? 0;
$user_id = $_SESSION["id"];

// 1. Récupérer les catégories de l'utilisateur
function get_user_categories($conn, $user_id) {
    $categories = [];
    $sql = "SELECT id, name FROM categories WHERE user_id = ? OR user_id = 0 ORDER BY name ASC";
    if ($stmt = $conn->prepare($sql)) {
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $categories[] = $row;
        }
        $stmt->close();
    }
    return $categories;
}
$categories = get_user_categories($conn, $user_id);

// 2. Récupérer les données de la tâche
$task = null;
if ($task_id > 0) {
    $sql = "SELECT title, description, due_date, category_id FROM tasks WHERE id = ? AND user_id = ?";
    if ($stmt = $conn->prepare($sql)) {
        $stmt->bind_param("ii", $task_id, $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows == 1) {
            $task = $result->fetch_assoc();
        }
        $stmt->close();
    }
}

// Si la tâche n'existe pas ou n'appartient pas à l'utilisateur
if (!$task) {
    header("location: view_list.php");
    exit;
}

// Définir les variables du formulaire
$title = $task['title'];
$description = $task['description'];
$due_date = $task['due_date'];
$category_id = $task['category_id'];
$title_err = "";

// 3. Traitement du formulaire de modification
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // Valider le titre
    if (empty(trim($_POST["title"]))) {
        $title_err = "Veuillez entrer un titre pour la tâche.";
    } else {
        $title = trim($_POST["title"]);
        $description = trim($_POST["description"]);
        $due_date = trim($_POST["due_date"]);
        $category_id = $_POST["category_id"] ?? NULL;
    }

    // Vérifier les erreurs avant de mettre à jour dans la base de données
    if (empty($title_err)) {
        // Préparer une instruction UPDATE
        $sql = "UPDATE tasks SET title = ?, description = ?, due_date = ?, category_id = ? WHERE id = ? AND user_id = ?";

        if ($stmt = $conn->prepare($sql)) {
            // Lier les variables à l'instruction préparée en tant que paramètres
            $stmt->bind_param("sssiii", $param_title, $param_description, $param_due_date, $param_category_id, $param_task_id, $param_user_id);

            // Définir les paramètres
            $param_title = $title;
            $param_description = $description;
            $param_due_date = !empty($due_date) ? $due_date : NULL;
            $param_category_id = !empty($category_id) ? $category_id : NULL;
            $param_task_id = $task_id;
            $param_user_id = $user_id;

            // Tenter d'exécuter l'instruction préparée
            if ($stmt->execute()) {
                // Rediriger l'utilisateur vers la page de la liste de tâches
                header("location: view_list.php");
                exit;
            } else {
                echo "Oops! Quelque chose s'est mal passé lors de la mise à jour. Veuillez réessayer plus tard.";
            }

            // Fermer l'instruction
            $stmt->close();
        }
    }
}

// Fermer la connexion
$conn->close();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Éditer la Tâche - ToDo App</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="container">
        <h2>Éditer la Tâche</h2>
        <p><a href="view_list.php">Retour à la liste</a></p>

        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]) . "?id=" . $task_id; ?>" method="post">
            <div class="form-group">
                <label>Titre de la tâche *</label>
                <input type="text" name="title" value="<?php echo htmlspecialchars($title); ?>" required>
                <span class="invalid-feedback"><?php echo $title_err; ?></span>
            </div>
            <div class="form-group">
                <label>Description</label>
                <textarea name="description"><?php echo htmlspecialchars($description); ?></textarea>
            </div>
            <div class="form-group">
                <label>Catégorie</label>
                <select name="category_id">
                    <option value="">-- Aucune Catégorie --</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?php echo $cat['id']; ?>" <?php echo ($cat['id'] == $category_id) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($cat['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Date d'échéance (Optionnel)</label>
                <input type="date" name="due_date" value="<?php echo htmlspecialchars($due_date); ?>">
            </div>
            <div class="form-group">
                <input type="submit" class="btn btn-primary" value="Enregistrer les Modifications">
            </div>
        </form>
    </div>
</body>
</html>