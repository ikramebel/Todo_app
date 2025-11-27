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

// Fonction pour récupérer les catégories de l'utilisateur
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

$categories = get_user_categories($conn, $_SESSION["id"]);

// Définir les variables et initialiser avec des valeurs vides
$title = $description = $due_date = $category_id = "";
$title_err = "";

// Traitement des données du formulaire lors de la soumission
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

    // Vérifier les erreurs avant d'insérer dans la base de données
    if (empty($title_err)) {
        // Préparer une instruction INSERT
        $sql = "INSERT INTO tasks (user_id, category_id, title, description, due_date) VALUES (?, ?, ?, ?, ?)";

        if ($stmt = $conn->prepare($sql)) {
            // Lier les variables à l'instruction préparée en tant que paramètres
            $stmt->bind_param("iisss", $param_user_id, $param_category_id, $param_title, $param_description, $param_due_date);

            // Définir les paramètres
            $param_user_id = $_SESSION["id"];
            $param_category_id = !empty($category_id) ? $category_id : NULL;
            $param_title = $title;
            $param_description = $description;
            $param_due_date = !empty($due_date) ? $due_date : NULL;

            // Tenter d'exécuter l'instruction préparée
            if ($stmt->execute()) {
                // Rediriger l'utilisateur vers la page de la liste de tâches
                header("location: view_list.php");
                exit;
            } else {
                echo "Oops! Quelque chose s'est mal passé. Veuillez réessayer plus tard.";
            }

            // Fermer l'instruction
            $stmt->close();
        }
    }

    // Fermer la connexion
    $conn->close();
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Ajouter une Tâche - ToDo App</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="container">
        <h2>Ajouter une Nouvelle Tâche</h2>
        <p><a href="view_list.php">Retour à la liste</a></p>

        <form id="add-task-form" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
            <div class="form-group">
                <label>Titre de la tâche *</label>
                <input type="text" name="title" required>
                <span class="invalid-feedback"><?php echo $title_err; ?></span>
            </div>
            <div class="form-group">
                <label>Description</label>
                <textarea name="description"></textarea>
            </div>
            <div class="form-group">
                <label>Catégorie</label>
                <select name="category_id">
                    <option value="">-- Aucune Catégorie --</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Date d'échéance (Optionnel)</label>
                <input type="date" name="due_date">
            </div>
            <div class="form-group">
                <input type="submit" class="btn btn-primary" value="Ajouter la Tâche">
            </div>
        </form>
    </div>
    <script src="js/script.js"></script>
</body>
</html>