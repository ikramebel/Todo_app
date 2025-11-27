<?php
// Démarrer la session
session_start();

// Vérifier si l'utilisateur est déjà connecté, si oui, le rediriger vers la page d'accueil
if (isset($_SESSION["loggedin"]) && $_SESSION["loggedin"] === true) {
    header("location: index.php");
    exit;
}

// Inclure le fichier de connexion à la base de données
require_once "db_connect.php";

// Définir les variables et initialiser avec des valeurs vides
$username = $password = "";
$username_err = $password_err = $login_err = "";

// Traitement des données du formulaire lors de la soumission
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // Vérifier si le nom d'utilisateur est vide
    if (empty(trim($_POST["username"]))) {
        $username_err = "Veuillez entrer votre nom d'utilisateur.";
    } else {
        $username = trim($_POST["username"]);
    }

    // Vérifier si le mot de passe est vide
    if (empty(trim($_POST["password"]))) {
        $password_err = "Veuillez entrer votre mot de passe.";
    } else {
        $password = trim($_POST["password"]);
    }

    // Valider les identifiants
    if (empty($username_err) && empty($password_err)) {
        // Préparer une instruction SELECT
        $sql = "SELECT id, username, password FROM users WHERE username = ?";

        if ($stmt = $conn->prepare($sql)) {
            // Lier les variables à l'instruction préparée en tant que paramètres
            $stmt->bind_param("s", $param_username);

            // Définir les paramètres
            $param_username = $username;

            // Tenter d'exécuter l'instruction préparée
            if ($stmt->execute()) {
                // Stocker le résultat
                $stmt->store_result();

                // Vérifier si le nom d'utilisateur existe, si oui, vérifier le mot de passe
                if ($stmt->num_rows == 1) {
                    // Lier les variables de résultat
                    $stmt->bind_result($id, $username, $hashed_password);
                    if ($stmt->fetch() && $hashed_password !== null) {
                        if (password_verify($password, $hashed_password)) {
                            // Mot de passe correct, démarrer une nouvelle session
                            session_start();

                            // Stocker les données dans les variables de session
                            $_SESSION["loggedin"] = true;
                            $_SESSION["id"] = $id;
                            $_SESSION["username"] = $username;

                            // Rediriger l'utilisateur vers la page de la liste de tâches
                            header("location: index.php");
                        } else {
                            // Mot de passe non valide
                            $login_err = "Nom d'utilisateur ou mot de passe invalide.";
                        }
                    }
                } else {
                    // Nom d'utilisateur non valide
                    $login_err = "Nom d'utilisateur ou mot de passe invalide.";
                }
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
    <title>Connexion - ToDo App</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="container">
        <h2>Connexion</h2>
        <?php
        if (!empty($login_err)) {
            echo '<div class="alert alert-danger">' . $login_err . '</div>';
        }
        ?>
        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
            <div class="form-group">
                <label>Nom d'utilisateur</label>
                <input type="text" name="username" class="form-control <?php echo (!empty($username_err)) ? 'is-invalid' : ''; ?>" value="<?php echo $username; ?>">
                <span class="invalid-feedback"><?php echo $username_err; ?></span>
            </div>
            <div class="form-group">
                <label>Mot de passe</label>
                <input type="password" name="password" class="form-control <?php echo (!empty($password_err)) ? 'is-invalid' : ''; ?>">
                <span class="invalid-feedback"><?php echo $password_err; ?></span>
            </div>
            <div class="form-group">
                <input type="submit" class="btn btn-primary" value="Se connecter">
            </div>
            <p>Vous n'avez pas de compte ? <a href="register.php">Inscrivez-vous ici</a>.</p>
        </form>
    </div>
</body>
</html>