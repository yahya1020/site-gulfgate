<?php
// Script de diagnostic pour identifier les problèmes
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "projet";

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Connexion échouée : " . $conn->connect_error);
}

echo "<h1>Diagnostic de la base de données</h1>";

// 1. Vérifier les tables existantes
echo "<h2>1. Tables existantes :</h2>";
$result = $conn->query("SHOW TABLES");
if ($result) {
    while($row = $result->fetch_array()) {
        echo "✅ Table : " . $row[0] . "<br>";
    }
} else {
    echo "❌ Erreur lors de la récupération des tables<br>";
}

// 2. Vérifier la structure de la table details_commande
echo "<h2>2. Structure de la table details_commande :</h2>";
$result = $conn->query("DESCRIBE details_commande");
if ($result) {
    echo "<table border='1'><tr><th>Champ</th><th>Type</th><th>Null</th><th>Clé</th><th>Default</th><th>Extra</th></tr>";
    while($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . $row['Field'] . "</td>";
        echo "<td>" . $row['Type'] . "</td>";
        echo "<td>" . $row['Null'] . "</td>";
        echo "<td>" . $row['Key'] . "</td>";
        echo "<td>" . $row['Default'] . "</td>";
        echo "<td>" . $row['Extra'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "❌ La table details_commande n'existe pas ! C'est le problème !<br>";
    echo "Vous devez créer cette table avec le script SQL fourni.<br>";
}

// 3. Compter les enregistrements
echo "<h2>3. Nombre d'enregistrements :</h2>";
$tables = ['useur', 'commandes', 'details_commande'];

foreach ($tables as $table) {
    $result = $conn->query("SELECT COUNT(*) as count FROM $table");
    if ($result) {
        $count = $result->fetch_assoc()['count'];
        echo "📊 Table $table : $count enregistrements<br>";
    } else {
        echo "❌ Erreur sur la table $table<br>";
    }
}

// 4. Afficher les dernières commandes et leurs détails
echo "<h2>4. Dernières commandes avec détails :</h2>";
$query = "
    SELECT 
        c.id as commande_id,
        c.total,
        c.date_commande,
        u.prenom,
        u.nom,
        COUNT(dc.id) as nb_details
    FROM commandes c
    JOIN useur u ON c.user_id = u.id
    LEFT JOIN details_commande dc ON c.id = dc.commande_id
    GROUP BY c.id
    ORDER BY c.date_commande DESC
    LIMIT 5
";

$result = $conn->query($query);
if ($result && $result->num_rows > 0) {
    echo "<table border='1'><tr><th>ID Commande</th><th>Client</th><th>Total</th><th>Date</th><th>Nb Détails</th></tr>";
    while($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . $row['commande_id'] . "</td>";
        echo "<td>" . htmlspecialchars($row['prenom']) . " " . htmlspecialchars($row['nom']) . "</td>";
        echo "<td>" . htmlspecialchars($row['total']) . "DH</td>";
        echo "<td>" . $row['date_commande'] . "</td>";
        echo "<td>" . ($row['nb_details'] > 0 ? "✅ " . $row['nb_details'] : "❌ 0") . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "Aucune commande trouvée.<br>";
}

// 5. Afficher le contenu brut de details_commande
echo "<h2>5. Contenu de la table details_commande :</h2>";
$result = $conn->query("SELECT * FROM details_commande ORDER BY id DESC LIMIT 10");
if ($result && $result->num_rows > 0) {
    echo "<table border='1'><tr><th>ID</th><th>Commande ID</th><th>Produit</th><th>Prix Unit.</th><th>Quantité</th><th>Prix Total</th></tr>";
    while($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . $row['id'] . "</td>";
        echo "<td>" . htmlspecialchars($row['commande_id']) . "</td>";
        echo "<td>" . htmlspecialchars($row['nom_produit']) . "</td>";
        echo "<td>" . htmlspecialchars($row['prix_unitaire']) . "DH</td>";
        echo "<td>" . htmlspecialchars($row['quantite']) . "</td>";
        echo "<td>" . htmlspecialchars($row['prix_total']) . "DH</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "❌ Aucun détail de commande trouvé ! C'est le problème principal.<br>";
}

$conn->close();
?>

<style>
    body { font-family: Arial, sans-serif; margin: 20px; }
    h1 { color: #0bc4a8; }
    h2 { color: #333; border-bottom: 2px solid #0bc4a8; }
    table { border-collapse: collapse; margin: 10px 0; }
    th { background: #0bc4a8; color: white; padding: 8px; }
    td { padding: 8px; }
    .success { color: green; }
    .error { color: red; }
</style>