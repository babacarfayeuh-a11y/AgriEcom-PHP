<?php
session_start();
include("../config/connexion.php");

// 1. Vérification de la connexion: Si non connecté, rediriger
if (!isset($_SESSION["user_id"])) {
    header("Location: connexion.php");
    exit;
}

$user_id = $_SESSION["user_id"];
$user_role = $_SESSION["role"];
$user_data = null;
$my_products = [];
$my_orders = [];

// 2. Récupérer les informations de l'utilisateur
$sql_user = "SELECT name, email, role, status FROM users WHERE id = ?";
$stmt_user = $conn->prepare($sql_user);
$stmt_user->bind_param("i", $user_id);
$stmt_user->execute();
$result_user = $stmt_user->get_result();

if ($result_user->num_rows === 1) {
    $user_data = $result_user->fetch_assoc();
} else {
    // Si l'utilisateur n'est pas trouvé
    session_destroy();
    header("Location: connexion.php");
    exit;
}
$stmt_user->close();


// 3. Récupérer les produits si l'utilisateur est un producteur
if ($user_role === 'producer') {
    $sql_prod = "SELECT id, titre, prix, created_at FROM produits WHERE user_id = ? ORDER BY created_at DESC";
    $stmt_prod = $conn->prepare($sql_prod);
    $stmt_prod->bind_param("i", $user_id);
    $stmt_prod->execute();
    $result_prod = $stmt_prod->get_result();
    
    while($row = $result_prod->fetch_assoc()) {
        $my_products[] = $row;
    }
    $stmt_prod->close();
}

// 4. Récupérer les commandes de l'utilisateur (l'acheteur)
$sql_orders = "SELECT 
                c.id AS order_id, c.quantity, c.status, c.created_at,
                p.titre AS product_title, p.prix AS unit_price
               FROM commandes c
               JOIN produits p ON c.produit_id = p.id
               WHERE c.user_id = ?
               ORDER BY c.created_at DESC";
$stmt_orders = $conn->prepare($sql_orders);
$stmt_orders->bind_param("i", $user_id);
$stmt_orders->execute();
$result_orders = $stmt_orders->get_result();

while($row = $result_orders->fetch_assoc()) {
    $my_orders[] = $row;
}
$stmt_orders->close();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Mon Profil - AgriEcom</title>
    <link rel="stylesheet" href="../style.css">
</head>
<body>
    <header>
        <h1>Mon Profil</h1>
        <a href="../index.php">Accueil</a> | 
        <a href="deconnexion.php">Déconnexion</a>
    </header>

    <main>
        <h2>Informations Personnelles</h2>
        <p><strong>Nom:</strong> <?php echo htmlspecialchars($user_data['name']); ?></p>
        <p><strong>Email:</strong> <?php echo htmlspecialchars($user_data['email']); ?></p>
        <p><strong>Rôle:</strong> <?php echo strtoupper($user_data['role']); ?></p>
        <p><strong>Statut du Compte:</strong> <?php echo ($user_data['status'] === 'active') ? 'Actif' : 'Bloqué'; ?></p>

        <hr>
        
        <?php if ($user_role === 'producer'): ?>
            <h2>Mes Produits Publiés (Producteur)</h2>
            <p><a href="../produits/ajouter_produit.php">Ajouter un nouveau produit</a></p>
            
            <?php if (empty($my_products)): ?>
                <p>Vous n'avez pas encore publié de produits.</p>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>Titre</th>
                            <th>Prix</th>
                            <th>Date de Publication</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($my_products as $product): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($product['titre']); ?></td>
                            <td><?php echo number_format($product['prix'], 2, ',', ' '); ?> €</td>
                            <td><?php echo date('d/m/Y', strtotime($product['created_at'])); ?></td>
                            <td>
                                <a href="../produits/modifier_produit.php?id=<?php echo $product['id']; ?>">Modifier</a> |
                                <a href="../produits/supprimer_produit.php?id=<?php echo $product['id']; ?>" onclick="return confirm('Êtes-vous sûr de vouloir supprimer ce produit ?');">Supprimer</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
            <hr>
        <?php endif; ?>
        
        <h2>Mes Commandes</h2>
        <?php if (empty($my_orders)): ?>
            <p>Vous n'avez pas encore passé de commandes.</p>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>N° Commande</th>
                        <th>Produit</th>
                        <th>Quantité</th>
                        <th>Total</th>
                        <th>Statut</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($my_orders as $order): ?>
                    <tr>
                        <td>#<?php echo $order['order_id']; ?></td>
                        <td><?php echo htmlspecialchars($order['product_title']); ?></td>
                        <td><?php echo $order['quantity']; ?></td>
                        <td><strong><?php echo number_format($order['unit_price'] * $order['quantity'], 2, ',', ' '); ?> €</strong></td>
                        <td><?php echo strtoupper(str_replace('_', ' ', $order['status'])); ?></td>
                        <td><?php echo date('d/m/Y', strtotime($order['created_at'])); ?></td>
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