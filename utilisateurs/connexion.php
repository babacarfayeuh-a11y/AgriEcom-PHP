<?php
// 1. Démarrer la session pour gérer l'état de connexion de l'utilisateur
session_start();

// Si l'utilisateur est déjà connecté, le rediriger
if (isset($_SESSION["user_id"])) {
    if ($_SESSION["role"] == "admin") {
        header("Location: ../admin/tableau_de_bord.php");
    } else {
        header("Location: ../index.php");
    }
    exit;
}

// 2. Inclure le fichier de connexion à la base de données
include("../config/connexion.php");

$message = ""; // Variable pour stocker les messages d'erreur

// 3. Vérifier si le formulaire a été soumis
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = $conn->real_escape_string($_POST["email"]);
    $password = $_POST["password"];

    // 4. Préparer la requête pour récupérer l'utilisateur par son email
    $sql = "SELECT id, password, role, status FROM users WHERE email=?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($user = $result->fetch_assoc()) {
        
        // 5. Vérifier si le mot de passe entré correspond au mot de passe haché en base
        if (password_verify($password, $user["password"])) {
            
            // 6. Vérifier si l'utilisateur n'est pas bloqué par l'admin
            if ($user["status"] == "blocked") {
                $message = "❌ Votre compte a été bloqué par un administrateur.";
            } else {
                // 7. Connexion réussie: Créer les variables de session
                $_SESSION["user_id"] = $user["id"];
                $_SESSION["role"] = $user["role"]; // 'user', 'producer' ou 'admin'

                // 8. Rediriger en fonction du rôle
                if ($user["role"] == "admin") {
                    header("Location: ../admin/tableau_de_bord.php");
                } else {
                    header("Location: ../index.php");
                }
                exit;
            }
        } else {
            $message = "❌ Mot de passe incorrect.";
        }
    } else {
        $message = "❌ Utilisateur non trouvé. Vérifiez votre email.";
    }
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Connexion - AgriEcom</title>
    <link rel="stylesheet" href="../style.css">
</head>
<body>
    <h1>Se connecter à AgriEcom</h1>
    
    <?php if (!empty($message)): ?>
        <p style="color: red;"><?php echo $message; ?></p>
    <?php endif; ?>

    <form method="POST">
        <label for="email">Email:</label>
        <input type="email" id="email" name="email" required><br><br>

        <label for="password">Mot de passe:</label>
        <input type="password" id="password" name="password" required><br><br>

        <button type="submit">Se connecter</button>
    </form>
    <p>Pas encore de compte ? <a href="inscription.php">S'inscrire</a></p>
</body>
</html>

<?php
?>