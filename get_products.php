<?php
// Configuration de la base de données
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "projet";

// Créer la connexion
$conn = new mysqli($servername, $username, $password, $dbname);

// Vérifier la connexion
if ($conn->connect_error) {
    // En production, il serait mieux de logguer l'erreur que de l'afficher
    die("Connection failed: " . $conn->connect_error);
}

// Récupérer les produits
$sql = "SELECT id, name, price, description, image, rating, rating_count FROM produits ORDER BY id DESC";
$result = $conn->query($sql);

$products = [];

if ($result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $row['price'] = floatval($row['price']); // S'assurer que le prix est un nombre flottant
        $row['rating'] = isset($row['rating']) ? floatval($row['rating']) : 0; // Gérer le cas où la colonne n'existe pas encore
        $row['rating_count'] = isset($row['rating_count']) ? intval($row['rating_count']) : 0;
        $products[] = $row;
    }
}

$conn->close();

// Renvoyer les produits au format JSON
header('Content-Type: application/json');
echo json_encode($products);
?>