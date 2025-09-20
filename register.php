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
    die("Connection failed: " . $conn->connect_error);
}

// Vérifier si le formulaire a été soumis
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['payer'])) {
    // Récupérer les données du formulaire
    $prenom = $_POST['prenom'];
    $nom = $_POST['nom'];
    $email = $_POST['email'];
    $carte = $_POST['carte'];
    $expiration = $_POST['expiration'];
    $cvc = $_POST['cvc'];
    
    // Récupérer les données du panier (envoyées via JavaScript)
    $panier_json = isset($_POST['panier']) ? $_POST['panier'] : '[]';
    $total = isset($_POST['total']) ? floatval($_POST['total']) : 0;
    
    // Date d'inscription
    $date_inscription = date('Y-m-d H:i:s');
    
    // Commencer une transaction
    $conn->begin_transaction();
    
    try {
        // 1. Insérer l'utilisateur
        $stmt_user = $conn->prepare("INSERT INTO useur (prenom, nom, email, carte, expiration, cvc, date_inscription) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt_user->bind_param("sssssss", $prenom, $nom, $email, $carte, $expiration, $cvc, $date_inscription);
        
        if ($stmt_user->execute()) {
            $user_id = $conn->insert_id; // Récupérer l'ID de l'utilisateur créé
            $stmt_user->close();
            
            // 2. Insérer la commande avec une requête préparée
            $statut = 'Confirmée';
            $stmt_commande = $conn->prepare("INSERT INTO commandes (user_id, total, date_commande, statut) VALUES (?, ?, ?, ?)");
            $stmt_commande->bind_param("idss", $user_id, $total, $date_inscription, $statut);
            
            if ($stmt_commande->execute()) {
                $commande_id = $conn->insert_id; // Récupérer l'ID de la commande
                $stmt_commande->close();
                
                // 3. Décoder le panier et insérer les détails avec une requête préparée
                $panier = json_decode($panier_json, true);
                
                if (is_array($panier) && !empty($panier)) {
                    $stmt_detail = $conn->prepare("INSERT INTO details_commande (commande_id, nom_produit, prix_unitaire, quantite, prix_total) VALUES (?, ?, ?, ?, ?)");
                    
                    foreach ($panier as $item) {
                        $nom_produit = $item['nom'];
                        $prix_unitaire = floatval($item['prix']);
                        $quantite = intval($item['quantite']);
                        $prix_total_item = $prix_unitaire * $quantite;
                        
                        $stmt_detail->bind_param("isdid", $commande_id, $nom_produit, $prix_unitaire, $quantite, $prix_total_item);
                        if (!$stmt_detail->execute()) {
                            throw new Exception("Erreur lors de l'insertion des détails: " . $stmt_detail->error);
                        }
                    }
                    $stmt_detail->close();
                }
            } else {
                throw new Exception("Erreur lors de l'insertion de la commande: " . $stmt_commande->error);
            }
        } else {
            throw new Exception("Erreur lors de l'insertion de l'utilisateur: " . $stmt_user->error);
        }
        
        // Valider la transaction
        $conn->commit();
        
        // Afficher la page de succès
        echo "<!DOCTYPE html>
        <html>
        <head>
            <meta charset='UTF-8'>
            <title>Paiement réussi</title>
            <style>
                body { font-family: Arial, sans-serif; text-align: center; padding: 50px; background: #f5f5f5; }
                .container { background: white; padding: 30px; border-radius: 10px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); max-width: 600px; margin: 0 auto; }
                .success { color: #0bc4a8; font-size: 24px; margin: 20px 0; }
                .btn { background: #0bc4a8; color: white; padding: 12px 24px; text-decoration: none; border-radius: 5px; display: inline-block; margin-top: 20px; }
                .order-summary { background: #f9f9f9; padding: 20px; border-radius: 5px; margin: 20px 0; text-align: left; }
                .order-item { display: flex; justify-content: space-between; margin: 10px 0; padding: 5px 0; border-bottom: 1px solid #eee; }
                .total { font-weight: bold; font-size: 18px; color: #0bc4a8; border-top: 2px solid #0bc4a8; padding-top: 10px; margin-top: 10px; }
            </style>
        </head>
        <body>
            <div class='container'>
                <h2>✅ Paiement réussi !</h2>
                <p class='success'>Merci " . htmlspecialchars($prenom) . " pour votre commande.</p>
                <p><strong>Numéro de commande :</strong> #" . str_pad($commande_id, 6, '0', STR_PAD_LEFT) . "</p>
                
                <div class='order-summary'>
                    <h3>Résumé de votre commande :</h3>";
        
        // Afficher les détails de la commande
        if (is_array($panier) && !empty($panier)) {
            foreach ($panier as $item) {
                echo "<div class='order-item'>
                        <span>" . htmlspecialchars($item['nom']) . " (x" . htmlspecialchars($item['quantite']) . ")</span>
                        <span>" . number_format($item['prix'] * $item['quantite'], 2) . "DH</span>
                      </div>";
            }
        }
        
        echo "          <div class='order-item total'>
                        <span>Total</span>
                        <span>" . number_format($total, 2) . "DH</span>
                      </div>
                </div>
                
                <p>Vos informations ont été enregistrées avec succès. Vous recevrez un email de confirmation.</p>
                <a href='index.html' class='btn'>Retour à l'accueil</a>
            </div>
            
        </body>
            
        </html>";
        
    } catch (Exception $e) {
        // Annuler la transaction en cas d'erreur
        $conn->rollback();
        echo "Erreur lors du traitement de la commande: " . $e->getMessage();
    }
}

// Fermer la connexion
$conn->close();
?>