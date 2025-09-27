<?php
session_start();
include("config/connexion.php");

// Affichage du statut de connexion pour l'en-tête
$is_logged_in = isset($_SESSION["user_id"]);
$user_role = $_SESSION["role"] ?? 'guest';

// 1. Récupérer tous les produits avec le nom du producteur
// NOTE: On joint la table 'produits' avec la table 'users' via 'user_id' (clé étrangère).
$sql = "SELECT 
            p.id, p.titre, p.description, p.prix, p.image, p.created_at,
            u.name AS producer_name
        FROM produits p
        JOIN users u ON p.user_id = u.id
        ORDER BY p.created_at DESC"; // Afficher les plus récents en premier

$result = $conn->query($sql);

$products = [];
if ($result && $result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $products[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>AgriEcom - La Plateforme Agricole</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <header>
        <h1>AgriEcom - Produits Frais en Ligne</h1>
        <nav>
            <?php if (!$is_logged_in): ?>
                <a href="utilisateurs/inscription.php">S'inscrire</a>
                <a href="utilisateurs/connexion.php">Se connecter</a>
            <?php else: ?>
                <a href="utilisateurs/profil.php">Mon Profil</a>
                
                <?php if ($user_role == 'producer' || $user_role == 'admin'): ?>
                    <a href="produits/ajouter_produit.php">Ajouter un Produit</a>
                <?php endif; ?>
                
                <?php if ($user_role == 'admin'): ?>
                    <a href="admin/tableau_de_bord.php">Administration</a>
                <?php endif; ?>
                
                <a href="utilisateurs/deconnexion.php">Déconnexion</a>
            <?php endif; ?>
        </nav>
    </header>

    <main>
        <h2>Derniers Produits Disponibles</h2>
        
        <?php if (empty($products)): ?>
            <p>Aucun produit n'est disponible pour l'instant. Revenez plus tard !</p>
        <?php else: ?>
            <div class="product-list">
                <?php foreach ($products as $product): ?>
                    <div class="product-card">
                        <?php 
                        // Affichage de l'image (vérifiez que le chemin "uploads/" est correct)
                        $image_src = "uploads/" . htmlspecialchars($product['image']);
                        ?>
                        <img src="/agriecom/uploads/<?php echo htmlspecialchars($product['image']); ?>" alt="Image du produit" ...>
                        
                        <h3><?php echo htmlspecialchars($product['titre']); ?></h3>
                        <p>Par: <strong><?php echo htmlspecialchars($product['producer_name']); ?></strong></p>
                        <p class="description"><?php echo nl2br(htmlspecialchars($product['description'])); ?></p>
                        <p class="price">Prix: <strong><?php echo number_format($product['prix'], 2, ',', ' '); ?> €</strong></p>
                        
                        <?php if ($is_logged_in): ?>
                            <form action="commandes/commander.php" method="POST">
                                <input type="hidden" name="produit_id" value="<?php echo $product['id']; ?>">
                                <input type="number" name="quantity" value="1" min="1" style="width: 60px;">
                                <button type="submit">Commander</button>
                            </form>
                        <?php else: ?>
                            <p><a href="utilisateurs/connexion.php">Connectez-vous pour commander</a></p>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>

    <footer>
        <p>&copy; <?php echo date("Y"); ?> AgriEcom. Tous droits réservés.</p>
    </footer>
</body>
</html>

<?php
$conn->close();
?>