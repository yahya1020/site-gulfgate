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
    die("Connexion échouée : " . $conn->connect_error);
}

// Récupérer l'ID du produit depuis l'URL
$product_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($product_id > 0) {
    // Requête pour récupérer les informations du produit
    $sql = "SELECT id, name, price, description, image, rating, rating_count FROM produits WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $product = $result->fetch_assoc();
    } else {
        $product = null;
    }
    $stmt->close();
} else {
    $product = null;
}

// --- NOUVEAU : Fonction PHP pour générer les étoiles ---
function generate_star_rating_php($rating, $count) {
    // Si pas de note, on retourne un placeholder pour garder la mise en page stable
    if (!$rating || $rating <= 0 || !$count || $count <= 0) {
        return '<div class="product-rating-placeholder"></div>';
    }

    $starsHtml = '';
    $fullStars = floor($rating);
    $halfStar = ($rating - $fullStars) >= 0.4 ? 1 : 0; // Seuil à 0.4 pour arrondir 4.4 à 4.5
    $emptyStars = 5 - $fullStars - $halfStar;

    $starsHtml .= str_repeat('<i class="fas fa-star"></i>', $fullStars);
    if ($halfStar) {
        $starsHtml .= '<i class="fas fa-star-half-alt"></i>';
    }
    $starsHtml .= str_repeat('<i class="far fa-star"></i>', $emptyStars);

    return '
        <div class="product-rating">
            ' . $starsHtml . '
            <span class="rating-count">(' . htmlspecialchars($count) . ' avis)</span>
        </div>
    ';
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $product ? htmlspecialchars($product['name']) : 'Produit introuvable'; ?> - GulfGate</title>
    <link rel="stylesheet" href="styles.css">
    <link rel="stylesheet" href="styles1.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
</head>
<body>
    <header>
        <nav class="header-nav">
            <a href="index.html" class="logo"> <!-- Lien vers l'accueil -->
                <img src="image/remove.png" alt="GulfGate Logo">
            </a>
            <ul class="nav-links">
                <!-- Liens modifiés pour pointer vers les sections de index.html -->
                <li><a href="index.html">Accueil</a></li>
                <li><a href="lookbook.html">Lookbook</a></li>
                <li><a href="index.html#products-section">Produits</a></li>
                <li><a href="index.html#about">À Propos</a></li>
                <li><a href="index.html#footer">Contact</a></li>
            </ul>
            <div class="header-actions">
                <button class="cart-icon" onclick="toggleCart()">
                    🛒<span class="cart-count" id="cartCount">0</span>
                </button>
                <button class="burger" id="burgerBtn" aria-label="Ouvrir le menu mobile" aria-expanded="false" aria-controls="mobileNav">
                    <span></span>
                    <span></span>
                    <span></span>
                </button>
            </div>
        </nav>
        <nav class="mobile-nav" id="mobileNav" aria-hidden="true">
            <ul>
                <li><a href="index.html" onclick="closeMobileNav()">Accueil</a></li>
                <li><a href="lookbook.html" onclick="closeMobileNav()">Lookbook</a></li>
                <li><a href="index.html#products-section" onclick="closeMobileNav()">Produits</a></li>
                <li><a href="index.html#about" onclick="closeMobileNav()">À Propos</a></li>
                <li><a href="index.html#footer" onclick="closeMobileNav()">Contact</a></li>
            </ul>
        </nav>
    </header>

    <!-- Modals nécessaires pour que les boutons du header fonctionnent -->
    <div id="cartModal" class="cart-modal">
        <div class="cart-content">
            <span class="close" onclick="toggleCart()">&times;</span>
            <h2>Votre Panier</h2>
            <div id="cartItems"></div>
            <div id="emptyCartMsg" style="display:none;text-align:center;color:#ca2020;margin:1rem 0;">Votre panier est vide.</div>
            <div class="cart-total" id="cartTotal">Total: 0DH</div>
            <button class="btn" style="width: 100%; margin-top: 1rem;" onclick="openPaymentModal()">
                Finaliser la commande
            </button>
        </div>
    </div>

    <div id="paymentModal" class="cart-modal" style="display:none;">
        <div class="cart-content">
            <span class="close" onclick="closePaymentModal()">&times;</span>
            <h2>🔒 Paiement sécurisé</h2>
            <form id="paymentForm" action="register.php" method="POST">
                <div class="form-row">
                    <div class="form-group"><input type="text" name="prenom" placeholder="Prénom" required><span class="input-icon">👤</span></div>
                    <div class="form-group"><input type="text" name="nom" placeholder="Nom" required><span class="input-icon">👤</span></div>
                </div>
                <div class="form-group full-width"><input type="email" name="email" placeholder="Adresse email" required><span class="input-icon">📧</span></div>
                <div class="form-group full-width card-input"><input type="text" name="carte" placeholder="Numéro de carte bancaire" required maxlength="19" oninput="formatCardNumber(this)"></div>
                <div class="form-row">
                    <div class="form-group"><input type="text" name="expiration" placeholder="MM/AA" required maxlength="5" oninput="formatExpiration(this)"><span class="input-icon">📅</span></div>
                    <div class="form-group"><input type="text" name="cvc" placeholder="CVC" required maxlength="4" oninput="this.value = this.value.replace(/[^0-9]/g, '')"><span class="input-icon">🔐</span></div>
                </div>
                <input type="hidden" name="panier" id="panierInput" value=""><input type="hidden" name="total" id="totalInput" value="">
                <button type="submit" name="payer"><span>💳 Finaliser le paiement</span></button>
            </form>
        </div>
    </div>

    <?php if ($product): ?>
    <!-- Fil d'Ariane déplacé juste après le header -->
    <div class="breadcrumb-container">
        <div class="breadcrumbs">
            <a href="index.html">Accueil</a> <i class="fas fa-chevron-right"></i>
            <a href="index.html#products-section">Produits</a> <i class="fas fa-chevron-right"></i>
            <span><?php echo htmlspecialchars($product['name']); ?></span>
        </div>
    </div>
    <?php endif; ?>

    <main class="product-page-container">
        <?php if ($product) { ?>
        <div class="product-details">
            <!-- Nouvelle galerie d'images avec visionneuse -->
            <div class="product-gallery">
                <div class="main-image-container" onclick="openImageLightbox()">
                    <img id="mainProductImage" src="image/<?php echo htmlspecialchars($product['image']); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>">
                    <div class="zoom-icon"><i class="fas fa-search-plus"></i></div>
                </div>
            </div>

            <div class="product-details-content">
                <h1 class="product-details-name"><?php echo htmlspecialchars($product['name']); ?></h1>
                
                <div class="product-meta">
                    <div class="product-availability in-stock">
                        <i class="fas fa-check-circle"></i> En stock
                    </div>
                    <!-- NOUVEAU : Affichage dynamique des étoiles -->
                    <?php echo generate_star_rating_php($product['rating'] ?? 0, $product['rating_count'] ?? 0); ?>
                </div>

                <p class="product-details-price"><?php echo htmlspecialchars($product['price']); ?>DH</p>
                <p class="product-details-description"><?php echo htmlspecialchars($product['description']); ?></p>

                <div class="product-actions">
                    <div class="quantity-selector">
                        <button class="qty-btn" onclick="changeDetailQuantity(-1)">-</button>
                        <input type="number" id="detailQuantity" value="1" min="1" readonly>
                        <button class="qty-btn" onclick="changeDetailQuantity(1)">+</button>
                    </div>
                    <button class="add-to-cart-large"
                            onclick="addDetailToCart(event, <?php echo htmlspecialchars($product['id']); ?>)"
                            data-id="<?php echo htmlspecialchars($product['id']); ?>"
                            data-name="<?php echo htmlspecialchars($product['name']); ?>"
                            data-price="<?php echo htmlspecialchars($product['price']); ?>">
                        <i class="fas fa-shopping-cart"></i> Ajouter au panier
                    </button>
                </div>

                <div class="trust-badges">
                    <div class="badge"><i class="fas fa-shield-alt"></i> Paiement Sécurisé</div>
                    <div class="badge"><i class="fas fa-shipping-fast"></i> Livraison Rapide</div>
                    <div class="badge"><i class="fas fa-undo"></i> Retours Faciles</div>
                </div>
            </div>
        </div>

        <!-- Visionneuse d'image (Lightbox) -->
        <div id="imageLightbox" class="lightbox-modal">
            <span class="lightbox-close" onclick="closeImageLightbox()">&times;</span>
            <img class="lightbox-content" id="lightboxImage">
            <div class="lightbox-caption" id="lightboxCaption"></div>
        </div>

        <?php } else { ?>
        <div class="not-found">
            <h2>Produit non trouvé</h2>
            <p>Le produit que vous recherchez n'existe pas ou a été supprimé.</p>
            <a href="index.html" class="btn">Retour à l'accueil</a>
        </div>
        <?php } ?>

        <?php
        // --- SECTION PRODUITS SIMILAIRES ---
        // On affiche cette section uniquement si le produit principal a été trouvé.
        if ($product) {
            // On récupère aussi les notes pour les produits similaires
            $similar_products_query = "SELECT id, name, price, description, image, rating, rating_count FROM produits WHERE id != ? ORDER BY RAND() LIMIT 4";
            $stmt_similar = $conn->prepare($similar_products_query);
            if ($stmt_similar) {
                $stmt_similar->bind_param("i", $product_id);
                $stmt_similar->execute();
                $similar_products_result = $stmt_similar->get_result();

                if ($similar_products_result && $similar_products_result->num_rows > 0):
        ?>
            <section class="similar-products-section">
                <h2 class="section-title">Vous aimerez aussi</h2>
                <div class="products-grid">
                    <?php while($similar_product = $similar_products_result->fetch_assoc()): ?>
                    <div class="product-card">
                        <a href="product.php?id=<?= $similar_product['id'] ?>" class="product-link">
                            <img src="image/<?= htmlspecialchars($similar_product['image']) ?>" alt="<?= htmlspecialchars($similar_product['name']) ?>" class="product-image">
                        </a>
                        <div class="product-card-content">
                            <h3 class="product-name"><a href="product.php?id=<?= $similar_product['id'] ?>"><?= htmlspecialchars($similar_product['name']) ?></a></h3>
                            <?= generate_star_rating_php($similar_product['rating'] ?? 0, $similar_product['rating_count'] ?? 0) ?>
                            <p class="product-description"><?= htmlspecialchars(substr($similar_product['description'], 0, 70)) ?>...</p>
                            <div class="product-price"><?= htmlspecialchars($similar_product['price']) ?>DH</div>
                            <a href="product.php?id=<?= $similar_product['id'] ?>" class="btn-view-product">Voir le produit</a>
                        </div>
                    </div>
                    <?php endwhile; ?>
                </div>
            </section>
        <?php
                endif;
                $stmt_similar->close();
            }
        }
        ?>
    </main>

    <footer id="footer">
      <div class="footer-container">
        <div class="footer-col footer-logo-col">
          <img src="image/remove.png" alt="ModaÉlégance Logo" class="footer-logo">
          <p class="footer-baseline">L'élégance à votre portée.<br>Collections exclusives et service client dévoué.</p>
        </div>
        <div class="footer-col footer-links">
          <h4>Liens utiles</h4>
          <ul>
            <li><a href="index.html">Accueil</a></li>
            <li><a href="lookbook.html">Lookbook</a></li>
            <li><a href="index.html#products-section">Produits</a></li>
            <li><a href="index.html#about">À propos</a></li>
            <li><a href="index.html#footer">Contact</a></li>
          </ul>
        </div>
        <div class="footer-col footer-contact">
          <h4>Nous Contacter</h4>
          <p><i class="fas fa-map-marker-alt"></i> Votre Adresse, Ville</p>
          <p><i class="fas fa-phone"></i> +XX XXX XXX XX</p>
          <p><i class="fas fa-envelope"></i> contact@modaelegance.com</p>
          <a href="https://share.google/7eFAbx4rGvofuRab7" target="_blank" class="footer-map-link">
            <i class="fas fa-map-marked-alt"></i> Voir sur la carte
          </a>
        </div>
        <div class="footer-col footer-socials">
          <h4>Suivez-nous</h4>
          <div>
            <a href="#"><i class="fab fa-facebook-f"></i></a>
            <a href="#"><i class="fab fa-instagram"></i></a>
            <a href="#"><i class="fab fa-twitter"></i></a>
          </div>
        </div>
      </div>
      <div class="footer-bottom">
        &copy; 2025 ModaÉlégance. Tous droits réservés.
      </div>
    </footer>
    <script src="java.js"></script>
    <?php $conn->close(); ?>
</body>
</html>