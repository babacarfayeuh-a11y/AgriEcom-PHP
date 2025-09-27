<?php
session_start();
include("../config/connexion.php");

// 1. VÉRIFICATION DE L'ACCÈS ET DE L'ID
if (!isset($_SESSION["user_id"]) || !isset($_GET['id'])) {
    header("Location: ../utilisateurs/connexion.php");
    exit;
}

$user_id = $_SESSION["user_id"];
$user_role = $_SESSION["role"];
$produit_id = intval($_GET['id']);
$message = "";

// 2. VÉRIFICATION DES DROITS AVANT SUPPRESSION
// On doit récupérer l'user_id et l'image du produit pour vérifier les droits et l'image
$sql_check = "SELECT user_id, image FROM produits WHERE id = ?";
$stmt_check = $conn->prepare($sql_check);
$stmt_check->bind_param("i", $produit_id);
$stmt_check->execute();
$result_check = $stmt_check->get_result();

if ($result_check->num_rows === 1) {
    $product = $result_check->fetch_assoc();
    $owner_id = $product['user_id'];
    $image_name = $product['image'];
    $stmt_check->close();

    // L'utilisateur doit être le propriétaire OU un administrateur
    if ($owner_id == $user_id || $user_role == 'admin') {
        
        // 3. SUPPRIMER L'IMAGE DU SERVEUR
        if ($image_name && file_exists("../uploads/" . $image_name)) {
            unlink("../uploads/" . $image_name);
        }

        // 4. SUPPRIMER LE PRODUIT DE LA BASE DE DONNÉES
        $sql_delete = "DELETE FROM produits WHERE id = ?";
        $stmt_delete = $conn->prepare($sql_delete);
        $stmt_delete->bind_param("i", $produit_id);

        if ($stmt_delete->execute()) {
            $message = "✅ Le produit a été supprimé avec succès.";
            // Redirection vers la page de profil ou de gestion
            header("Location: ../utilisateurs/profil.php?msg=" . urlencode($message));
            exit;
        } else {
            $message = "❌ Erreur lors de la suppression du produit : " . $conn->error;
        }
        $stmt_delete->close();
        
    } else {
        $message = "❌ Accès refusé. Vous n'êtes pas autorisé à supprimer ce produit.";
    }

} else {
    $message = "❌ Produit non trouvé ou déjà supprimé.";
}

// Affichage simple du message d'erreur si la redirection n'a pas eu lieu
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Statut de Suppression</title>
    <link rel="stylesheet" href="../style.css">
</head>
<body>
    <header>
        <h1>Statut de la Suppression</h1>
        <p><a href="../utilisateurs/profil.php">Retour au Profil</a> | <a href="../index.php">Accueil</a></p>
    </header>
    <main>
        <p style="color: red;"><?php echo $message; ?></p>
    </main>
</body>
</html>
<?php
$conn->close();
?>