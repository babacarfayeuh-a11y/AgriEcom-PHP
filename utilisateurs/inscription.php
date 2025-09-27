<?php
// 1. Inclure le fichier de connexion à la base de données
include("../config/connexion.php");

$message = ""; // Variable pour stocker les messages de succès ou d'erreur

// 2. Vérifier si le formulaire a été soumis (méthode POST)
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Récupérer et nettoyer les données du formulaire
    $nom = $conn->real_escape_string($_POST["nom"]);
    $email = $conn->real_escape_string($_POST["email"]);
    $password = $_POST["password"];
    
    // Le rôle par défaut est 'user'
    $role = "user"; 
    
    // 3. Hacher le mot de passe pour des raisons de sécurité (très important!)
    $password_hashed = password_hash($password, PASSWORD_DEFAULT);

    // 4. Préparer la requête SQL pour l'insertion
    $sql = "INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)";
    
    // Utilisation des requêtes préparées pour la sécurité
    $stmt = $conn->prepare($sql);
    
    // 'ssss' signifie que les 4 paramètres sont des chaînes de caractères (string)
    $stmt->bind_param("ssss", $nom, $email, $password_hashed, $role);

    // 5. Exécuter la requête
    if ($stmt->execute()) {
        $message = "✅ Inscription réussie ! Vous pouvez maintenant vous connecter.";
    } else {
        // Gérer le cas où l'email est déjà utilisé (erreur UNIQUE KEY 1062)
        if ($conn->errno == 1062) {
             $message = "❌ Erreur: Cet email est déjà utilisé. Veuillez en choisir un autre.";
        } else {
             $message = "❌ Erreur lors de l'inscription: " . $conn->error;
        }
    }
    
    // 6. Fermer la déclaration
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Inscription - AgriEcom</title>
    <link rel="stylesheet" href="../style.css">
</head>
<body>
    <h1>S'inscrire sur AgriEcom</h1>
    
    <?php if (!empty($message)): ?>
        <p style="color: <?php echo (strpos($message, '❌') !== false) ? 'red' : 'green'; ?>;"><?php echo $message; ?></p>
    <?php endif; ?>

    <form method="POST">
        <label for="nom">Nom Complet:</label>
        <input type="text" id="nom" name="nom" required value="<?php echo htmlspecialchars($_POST['nom'] ?? ''); ?>"><br><br>

        <label for="email">Email:</label>
        <input type="email" id="email" name="email" required value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>"><br><br>

        <label for="password">Mot de passe:</label>
        <input type="password" id="password" name="password" required><br><br>
        
        <p style="font-size: small;">Vous êtes inscrit comme **simple utilisateur** par défaut.</p>

        <button type="submit">S'inscrire</button>
    </form>
    <p>Déjà un compte ? <a href="connexion.php">Se connecter</a></p>
</body>
</html>
<?php

?>