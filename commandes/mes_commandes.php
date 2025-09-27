<?php
session_start();
include("../config/connexion.php");

// 1. Vérification de la connexion
if (!isset($_SESSION["user_id"])) {
    header("Location: ../utilisateurs/connexion.php");
    exit;
}

$user_id = $_SESSION["user_id"];
$my_orders = [];

// 2. Récupérer toutes les commandes de l'utilisateur, jointes aux produits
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
    <title>Mes Commandes - AgriEcom</title>
    <link rel="stylesheet" href="../style.css">
</head>
<body>
    <header>
        <h1>Mes Commandes Passées</h1>
        <p><a href="../index.php">Accueil</a> | <a href="../utilisateurs/profil.php">Mon Profil</a></p>
    </header>

    <main>
        <?php if (empty($my_orders)): ?>
            <p>Vous n'avez pas encore passé de commandes.</p>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>N° Commande</th>
                        <th>Produit</th>
                        <th>Quantité</th>
                        <th>Prix Unitaire</th>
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
                        <td><?php echo number_format($order['unit_price'], 2, ',', ' '); ?> €</td>
                        <td><strong><?php echo number_format($order['unit_price'] * $order['quantity'], 2, ',', ' '); ?> €</strong></td>
                        <td><?php echo strtoupper(str_replace('_', ' ', $order['status'])); ?></td>
                        <td><?php echo date('d/m/Y H:i', strtotime($order['created_at'])); ?></td>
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