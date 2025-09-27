<?php
session_start();
include("../config/connexion.php");

// 1. VÉRIFICATION DE L'ACCÈS ADMIN
// Rediriger si non connecté ou si le rôle n'est pas 'admin'
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] != "admin") {
    header("Location: ../utilisateurs/connexion.php");
    exit;
}

// 2. RÉCUPÉRATION DES STATISTIQUES CLÉS
$stats = [];

// Fonction utilitaire pour récupérer le compte
function get_count($conn, $table, $condition = "") {
    $sql = "SELECT COUNT(*) AS total FROM " . $table . ($condition ? " WHERE " . $condition : "");
    $result = $conn->query($sql);
    return $result->fetch_assoc()['total'];
}

// Stats des utilisateurs
$stats['total_users'] = get_count($conn, 'users');
$stats['total_producers'] = get_count($conn, 'users', "role = 'producer'");
$stats['total_blocked'] = get_count($conn, 'users', "status = 'blocked'");

// Stats des produits
$stats['total_products'] = get_count($conn, 'produits');

// Stats des commandes
$stats['total_orders'] = get_count($conn, 'commandes');
$stats['pending_orders'] = get_count($conn, 'commandes', "status = 'en_attente'");

$conn->close();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Tableau de Bord - Administration</title>
    <link rel="stylesheet" href="../style.css">
    <style>
        /* Style spécifique pour le tableau de bord admin */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .stat-card {
            background: #f4f4f4;
            padding: 15px;
            border-radius: 8px;
            text-align: center;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .stat-card h3 {
            margin: 0 0 5px 0;
            color: #555;
            font-size: 1em;
        }
        .stat-card p {
            font-size: 2em;
            font-weight: bold;
            color: #333;
        }
        .navigation-admin a {
            display: block;
            margin: 10px 0;
            padding: 10px;
            background: #007bff;
            color: white;
            text-decoration: none;
            border-radius: 4px;
            text-align: center;
        }
        .navigation-admin a:hover {
            background: #0056b3;
        }
    </style>
</head>
<body>
    <header>
        <h1>Tableau de Bord Administrateur</h1>
        <p>Bienvenue, Admin | <a href="../utilisateurs/deconnexion.php">Déconnexion</a></p>
    </header>

    <main>
        <h2>Aperçu de la Plateforme AgriEcom</h2>

        <div class="stats-grid">
            <div class="stat-card">
                <h3>Total Utilisateurs</h3>
                <p><?php echo $stats['total_users']; ?></p>
            </div>
            <div class="stat-card">
                <h3>Total Producteurs</h3>
                <p><?php echo $stats['total_producers']; ?></p>
            </div>
            <div class="stat-card" style="background: #f8d7da;">
                <h3>Comptes Bloqués</h3>
                <p><?php echo $stats['total_blocked']; ?></p>
            </div>
            <div class="stat-card">
                <h3>Total Produits</h3>
                <p><?php echo $stats['total_products']; ?></p>
            </div>
            <div class="stat-card">
                <h3>Total Commandes</h3>
                <p><?php echo $stats['total_orders']; ?></p>
            </div>
            <div class="stat-card" style="background: #fff3cd;">
                <h3>Commandes en Attente</h3>
                <p><?php echo $stats['pending_orders']; ?></p>
            </div>
        </div>

        <h2>Navigation Administrative</h2>
        <div class="navigation-admin">
            <a href="gestion_utilisateurs.php">Gérer les Utilisateurs (Bloquer/Débloquer)</a>
            <a href="gestion_produits.php">Gérer les Produits (Supprimer/Modifier)</a>
            <a href="../commandes/gestion_commandes.php">Gérer toutes les Commandes (Changer Statut)</a>
            <a href="../index.php">Retour au Site</a>
        </div>
    </main>
</body>
</html>