<?php
session_start();
include("../config/connexion.php");

// 1. VÉRIFICATION DE L'ACCÈS
// Seuls les producteurs ou les admins sont autorisés à voir cette liste de gestion
if (!isset($_SESSION["user_id"]) || ($_SESSION["role"] != "producer" && $_SESSION["role"] != "admin")) {
    header("Location: ../utilisateurs/connexion.php");
    exit;
}

$user_id = $_SESSION["user_id"];
$user_role = $_SESSION["role"];

// 2. RÉCUPÉRATION DES PRODUITS
// Si admin, tous les produits. Si producteur, seulement ses produits.
$sql = "SELECT id, titre, prix, image, created_at FROM produits";
$params = [];
$types = "";

if ($user_role == 'producer') {
    $sql .= " WHERE user_id = ?";
    $params[] = &$user_id;
    $types = "i";
}

$sql .= " ORDER BY created_at DESC";

$stmt = $conn->prepare($sql);

if ($types) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$result = $stmt->get_result();
$products = [];

while($row = $result->fetch_assoc()) {
    $products[] = $row;
}
$stmt->close();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Liste des Produits à Gérer - AgriEcom</title>
    <link rel="stylesheet" href="../style.css">
</head>
<body>
    <header>
        <h1>Liste de Gestion des Produits (<?php echo strtoupper($user_role); ?>)</h1>
        <p><a href="../utilisateurs/profil.php">Mon Profil</a> | <a href="ajouter_produit.php">Ajouter un Produit</a></p>
    </header>

    <main>
        <h2><?php echo ($user_role == 'admin') ? 'Tous les produits sur la plateforme' : 'Vos produits publiés'; ?></h2>
        
        <?php if (empty($products)): ?>
            <p>Aucun produit à afficher.</p>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Image</th>
                        <th>Titre</th>
                        <th>Prix</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($products as $product): ?>
                    <tr>
                        <td>#<?php echo $product['id']; ?></td>
                        <td>
                            <?php if ($product['image']): ?>
                                <img src="/agriecom/uploads/<?php echo htmlspecialchars($product['image']); ?>" alt="Image du produit" ...>
                            <?php endif; ?>
                        </td>
                        <td><?php echo htmlspecialchars($product['titre']); ?></td>
                        <td><?php echo number_format($product['prix'], 2, ',', ' '); ?> €</td>
                        <td>
                            <a href="modifier_produit.php?id=<?php echo $product['id']; ?>">Modifier</a> |
                            <a href="supprimer_produit.php?id=<?php echo $product['id']; ?>" onclick="return confirm('Voulez-vous vraiment supprimer ce produit ?');" style="color: red;">Supprimer</a>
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