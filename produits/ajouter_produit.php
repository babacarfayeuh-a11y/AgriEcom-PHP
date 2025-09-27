<?php
session_start();
include("../config/connexion.php");

// 1. VÉRIFICATION DE L'ACCÈS
// Seuls les utilisateurs connectés et avec le rôle 'producer' ou 'admin' peuvent ajouter un produit
if (!isset($_SESSION["user_id"]) || ($_SESSION["role"] != "producer" && $_SESSION["role"] != "admin")) {
    header("Location: ../utilisateurs/connexion.php");
    exit;
}

$message = "";
$user_id = $_SESSION["user_id"];

// 2. TRAITEMENT DU FORMULAIRE
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Récupérer et nettoyer les données du formulaire
    $titre = $conn->real_escape_string($_POST["titre"]);
    $description = $conn->real_escape_string($_POST["description"]);
    $prix = floatval($_POST["prix"]); // Assurez-vous que c'est un nombre
    
    // Validation minimale
    if (empty($titre) || empty($description) || $prix <= 0) {
        $message = "❌ Erreur: Tous les champs obligatoires (Titre, Description, Prix) doivent être remplis.";
    } else {

        $image_path = NULL; // Chemin de l'image par défaut

        // 3. GESTION DE L'UPLOAD DE L'IMAGE
        if (isset($_FILES["image"]) && $_FILES["image"]["error"] == 0) {
            $allowed = ["jpg" => "image/jpeg", "jpeg" => "image/jpeg", "gif" => "image/gif", "png" => "image/png"];
            $filename = $_FILES["image"]["name"];
            $filetype = $_FILES["image"]["type"];
            $filesize = $_FILES["image"]["size"];
            
            // Vérifier l'extension et le type
            $ext = pathinfo($filename, PATHINFO_EXTENSION);
            
            if (!array_key_exists($ext, $allowed) || !in_array($filetype, $allowed)) {
                $message = "❌ Erreur: Format de fichier non supporté (Utilisez JPG, PNG ou GIF).";
            } elseif ($filesize > 5 * 1024 * 1024) { // Limite de 5MB
                $message = "❌ Erreur: Le fichier est trop volumineux (max 5 Mo).";
            } else {
                // Créer un nom de fichier unique et sécurisé
                $new_filename = uniqid('prod_', true) . "." . $ext;
                $upload_dir = "../uploads/"; // Le dossier uploads est à la racine agriecom/

                if (move_uploaded_file($_FILES["image"]["tmp_name"], $upload_dir . $new_filename)) {
                    $image_path = $new_filename; // On stocke uniquement le nom du fichier en base
                } else {
                    $message = "❌ Erreur lors du déplacement du fichier téléchargé.";
                }
            }
        }

        // 4. INSÉRER EN BASE DE DONNÉES (seulement si l'upload n'a pas généré d'erreur critique)
        if (empty($message) || strpos($message, '❌') === false) { 
            $sql = "INSERT INTO produits (titre, description, prix, image, user_id) VALUES (?, ?, ?, ?, ?)";
            
            $stmt = $conn->prepare($sql);
            // 's' (titre), 's' (description), 'd' (prix - double/decimal), 's' (image), 'i' (user_id - integer)
            $stmt->bind_param("ssdsi", $titre, $description, $prix, $image_path, $user_id);

            if ($stmt->execute()) {
                $message = "✅ Produit **" . htmlspecialchars($titre) . "** ajouté avec succès !";
                // Réinitialiser les champs après succès
                $_POST = array(); 
            } else {
                $message = "❌ Erreur lors de l'ajout du produit: " . $conn->error;
            }
            $stmt->close();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Ajouter un Produit - AgriEcom</title>
    <link rel="stylesheet" href="../style.css">
</head>
<body>
    <header>
        <h1>Ajouter un Produit à la Vente</h1>
        <p>Bienvenue, <?php echo strtoupper($_SESSION['role']); ?> | <a href="../utilisateurs/profil.php">Mon Profil</a> | <a href="../utilisateurs/deconnexion.php">Déconnexion</a></p>
    </header>

    <main>
        <?php if (!empty($message)): ?>
            <p style="color: <?php echo (strpos($message, '❌') !== false) ? 'red' : 'green'; ?>;"><?php echo $message; ?></p>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data">
            <label for="titre">Titre du Produit:</label>
            <input type="text" id="titre" name="titre" value="<?php echo htmlspecialchars($_POST['titre'] ?? ''); ?>" required><br><br>

            <label for="description">Description:</label>
            <textarea id="description" name="description" required><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea><br><br>

            <label for="prix">Prix (fCFA):</label>
            <input type="number" step="FCFA" id="prix" name="prix" value="<?php echo htmlspecialchars($_POST['prix'] ?? ''); ?>" required><br><br>

            <label for="image">Image du Produit:</label>
            <input type="file" id="image" name="image" accept=".jpg, .jpeg, .png, .gif" required><br><br>

            <button type="submit">Publier le Produit</button>
        </form>
        
        <p><a href="../index.php">Retour à l'accueil</a></p>
    </main>
</body>
</html>

<?php
$conn->close();
?>