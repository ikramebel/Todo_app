<?php
// Démarrer la session pour gérer les messages d'erreur/succès
session_start();

// Inclure le fichier de connexion à la base de données
require_once 'db_connect.php';

// Vérifier si le formulaire d'enregistrement a été soumis
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST["username"]);
    $email = trim($_POST["email"]);
    $password = $_POST["password"];
    $confirm_password = $_POST["confirm_password"];

    // 1. Validation des données
    if (empty($username) || empty($email) || empty($password) || empty($confirm_password)) {
        $_SESSION['error'] = "Veuillez remplir tous les champs.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['error'] = "Format d'email invalide.";
    } elseif (strlen($password) < 6) {
        $_SESSION['error'] = "Le mot de passe doit contenir au moins 6 caractères.";
    } elseif ($password !== $confirm_password) {
        $_SESSION['error'] = "Les mots de passe ne correspondent pas.";
    } else {
        // 2. Vérifier si l'utilisateur ou l'email existe déjà
        $sql = "SELECT id FROM users WHERE username = ? OR email = ?";
        if ($stmt = $conn->prepare($sql)) {
            $stmt->bind_param("ss", $param_username, $param_email);
            $param_username = $username;
            $param_email = $email;

            if ($stmt->execute()) {
                $stmt->store_result();
                if ($stmt->num_rows > 0) {
                    $_SESSION['error'] = "Ce nom d'utilisateur ou cet email est déjà pris.";
                } else {
                    // 3. Insérer le nouvel utilisateur dans la base de données
                    $sql = "INSERT INTO users (username, email, password) VALUES (?, ?, ?)";
                    if ($stmt_insert = $conn->prepare($sql)) {
                        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                        $stmt_insert->bind_param("sss", $param_username, $param_email, $param_password);
                        $param_password = $hashed_password;

                        if ($stmt_insert->execute()) {
                            $_SESSION['success'] = "Inscription réussie. Vous pouvez maintenant vous connecter.";
                            header("location: login.php");
                            exit;
                        } else {
                            $_SESSION['error'] = "Erreur lors de l'enregistrement. Veuillez réessayer.";
                        }
                        $stmt_insert->close();
                    }
                }
            } else {
                $_SESSION['error'] = "Oops! Une erreur est survenue. Veuillez réessayer plus tard.";
            }
            $stmt->close();
        }
    }
}

// HTML pour le formulaire d'enregistrement
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Inscription - ToDo App</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="container">
        <h2>Inscription</h2>
        <?php
        // Afficher les messages d'erreur ou de succès
        if (isset($_SESSION['error'])) {
            echo '<p class="error">' . $_SESSION['error'] . '</p>';
            unset($_SESSION['error']);
        }
        if (isset($_SESSION['success'])) {
            echo '<p class="success">' . $_SESSION['success'] . '</p>';
            unset($_SESSION['success']);
        }
        ?>
        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
            <div class="form-group">
                <label>Nom d'utilisateur</label>
                <input type="text" name="username" required>
            </div>
            <div class="form-group">
                <label>Email</label>
                <input type="email" name="email" required>
            </div>
            <div class="form-group">
                <label>Mot de passe</label>
                <input type="password" name="password" required>
            </div>
            <div class="form-group">
                <label>Confirmer le mot de passe</label>
                <input type="password" name="confirm_password" required>
            </div>
            <div class="form-group">
                <input type="submit" class="btn" value="S'inscrire">
            </div>
            <p>Vous avez déjà un compte ? <a href="login.php">Connectez-vous ici</a>.</p>
        </form>
    </div>
</body>
</html>
<?php
// Fermer la connexion à la base de données
$conn->close();
?>