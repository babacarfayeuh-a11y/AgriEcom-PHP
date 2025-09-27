<?php
session_start();
include("../config/connexion.php");

// 1. VÉRIFICATION DE L'ACCÈS
// Doit être connecté et l'ID du produit doit être présent
if (!isset($_SESSION["user_id"]) || !isset($_GET['id'])) {
    header("Location: ../utilisateurs/connexion.php");
    exit;
}

$user_id = $_SESSION["user_id"];
$user_role = $_SESSION["role"];
$produit_id = intval($_GET['id']);
$message = "";
$product_data = null;

// 2. RÉCUPÉRATION DU PRODUIT ACTUEL ET VÉRIFICATION DES DROITS
$sql_fetch = "SELECT id, titre, description, prix, image, user_id FROM produits WHERE id = ?";
$stmt_fetch = $conn->prepare($sql_fetch);
$stmt_fetch->bind_param("i", $produit_id);
$stmt_fetch->execute();
$result_fetch = $stmt_fetch->get_result();

if ($result_fetch->num_rows === 1) {
    $product_data = $result_fetch->fetch_assoc();
    
    // Vérifier si l'utilisateur est bien le propriétaire OU un admin
    if ($product_data['user_id'] != $user_id && $user_role != 'admin') {
        $message = "❌ Accès refusé. Vous n'êtes pas autorisé à modifier ce produit.";
        $product_data = null; // Bloquer l'affichage du formulaire
    }
} else {
    $message = "❌ Produit non trouvé.";
}
$stmt_fetch->close();


// 3. TRAITEMENT DE LA MISE À JOUR (si le formulaire est soumis)
if ($product_data && $_SERVER["REQUEST_METHOD"] == "POST") {
    
    $titre = $conn->real_escape_string($_POST["titre"]);
    $description = $conn->real_escape_string($_POST["description"]);
    $prix = floatval($_POST["prix"]);
    
    $image_path = $product_data['image']; // Garder l'ancienne image par défaut
    
    // GESTION DE L'UPLOAD D'UNE NOUVELLE IMAGE
    if (isset($_FILES["image"]) && $_FILES["image"]["error"] == 0) {
        $allowed = ["jpg" => "image/jpeg", "jpeg" => "image/jpeg", "gif" => "image/gif", "png" => "image/png"];
        $ext = pathinfo($_FILES["image"]["name"], PATHINFO_EXTENSION);
        $filetype = $_FILES["image"]["type"];
        $filesize = $_FILES["image"]["size"];
        
        if (!array_key_exists($ext, $allowed) || !in_array($filetype, $allowed) || $filesize > 5 * 1024 * 1024) {
            $message = "❌ Erreur d'image. Format non supporté ou trop volumineux.";
        } else {
            // Supprimer l'ancienne image si elle existe
            if ($product_data['image'] && file_exists("../uploads/" . $product_data['image'])) {
                unlink("../uploads/" . $product_data['image']);
            }
            
            // Créer un nouveau nom de fichier unique et déplacer
            $new_filename = uniqid('prod_', true) . "." . $ext;
            if (move_uploaded_file($_FILES["image"]["tmp_name"], "../uploads/" . $new_filename)) {
                $image_path = $new_filename;
            } else {
                $message = "❌ Erreur lors de l'upload de la nouvelle image.";
            }
        }
    }
    
    // 4. MISE À JOUR EN BASE DE DONNÉES
    if (empty($message) || strpos($message, '❌') === false) { // Vérifier s'il y a une erreur d'image non critique
        $sql_update = "UPDATE produits SET titre = ?, description = ?, prix = ?, image = ? WHERE id = ?";
        
        $stmt_update = $conn->prepare($sql_update);
        $stmt_update->bind_param("ssdsi", $titre, $description, $prix, $image_path, $produit_id);
        
        if ($stmt_update->execute()) {
            $message = "✅ Produit **" . htmlspecialchars($titre) . "** mis à jour avec succès !";
            // Recharger les données pour que le formulaire affiche les nouvelles valeurs
            $product_data['titre'] = $titre;
            $product_data['description'] = $description;
            $product_data['prix'] = $prix;
            $product_data['image'] = $image_path;
        } else {
            $message = "❌ Erreur lors de la mise à jour : " . $conn->error;
        }
        $stmt_update->close();
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Modifier Produit - AgriEcom</title>
    <link rel="stylesheet" href="../style.css">
</head>
<body>
    <header>
        <h1>Modifier le Produit</h1>
        <p><a href="../utilisateurs/profil.php">Mon Profil</a> | <a href="../index.php">Accueil</a></p>
    </header>

    <main>
        <?php if (!empty($message)): ?>
            <p style="color: <?php echo (strpos($message, '❌') !== false) ? 'red' : 'green'; ?>;"><?php echo $message; ?></p>
        <?php endif; ?>

        <?php if ($product_data): ?>
            <form method="POST" enctype="multipart/form-data">
                
                <h2>Modification de "<?php echo htmlspecialchars($product_data['titre']); ?>"</h2>

                <label for="titre">Titre du Produit:</label>
                <input type="text" id="titre" name="titre" value="<?php echo htmlspecialchars($product_data['titre']); ?>" required><br><br>

                <label for="description">Description:</label>
                <textarea id="description" name="description" required><?php echo htmlspecialchars($product_data['description']); ?></textarea><br><br>

                <label for="prix">Prix (FCFA):</label>
                <input type="number" step="F" id="prix" name="prix" value="<?php echo htmlspecialchars($product_data['prix']); ?>" required><br><br>

                <label>Image Actuelle:</label><br>
                <?php if ($product_data['image']): ?>
                    <img src="../uploads/<?php echo htmlspecialchars($product_data['image']); ?>" alt="Image du produit" style="max-width: 150px; height: auto;"><br>
                <?php else: ?>
                    <p>Pas d'image actuelle.</p>
                <?php endif; ?>
                <br>

                <label for="image">Nouvelle Image (Optionnel):</label>
                <input type="file" id="image" name="image" accept=".jpg, .jpeg, .png, .gif"><br><br>

                <button type="submit">Enregistrer les Modifications</button>
            </form>
        <?php elseif(empty($message)): ?>
             <p>Le produit spécifié est introuvable ou vous n'avez pas les droits pour le modifier.</p>
        <?php endif; ?>
    </main>
</body>
</html>

<?php
$conn->close();
?>