<?php
session_start();
include("../config/connexion.php");

// 1. VÉRIFICATION DE L'ACCÈS ADMIN
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] != "admin") {
    header("Location: ../utilisateurs/connexion.php");
    exit;
}

$message = "";

// 2. TRAITEMENT DU CHANGEMENT DE STATUT (Bloquer/Débloquer)
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["user_id"]) && isset($_POST["action"])) {
    
    $target_user_id = intval($_POST["user_id"]);
    $action = $_POST["action"]; // 'block' ou 'unblock'
    $new_status = ($action == 'block') ? 'blocked' : 'active';
    
    // IMPORTANT: Empêcher l'admin de se bloquer lui-même ou un autre admin
    // Pour cet exemple, on empêche seulement de se bloquer soi-même.
    if ($target_user_id == $_SESSION["user_id"]) {
        $message = "❌ Erreur: Vous ne pouvez pas modifier votre propre statut.";
    } else {
        $sql_update = "UPDATE users SET status = ? WHERE id = ?";
        $stmt_update = $conn->prepare($sql_update);
        $stmt_update->bind_param("si", $new_status, $target_user_id);
        
        if ($stmt_update->execute()) {
            $message = "✅ Statut de l'utilisateur #{$target_user_id} mis à jour : " . strtoupper($new_status) . ".";
        } else {
            $message = "❌ Erreur lors de la mise à jour : " . $conn->error;
        }
        $stmt_update->close();
    }
}


// 3. RÉCUPÉRATION DE TOUS LES UTILISATEURS
$users = [];
$sql_all = "SELECT id, name, email, role, status, created_at FROM users ORDER BY created_at DESC";
$result_all = $conn->query($sql_all);

if ($result_all) {
    while($row = $result_all->fetch_assoc()) {
        $users[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Gestion des Utilisateurs - Admin</title>
    <link rel="stylesheet" href="../style.css">
</head>
<body>
    <header>
        <h1>Gestion des Utilisateurs</h1>
        <p><a href="tableau_de_bord.php">Tableau de Bord</a> | <a href="../utilisateurs/deconnexion.php">Déconnexion</a></p>
    </header>

    <main>
        <?php if (!empty($message)): ?>
            <p style="color: <?php echo (strpos($message, '❌') !== false) ? 'red' : 'green'; ?>;"><?php echo $message; ?></p>
        <?php endif; ?>

        <h2>Liste Complète des Comptes</h2>

        <?php if (empty($users)): ?>
            <p>Aucun utilisateur enregistré.</p>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nom</th>
                        <th>Email</th>
                        <th>Rôle</th>
                        <th>Statut</th>
                        <th>Date Inscription</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $user): ?>
                    <tr>
                        <td>#<?php echo $user['id']; ?></td>
                        <td><?php echo htmlspecialchars($user['name']); ?></td>
                        <td><?php echo htmlspecialchars($user['email']); ?></td>
                        <td><?php echo strtoupper($user['role']); ?></td>
                        <td style="color: <?php echo ($user['status'] == 'blocked') ? 'red' : 'green'; ?>; font-weight: bold;"><?php echo strtoupper($user['status']); ?></td>
                        <td><?php echo date('d/m/Y', strtotime($user['created_at'])); ?></td>
                        <td>
                            <?php if ($user['id'] != $_SESSION["user_id"]): ?>
                                <?php if ($user['status'] == 'active'): ?>
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                        <input type="hidden" name="action" value="block">
                                        <button type="submit" style="background-color: #dc3545; color: white;">Bloquer</button>
                                    </form>
                                <?php else: ?>
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                        <input type="hidden" name="action" value="unblock">
                                        <button type="submit" style="background-color: #28a745; color: white;">Débloquer</button>
                                    </form>
                                <?php endif; ?>
                            <?php else: ?>
                                (Vous)
                            <?php endif; ?>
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