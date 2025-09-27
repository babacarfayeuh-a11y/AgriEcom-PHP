<?php
session_start();
include("../config/connexion.php");

// 1. VÉRIFICATION DE L'ACCÈS ADMIN
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] != "admin") {
    header("Location: ../utilisateurs/connexion.php");
    exit;
}

$message = "";

// 2. TRAITEMENT DE LA SUPPRESSION (si l'action est demandée)
if (isset($_GET['action']) && $_GET['action'] == 'supprimer' && isset($_GET['id'])) {
    $produit_id = intval($_GET['id']);
    
    // Supprimer le produit de la base de données
    $sql_delete = "DELETE FROM produits WHERE id = ?";
    $stmt_delete = $conn->prepare($sql_delete);
    $stmt_delete->bind_param("i", $produit_id);
    
    if ($stmt_delete->execute()) {
        $message = "✅ Produit #{$produit_id} supprimé avec succès.";
        // Rediriger pour éviter la re-soumission du formulaire (méthode GET après DELETE)
        header("Location: gestion_produits.php?msg=" . urlencode($message));
        exit;
    } else {
        $message = "❌ Erreur lors de la suppression du produit : " . $conn->error;
    }
    $stmt_delete->close();
}

// Récupérer le message de succès/erreur après redirection
if (isset($_GET['msg'])) {
    $message = htmlspecialchars($_GET['msg']);
}


// 3. RÉCUPÉRATION DE TOUS LES PRODUITS
$all_products = [];
$sql_all = "SELECT 
            p.id, p.titre, p.prix, p.created_at,
            u.name AS producer_name
            FROM produits p
            JOIN users u ON p.user_id = u.id
            ORDER BY p.created_at DESC";

$result_all = $conn->query($sql_all);

if ($result_all) {
    while($row = $result_all->fetch_assoc()) {
        $all_products[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Gestion des Produits - Admin</title>
    <link rel="stylesheet" href="../style.css">
</head>
<body>
    <header>
        <h1>Gestion des Produits</h1>
        <p><a href="tableau_de_bord.php">Tableau de Bord</a> | <a href="../utilisateurs/deconnexion.php">Déconnexion</a></p>
    </header>

    <main>
        <?php if (!empty($message)): ?>
            <p style="color: <?php echo (strpos($message, '❌') !== false) ? 'red' : 'green'; ?>;"><?php echo $message; ?></p>
        <?php endif; ?>

        <h2>Liste Complète des Produits</h2>

        <?php if (empty($all_products)): ?>
            <p>Aucun produit n'est actuellement publié sur la plateforme.</p>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Titre</th>
                        <th>Prix</th>
                        <th>Producteur</th>
                        <th>Date Publication</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($all_products as $product): ?>
                    <tr>
                        <td>#<?php echo $product['id']; ?></td>
                        <td><?php echo htmlspecialchars($product['titre']); ?></td>
                        <td><?php echo number_format($product['prix'], 2, ',', ' '); ?> €</td>
                        <td><?php echo htmlspecialchars($product['producer_name']); ?></td>
                        <td><?php echo date('d/m/Y', strtotime($product['created_at'])); ?></td>
                        <td>
                            <a href="../produits/modifier_produit.php?id=<?php echo $product['id']; ?>">Modifier</a> |
                            
                            <a href="gestion_produits.php?action=supprimer&id=<?php echo $product['id']; ?>" 
                               onclick="return confirm('Êtes-vous sûr de vouloir supprimer ce produit de la plateforme ?');"
                               style="color: red;">Supprimer</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </main>
</body>
</html>

<?php
$conn->close();
?>