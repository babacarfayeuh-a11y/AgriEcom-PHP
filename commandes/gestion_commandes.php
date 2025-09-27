<?php
session_start();
include("../config/connexion.php");

// 1. VÉRIFICATION DE L'ACCÈS ADMIN
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] != "admin") {
    header("Location: ../utilisateurs/connexion.php");
    exit;
}

$message = "";

// 2. TRAITEMENT DU CHANGEMENT DE STATUT
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["action"]) && $_POST["action"] == "update_status") {
    $order_id = intval($_POST["order_id"] ?? 0);
    $new_status = $_POST["status"] ?? '';
    
    // S'assurer que le nouveau statut est valide
    if (in_array($new_status, ['confirmee', 'annulee', 'en_attente'])) {
        $sql_update = "UPDATE commandes SET status = ? WHERE id = ?";
        $stmt_update = $conn->prepare($sql_update);
        $stmt_update->bind_param("si", $new_status, $order_id);
        
        if ($stmt_update->execute()) {
            $message = "✅ Statut de la commande #{$order_id} mis à jour : {$new_status}.";
        } else {
            $message = "❌ Erreur lors de la mise à jour : " . $conn->error;
        }
        $stmt_update->close();
    } else {
        $message = "❌ Statut invalide.";
    }
}

// 3. RÉCUPÉRATION DE TOUTES LES COMMANDES
$all_orders = [];
$sql_all = "SELECT 
            c.id AS order_id, c.quantity, c.status, c.created_at,
            p.titre AS product_title, p.prix AS unit_price,
            u_client.name AS client_name, u_producer.name AS producer_name
            FROM commandes c
            JOIN produits p ON c.produit_id = p.id
            JOIN users u_client ON c.user_id = u_client.id
            JOIN users u_producer ON p.user_id = u_producer.id
            ORDER BY c.created_at DESC";

$result_all = $conn->query($sql_all);

if ($result_all) {
    while($row = $result_all->fetch_assoc()) {
        $all_orders[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Gestion des Commandes - Admin</title>
    <link rel="stylesheet" href="../style.css">
</head>
<body>
    <header>
        <h1>Gestion de toutes les Commandes</h1>
        <p><a href="../admin/tableau_de_bord.php">Tableau de Bord Admin</a> | <a href="../utilisateurs/deconnexion.php">Déconnexion</a></p>
    </header>

    <main>
        <?php if (!empty($message)): ?>
            <p style="color: <?php echo (strpos($message, '❌') !== false) ? 'red' : 'green'; ?>;"><?php echo $message; ?></p>
        <?php endif; ?>

        <h2>Liste Complète des Commandes</h2>

        <?php if (empty($all_orders)): ?>
            <p>Aucune commande enregistrée pour l'instant.</p>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>N° Commande</th>
                        <th>Client</th>
                        <th>Produit</th>
                        <th>Producteur</th>
                        <th>Quantité</th>
                        <th>Total</th>
                        <th>Statut</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($all_orders as $order): ?>
                    <tr>
                        <td>#<?php echo $order['order_id']; ?></td>
                        <td><?php echo htmlspecialchars($order['client_name']); ?></td>
                        <td><?php echo htmlspecialchars($order['product_title']); ?></td>
                        <td><?php echo htmlspecialchars($order['producer_name']); ?></td>
                        <td><?php echo $order['quantity']; ?></td>
                        <td><?php echo number_format($order['unit_price'] * $order['quantity'], 2, ',', ' '); ?> €</td>
                        <td><?php echo strtoupper(str_replace('_', ' ', $order['status'])); ?></td>
                        <td>
                            <form method="POST" style="display: inline;">
                                <input type="hidden" name="action" value="update_status">
                                <input type="hidden" name="order_id" value="<?php echo $order['order_id']; ?>">
                                <select name="status">
                                    <option value="en_attente" <?php echo ($order['status'] == 'en_attente' ? 'selected' : ''); ?>>En Attente</option>
                                    <option value="confirmee" <?php echo ($order['status'] == 'confirmee' ? 'selected' : ''); ?>>Confirmée</option>
                                    <option value="annulee" <?php echo ($order['status'] == 'annulee' ? 'selected' : ''); ?>>Annulée</option>
                                </select>
                                <button type="submit">OK</button>
                            </form>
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