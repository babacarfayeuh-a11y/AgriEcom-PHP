<?php
session_start();
include("../config/connexion.php");

// 1. Vérification de la connexion
// Seuls les utilisateurs connectés (user, producer, admin) peuvent commander
if (!isset($_SESSION["user_id"])) {
    header("Location: ../utilisateurs/connexion.php");
    exit;
}

$user_id = $_SESSION["user_id"];
$message = "";

// 2. Vérification de la méthode POST (soumission du formulaire d'achat)
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // Récupérer et valider les données
    $produit_id = intval($_POST["produit_id"] ?? 0);
    $quantity = intval($_POST["quantity"] ?? 1); // Quantité par défaut à 1
    
    if ($produit_id <= 0 || $quantity <= 0) {
        $message = "❌ Erreur: Produit ou quantité invalide.";
    } else {
        // Le statut par défaut est 'en_attente'
        $status = "en_attente"; 

        // 3. Insérer la nouvelle commande dans la base de données
        $sql = "INSERT INTO commandes (user_id, produit_id, quantity, status) VALUES (?, ?, ?, ?)";
        
        $stmt = $conn->prepare($sql);
        // 'i' (user_id), 'i' (produit_id), 'i' (quantity), 's' (status)
        $stmt->bind_param("iiis", $user_id, $produit_id, $quantity, $status);

        if ($stmt->execute()) {
            $last_id = $conn->insert_id;
            $message = "✅ Votre commande #{$last_id} a été passée avec succès ! Elle est en attente de confirmation.";
            // Optionnel: Redirection vers les commandes de l'utilisateur
            // header("Location: mes_commandes.php");
            // exit;

        } else {
            $message = "❌ Erreur lors de l'enregistrement de la commande: " . $conn->error;
        }
        $stmt->close();
    }
} else {
    // Si la page est accédée directement sans formulaire POST
    $message = "⚠️ Accès invalide. Utilisez le formulaire d'achat.";
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Traitement de la Commande - AgriEcom</title>
    <link rel="stylesheet" href="../style.css">
</head>
<body>
    <header>
        <h1>Statut de la Commande</h1>
        <p><a href="../index.php">Retour à l'accueil</a> | <a href="mes_commandes.php">Voir mes commandes</a></p>
    </header>

    <main>
        <p style="color: <?php echo (strpos($message, '❌') !== false || strpos($message, '⚠️') !== false) ? 'red' : 'green'; ?>;">
            <?php echo $message; ?>
        </p>
    </main>
</body>
</html>

<?php
$conn->close();
?>