<?php
// Connexion à la base de données
$servername = "localhost";
$username = "root"; 
$password = ""; 
$dbname = "projet";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Connexion échouée : " . $conn->connect_error);
}

// ----- SUPPRESSION D'UN UTILISATEUR (et ses commandes) -----
if (isset($_GET['supprimer'])) {
    $id = $_GET['supprimer'];
    $conn->query("DELETE FROM useur WHERE id=$id");
    header("Location: test.php");
}

// ----- SUPPRESSION D'UNE COMMANDE -----
if (isset($_GET['supprimer_commande'])) {
    $id = $_GET['supprimer_commande'];
    $conn->query("DELETE FROM commandes WHERE id=$id");
    header("Location: test.php");
}

// Récupérer les données des utilisateurs
$users_result = $conn->query("SELECT * FROM useur ORDER BY date_inscription DESC");

// Récupérer les données des commandes avec détails
$commandes_query = "
    SELECT 
        c.id as commande_id,
        c.total,
        c.date_commande,
        c.statut,
        u.prenom,
        u.nom,
        u.email,
        GROUP_CONCAT(
            CONCAT(dc.nom_produit, ' (x', dc.quantite, ') - ', dc.prix_total, 'DH')
            SEPARATOR '<br>'
        ) as details_produits
    FROM commandes c
    JOIN useur u ON c.user_id = u.id
    LEFT JOIN details_commande dc ON c.id = dc.commande_id
    GROUP BY c.id
    ORDER BY c.date_commande DESC
";
$commandes_result = $conn->query($commandes_query);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <title>Gestion des utilisateurs et commandes</title>
  <style>
    body { 
        font-family: Arial; 
        margin:20px; 
        background: #f5f5f5; 
    }
    .container {
        background: white;
        padding: 20px;
        border-radius: 10px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        margin-bottom: 20px;
    }
    table { 
        border-collapse: collapse; 
        width: 100%; 
        margin-bottom:20px; 
    }
    th, td { 
        border: 1px solid #ddd; 
        padding: 12px; 
        text-align: left; 
    }
    th { 
        background: #0bc4a8; 
        color: white;
        font-weight: bold;
    }
    tr:nth-child(even) {
        background-color: #f9f9f9;
    }
    tr:hover {
        background-color: #f5f5f5;
    }
    .btn {
        padding: 8px 16px;
        margin: 5px;
        border: none;
        border-radius: 4px;
        cursor: pointer;
        text-decoration: none;
        display: inline-block;
    }
    .btn-danger {
        background: #dc3545;
        color: white;
    }
    .btn-danger:hover {
        background: #c82333;
    }
    .status-badge {
        padding: 4px 8px;
        border-radius: 4px;
        font-size: 12px;
        font-weight: bold;
    }
    .status-confirmee {
        background: #d4edda;
        color: #155724;
    }
    .status-en-cours {
        background: #fff3cd;
        color: #856404;
    }
    .total-price {
        font-weight: bold;
        color: #0bc4a8;
        font-size: 16px;
    }
    .section-title {
        color: #333;
        border-bottom: 3px solid #0bc4a8;
        padding-bottom: 10px;
        margin-bottom: 20px;
    }
    .stats {
        display: flex;
        gap: 20px;
        margin-bottom: 30px;
    }
    .stat-card {
        background: #0bc4a8;
        color: white;
        padding: 20px;
        border-radius: 8px;
        text-align: center;
        flex: 1;
    }
    .stat-number {
        font-size: 24px;
        font-weight: bold;
    }
  </style>
</head>
<body>
    <h1 style="text-align: center; color: #333;">🛍️ Administration - GulfGate</h1>
    
    <!-- Statistiques -->
    <div class="stats">
        <?php
        $stats_users = $conn->query("SELECT COUNT(*) as total FROM useur")->fetch_assoc()['total'];
        $stats_commandes = $conn->query("SELECT COUNT(*) as total FROM commandes")->fetch_assoc()['total'];
        $stats_ca = $conn->query("SELECT SUM(total) as ca FROM commandes")->fetch_assoc()['ca'] ?? 0;
        ?>
        <div class="stat-card">
            <div class="stat-number"><?= $stats_users ?></div>
            <div>Utilisateurs</div>
        </div>
        <div class="stat-card">
            <div class="stat-number"><?= $stats_commandes ?></div>
            <div>Commandes</div>
        </div>
        <div class="stat-card">
            <div class="stat-number"><?= number_format($stats_ca, 2) ?>DH</div>
            <div>Chiffre d'affaires</div>
        </div>
    </div>

    <!-- Section Commandes -->
    <div class="container">
        <h2 class="section-title">📋 Commandes récentes</h2>
        <table>
            <tr>
                <th>N° Commande</th>
                <th>Client</th>
                <th>Email</th>
                <th>Produits commandés</th>
                <th>Total</th>
                <th>Date</th>
                <th>Statut</th>
                <th>Actions</th>
            </tr>
            <?php while($row = $commandes_result->fetch_assoc()) { ?>
                <tr>
                    <td>#<?= str_pad($row['commande_id'], 6, '0', STR_PAD_LEFT) ?></td>
                    <td><?= htmlspecialchars($row['prenom'] . ' ' . $row['nom']) ?></td>
                    <td><?= htmlspecialchars($row['email']) ?></td>
                    <td>
                        <div style="max-width: 300px; font-size: 14px;">
                            <?= $row['details_produits'] ?: 'Aucun détail' ?>
                        </div>
                    </td>
                    <td class="total-price"><?= number_format($row['total'], 2) ?>DH</td>
                    <td><?= date('d/m/Y H:i', strtotime($row['date_commande'])) ?></td>
                    <td>
                        <span class="status-badge status-<?= strtolower(str_replace(' ', '-', $row['statut'])) ?>">
                            <?= $row['statut'] ?>
                        </span>
                    </td>
                    <td>
                        <a href="test.php?supprimer_commande=<?= $row['commande_id'] ?>" 
                           class="btn btn-danger"
                           onclick="return confirm('Supprimer cette commande ?')">
                           🗑️ Supprimer
                        </a>
                    </td>
                </tr>
            <?php } ?>
        </table>
    </div>

    <!-- Section Utilisateurs -->
    <div class="container">
        <h2 class="section-title">👥 Liste des utilisateurs</h2>
        <table>
            <tr>
                <th>ID</th>
                <th>Prénom</th>
                <th>Nom</th>
                <th>Email</th>
                <th>Carte</th>
                <th>Expiration</th>
                <th>Date inscription</th>
                <th>Actions</th>
            </tr>
            <?php while($row = $users_result->fetch_assoc()) { ?>
                <tr>
                    <td><?= $row['id'] ?></td>
                    <td><?= htmlspecialchars($row['prenom']) ?></td>
                    <td><?= htmlspecialchars($row['nom']) ?></td>
                    <td><?= htmlspecialchars($row['email']) ?></td>
                    <td><?= htmlspecialchars(substr($row['carte'], 0, 4) . '****') ?></td>
                    <td><?= htmlspecialchars($row['expiration']) ?></td>
                    <td><?= date('d/m/Y H:i', strtotime($row['date_inscription'])) ?></td>
                    <td>
                        <a href="test.php?supprimer=<?= $row['id'] ?>" 
                           class="btn btn-danger"
                           onclick="return confirm('Supprimer cet utilisateur et toutes ses commandes ?')">
                           🗑️ Supprimer
                        </a>
                    </td>
                </tr>
            <?php } ?>
        </table>
    </div>

    <div style="text-align: center; margin-top: 30px;">
        <a href="index.html" class="btn" style="background: #0bc4a8; color: white; padding: 12px 24px;">
            🏠 Retour au site
        </a>
        <a href="admin.php" class="btn" style="background: #3a8dde; color: white; padding: 12px 24px;">
            ⚙️ Gérer les produits
        </a>
    </div>
</body>
</html>