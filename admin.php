<?php
session_start();

// Vérifier si l'administrateur est connecté.
// Si non, le rediriger vers la page de connexion.
if (!isset($_SESSION['is_admin_logged_in']) || $_SESSION['is_admin_logged_in'] !== true) {
    header('Location: admin_login.php');
    exit;
}

// --- Configuration & Connexion ---
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "projet";
$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Connexion échouée: " . $conn->connect_error);
}

$message = ''; // Pour afficher des messages de succès/erreur

// --- GESTION DES ACTIONS ---

// GESTION DE LA DÉCONNEXION
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: admin_login.php');
    exit;
}

// 1. SUPPRESSION D'UN PRODUIT
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    
    // D'abord, récupérer le nom de l'image pour la supprimer du serveur
    $stmt_select = $conn->prepare("SELECT image FROM produits WHERE id = ?");
    $stmt_select->bind_param("i", $id);
    $stmt_select->execute();
    $result = $stmt_select->get_result();
    if ($row = $result->fetch_assoc()) {
        $image_path = 'image/' . $row['image'];
        if (file_exists($image_path) && !is_dir($image_path)) {
            unlink($image_path); // Supprimer le fichier image
        }
    }
    $stmt_select->close();

    // Ensuite, supprimer le produit de la base de données
    $stmt_delete = $conn->prepare("DELETE FROM produits WHERE id = ?");
    $stmt_delete->bind_param("i", $id);
    if ($stmt_delete->execute()) {
        $message = "Produit supprimé avec succès.";
    } else {
        $message = "Erreur lors de la suppression du produit.";
    }
    $stmt_delete->close();
    header("Location: admin.php?message=" . urlencode($message));
    exit();
}

// 2. AJOUT OU MODIFICATION D'UN PRODUIT
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'];
    $description = $_POST['description'];
    $price = floatval($_POST['price']);
    $image_name = $_POST['current_image'] ?? ''; // Pour la modification

    // Gestion de l'upload de l'image
    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $target_dir = "image/";
        // Pour éviter les conflits, on peut utiliser un nom unique
        $image_name = time() . '_' . basename($_FILES["image"]["name"]);
        $target_file = $target_dir . $image_name;
        
        if (!move_uploaded_file($_FILES["image"]["tmp_name"], $target_file)) {
            $message = "Erreur lors de l'upload de l'image.";
            $image_name = $_POST['current_image'] ?? ''; // Garder l'ancienne image si l'upload échoue
        }
    }

    // Si c'est une MODIFICATION
    if (isset($_POST['update_product'])) {
        $id = intval($_POST['id']);
        $stmt = $conn->prepare("UPDATE produits SET name = ?, description = ?, price = ?, image = ? WHERE id = ?");
        $stmt->bind_param("ssdsi", $name, $description, $price, $image_name, $id);
        $message = $stmt->execute() ? "Produit mis à jour avec succès." : "Erreur lors de la mise à jour.";
        $stmt->close();
    } 
    // Si c'est un AJOUT
    elseif (isset($_POST['add_product'])) {
        $stmt = $conn->prepare("INSERT INTO produits (name, description, price, image) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssds", $name, $description, $price, $image_name);
        $message = $stmt->execute() ? "Produit ajouté avec succès." : "Erreur lors de l'ajout.";
        $stmt->close();
    }
    header("Location: admin.php?message=" . urlencode($message));
    exit();
}

// --- PRÉPARATION DE L'AFFICHAGE ---

$product_to_edit = null;
if (isset($_GET['edit'])) {
    $id = intval($_GET['edit']);
    $stmt = $conn->prepare("SELECT * FROM produits WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $product_to_edit = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

$products_result = $conn->query("SELECT * FROM produits ORDER BY id DESC");

if(isset($_GET['message'])) {
    $message = htmlspecialchars($_GET['message']);
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Administration des Produits - GulfGate</title>
    <link rel="stylesheet" href="styles.css">
    <style>
        body { font-family: 'Montserrat', sans-serif; background-color: #f4f7f6; color: #333; }
        .admin-container { max-width: 1200px; margin: 2rem auto; padding: 2rem; background: white; border-radius: 15px; box-shadow: 0 5px 20px rgba(0,0,0,0.08); }
        h1, h2 { color: var(--gg-blue-dark); text-align: center; margin-bottom: 2rem; }
        .message { padding: 1rem; background: #d4edda; color: #155724; border: 1px solid #c3e6cb; border-radius: 8px; margin-bottom: 1.5rem; text-align: center; }
        .form-container { background: #fdfdfd; padding: 2rem; border-radius: 10px; border: 1px solid #eef; margin-bottom: 2rem; }
        .form-container input, .form-container textarea { width: 100%; padding: 0.8rem; margin-bottom: 1rem; border: 1px solid #ddd; border-radius: 5px; font-size: 1rem; }
        .form-container button { background: var(--gg-orange); color: white; padding: 0.8rem 1.5rem; border: none; border-radius: 5px; cursor: pointer; font-size: 1rem; font-weight: bold; }
        .form-container button:hover { background: #e55c32; }
        .product-table { width: 100%; border-collapse: collapse; }
        .product-table th, .product-table td { padding: 1rem; border-bottom: 1px solid #ddd; text-align: left; vertical-align: middle; }
        .product-table th { background: #f8f9fa; }
        .product-table img { width: 60px; height: 60px; object-fit: cover; border-radius: 5px; }
        .actions a { margin-right: 10px; text-decoration: none; padding: 5px 10px; border-radius: 4px; }
        .edit-btn { background: #ffc107; color: #333; }
        .delete-btn { background: #dc3545; color: white; }
    </style>
</head>
<body>
    <div class="admin-container">
        <div style="text-align: right; margin-bottom: 1rem;">
            <a href="admin.php?logout=true" style="text-decoration: none; background: #6c757d; color: white; padding: 8px 15px; border-radius: 5px;">
                Déconnexion
            </a>
        </div>

        <h1>⚙️ Administration des Produits</h1>

        <?php if ($message): ?>
            <div class="message"><?= $message ?></div>
        <?php endif; ?>

        <!-- Formulaire de modification ou d'ajout -->
        <div class="form-container">
            <h2><?= $product_to_edit ? 'Modifier le produit' : 'Ajouter un nouveau produit' ?></h2>
            <form action="admin.php" method="POST" enctype="multipart/form-data">
                <?php if ($product_to_edit): ?>
                    <input type="hidden" name="id" value="<?= $product_to_edit['id'] ?>">
                    <input type="hidden" name="current_image" value="<?= $product_to_edit['image'] ?>">
                <?php endif; ?>

                <label for="name">Nom du produit</label>
                <input type="text" name="name" id="name" value="<?= $product_to_edit['name'] ?? '' ?>" required>

                <label for="description">Description</label>
                <textarea name="description" id="description" rows="4" required><?= $product_to_edit['description'] ?? '' ?></textarea>

                <label for="price">Prix (DH)</label>
                <input type="number" name="price" id="price" step="0.01" value="<?= $product_to_edit['price'] ?? '' ?>" required>

                <label for="image">Image du produit</label>
                <input type="file" name="image" id="image" accept="image/*">
                <?php if (isset($product_to_edit['image'])): ?>
                    <p>Image actuelle: <?= $product_to_edit['image'] ?> <img src="image/<?= $product_to_edit['image'] ?>" alt="" width="40"></p>
                <?php endif; ?>

                <?php if ($product_to_edit): ?>
                    <button type="submit" name="update_product">Mettre à jour</button>
                    <a href="admin.php" style="margin-left: 1rem; color: #555;">Annuler la modification</a>
                <?php else: ?>
                    <button type="submit" name="add_product">Ajouter le produit</button>
                <?php endif; ?>
            </form>
        </div>

        <!-- Liste des produits -->
        <h2>Liste des produits existants</h2>
        <table class="product-table">
            <thead>
                <tr>
                    <th>Image</th>
                    <th>Nom</th>
                    <th>Prix</th>
                    <th>Description</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php while($product = $products_result->fetch_assoc()): ?>
                <tr>
                    <td><img src="image/<?= htmlspecialchars($product['image']) ?>" alt="<?= htmlspecialchars($product['name']) ?>"></td>
                    <td><?= htmlspecialchars($product['name']) ?></td>
                    <td><?= number_format($product['price'], 2) ?>DH</td>
                    <td><?= htmlspecialchars(substr($product['description'], 0, 100)) ?>...</td>
                    <td class="actions">
                        <a href="admin.php?edit=<?= $product['id'] ?>" class="edit-btn">Modifier</a>
                        <a href="admin.php?delete=<?= $product['id'] ?>" class="delete-btn" onclick="return confirm('Êtes-vous sûr de vouloir supprimer ce produit ?')">Supprimer</a>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
        <div style="text-align: center; margin-top: 2rem;">
            <a href="index.html" class="btn">🏠 Retour au site</a>
        </div>
    </div>
</body>
</html>

<?php
$conn->close();
?>