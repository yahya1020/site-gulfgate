// Test pour vérifier que le JavaScript se charge
console.log('JavaScript chargé !');

// Variable globale pour le panier
let cart = [];
// Variable globale pour les produits, qui sera remplie depuis la base de données
let products = [];
// NOUVEAU : Observateur pour l'animation des cartes au défilement
let productObserver;
// NOUVELLES VARIABLES POUR LE CHARGEMENT PROGRESSIF
let productsDisplayed = 0;
const productsPerLoad = 4; // Charger 4 produits à la fois

// Fonction pour charger le panier depuis localStorage
function loadCart() {
    const savedCart = localStorage.getItem('cart');
    if (savedCart) {
        cart = JSON.parse(savedCart);
    }
    updateCartCount();
}

// Fonction pour sauvegarder le panier dans localStorage
function saveCart() {
    localStorage.setItem('cart', JSON.stringify(cart));
}

// Charger les produits dynamiquement depuis le serveur
async function loadProducts() {
    try {
        const response = await fetch('get_products.php');
        if (!response.ok) {
            throw new Error(`Erreur HTTP: ${response.status}`);
        }
        products = await response.json(); // Stocker les produits dans la variable globale
        
        // AFFICHER LA PREMIÈRE VAGUE DE PRODUITS
        productsDisplayed = 0;
        const productsGrid = document.getElementById('productsGrid');
        if (productsGrid) {
            productsGrid.innerHTML = ''; // Vider la grille avant le premier affichage
        }
        displayMoreProducts();

    } catch (error) {
        console.error("Impossible de charger les produits:", error);
        const productsGrid = document.getElementById('productsGrid');
        if (productsGrid) {
            productsGrid.innerHTML = '<p>Une erreur est survenue lors du chargement des produits. Veuillez réessayer plus tard.</p>';
        }
    }
}

// NOUVELLE FONCTION : Générer les étoiles d'évaluation
function generateStarRating(rating, count) {
    // Si pas de note, on retourne un placeholder pour garder la mise en page stable
    if (!rating || rating <= 0 || !count || count <= 0) {
        return `<div class="product-rating-placeholder"></div>`;
    }

    let starsHtml = '';
    const fullStars = Math.floor(rating);
    const halfStar = (rating % 1) >= 0.4 ? 1 : 0; // Seuil à 0.4 pour arrondir 4.4 à 4.5
    const emptyStars = 5 - fullStars - halfStar;

    for (let i = 0; i < fullStars; i++) {
        starsHtml += '<i class="fas fa-star"></i>';
    }
    if (halfStar) {
        starsHtml += '<i class="fas fa-star-half-alt"></i>';
    }
    for (let i = 0; i < emptyStars; i++) {
        starsHtml += '<i class="far fa-star"></i>'; // 'far' pour une étoile vide (Font Awesome Regular)
    }

    return `
        <div class="product-rating">
            ${starsHtml}
            <span class="rating-count">(${count} avis)</span>
        </div>
    `;
}

// NOUVELLE FONCTION POUR AFFICHER PLUS DE PRODUITS
function displayMoreProducts() {
    const productsGrid = document.getElementById('productsGrid');
    const loadMoreBtn = document.getElementById('loadMoreBtn');
    if (!productsGrid || !loadMoreBtn) return;

    const productsToShow = products.slice(productsDisplayed, productsDisplayed + productsPerLoad);

    if (productsToShow.length === 0 && productsDisplayed === 0) {
        // Cas où il n'y a aucun produit à afficher au début
        productsGrid.innerHTML = '<p>Aucun produit disponible pour le moment.</p>';
        loadMoreBtn.style.display = 'none';
        return;
    }

    const newProductsHtml = productsToShow.map(product => {
        const ratingHtml = generateStarRating(product.rating, product.rating_count);
        return `
            <div class="product-card">
                <a href="product.php?id=${product.id}" class="product-image-link">
                    <img src="image/${product.image}" alt="${product.name}" class="product-image">
                </a>
                <div class="product-card-content">
                    <h3 class="product-name">
                        <a href="product.php?id=${product.id}">${product.name}</a>
                    </h3>
                    ${ratingHtml}
                    <p class="product-description">${product.description}</p>
                    <div class="product-price">${product.price}DH</div>
                    <button class="add-to-cart"
                            onclick="addToCart(event, ${product.id})"
                            data-id="${product.id}"
                            data-name="${product.name}"
                            data-price="${product.price}">
                        Ajouter au panier
                    </button>
                </div>
            </div>
        `;
    }).join('');
    
    productsGrid.innerHTML += newProductsHtml; // Utiliser += pour ajouter au contenu existant
    productsDisplayed += productsToShow.length;

    // Gérer la visibilité du bouton "Voir plus"
    if (productsDisplayed >= products.length) {
        loadMoreBtn.style.display = 'none'; // Cacher le bouton si tout est chargé
    } else {
        loadMoreBtn.style.display = 'inline-block'; // Afficher le bouton s'il reste des produits
    }

    // --- NOUVEAU : Observer les nouvelles cartes ajoutées ---
    // On cible toutes les cartes qui n'ont pas encore été rendues visibles.
    const cards = productsGrid.querySelectorAll('.product-card:not(.is-visible)');
    cards.forEach(card => {
        // On s'assure que l'observateur est bien initialisé
        if (productObserver) productObserver.observe(card);
    });
}

// Ajouter au panier
function addToCart(event, productId) {
    let product = products.find(p => p.id === productId);

    // Si le produit n'est pas dans la liste globale (ex: on est sur product.php),
    // on récupère les infos depuis les attributs data-* du bouton.
    if (!product && event && event.target) {
        const button = event.target;
        const id = parseInt(button.dataset.id);
        const name = button.dataset.name;
        const price = parseFloat(button.dataset.price);

        // Vérifier si les données sont valides
        if (id === productId && name && !isNaN(price)) {
            product = { id, name, price };
        }
    }

    if (!product || !product.id) {
        console.error('Impossible d\'ajouter le produit au panier. Données manquantes pour le produit ID:', productId);
        return;
    }

    const existingItem = cart.find(item => item.id === product.id);
    
    if (existingItem) {
        existingItem.quantity += 1;
    } else {
        // On s'assure de n'ajouter que les données nécessaires au panier
        cart.push({ id: product.id, name: product.name, price: product.price, quantity: 1 });
    }
    
    saveCart();
    updateCartCount();
    updateCartDisplay();
    
    // Passer l'événement à la fonction d'animation
    showAddedToCartAnimation(event);
    
    console.log('Produit ajouté au panier:', product.name);
}

// Animation d'ajout au panier (du premier fichier)
function showAddedToCartAnimation(event) {
    if (event && event.target) {
        const button = event.target.closest('button'); // Use closest() for robustness
        if (!button) return; // Exit if no button was found
        const originalText = button.innerHTML;
        
        button.innerHTML = '✅ Ajouté!';
        button.style.background = 'linear-gradient(45deg, #27ae60, #2ecc71)';
        button.disabled = true;

        setTimeout(() => {
            button.innerHTML = originalText;
            button.style.background = '';
            button.disabled = false;
        }, 1000);
    }
}

// Mettre à jour le compteur du panier (du deuxième fichier)
function updateCartCount() {
    const cartCount = document.getElementById('cartCount');
    if (!cartCount) return;
    
    const totalItems = cart.reduce((sum, item) => sum + item.quantity, 0);
    cartCount.textContent = totalItems;
    
    if (totalItems > 0) {
        cartCount.style.display = 'flex';
    } else {
        cartCount.style.display = 'none';
    }
}

// Mettre à jour l'affichage du panier (version améliorée)
function updateCartDisplay() {
    const cartItems = document.getElementById('cartItems');
    const cartTotal = document.getElementById('cartTotal');
    const emptyMsg = document.getElementById('emptyCartMsg');

    if (!cartItems || !cartTotal) return;

    if (cart.length === 0) {
        cartItems.innerHTML = '';
        if (emptyMsg) {
            emptyMsg.style.display = 'block';
        } else {
            cartItems.innerHTML = '<p style="text-align: center; color: #666; padding: 2rem;">Votre panier est vide</p>';
        }
        cartTotal.textContent = 'Total: 0DH';
        return;
    }

    if (emptyMsg) emptyMsg.style.display = 'none';
    
    cartItems.innerHTML = cart.map(item => `
        <div class="cart-item">
            <div>
                <strong>${item.name}</strong><br>
                <small>${parseFloat(item.price).toFixed(2)}DH × ${item.quantity}</small>
            </div>
            <div>
                <button onclick="updateQuantity(${item.id}, -1)" class="qty-btn">-</button>
                <span class="qty-display">${item.quantity}</span>
                <button onclick="updateQuantity(${item.id}, 1)" class="qty-btn">+</button>
                <button onclick="removeFromCart(${item.id})" class="remove-btn">Supprimer</button>
            </div>
        </div>
    `).join('');

    const total = cart.reduce((sum, item) => sum + (item.price * item.quantity), 0);
    cartTotal.textContent = `Total: ${total.toFixed(2)}DH`;
}

// Supprimer du panier
function removeFromCart(productId) {
    cart = cart.filter(item => item.id !== productId);
    saveCart();
    updateCartCount();
    updateCartDisplay();
}

// Modifier la quantité
function updateQuantity(productId, change) {
    const item = cart.find(item => item.id === productId);
    if (item) {
        item.quantity += change;
        if (item.quantity <= 0) {
            removeFromCart(productId);
        } else {
            saveCart();
            updateCartCount();
            updateCartDisplay();
        }
    }
}

// Toggle panier
function toggleCart() {
    const cartModal = document.getElementById('cartModal');
    if (!cartModal) return;
    
    if (cartModal.style.display === 'none' || !cartModal.style.display) {
        cartModal.style.display = 'block';
        document.body.style.overflow = 'hidden';
        updateCartDisplay();
    } else {
        cartModal.style.display = 'none';
        document.body.style.overflow = 'auto';
    }
}

// Toggle menu mobile
function toggleMobileNav() {
    const mobileNav = document.getElementById('mobileNav');
    if (!mobileNav) return;
    
    if (mobileNav.style.display === 'none' || !mobileNav.style.display) {
        mobileNav.style.display = 'block';
    } else {
        mobileNav.style.display = 'none';
    }
}

// Fermer le menu mobile sur redimensionnement
function closeMobileNav() {
    const mobileNav = document.getElementById('mobileNav');
    const burgerBtn = document.getElementById('burgerBtn');
    
    if (mobileNav && burgerBtn) {
        burgerBtn.setAttribute('aria-expanded', 'false');
        mobileNav.style.display = 'none';
        mobileNav.setAttribute('aria-hidden', 'true');
    }
}

// Ouvre la modale de paiement et pré-remplit les champs du panier
function openPaymentModal() {
    if (cart.length === 0) {
        alert('Votre panier est vide!');
        return;
    }

    const cartModal = document.getElementById('cartModal');
    const paymentModal = document.getElementById('paymentModal');

    if (cartModal) cartModal.style.display = 'none';
    if (paymentModal) {
        paymentModal.style.display = 'block';
        document.body.style.overflow = 'hidden';
    }

    // Mettre à jour les champs cachés du formulaire avec les données du panier
    populateHiddenCartFields();
}

// Met à jour la valeur des champs de formulaire cachés 'panier' et 'total'
function populateHiddenCartFields() {
    const panierInput = document.getElementById('panierInput');
    const totalInput = document.getElementById('totalInput');

    if (panierInput && totalInput && cart && cart.length > 0) {
        const total = cart.reduce((sum, item) => sum + (item.price * item.quantity), 0);

        const panierData = cart.map(item => ({
            nom: item.name,
            prix: item.price,
            quantite: item.quantity
        }));

        panierInput.value = JSON.stringify(panierData);
        totalInput.value = total.toFixed(2);
    } else {
        console.error("Erreur: Impossible de trouver #panierInput/#totalInput ou le panier est vide.");
    }
}

// NEW: Function to change quantity on the product detail page
function changeDetailQuantity(change) {
    const qtyInput = document.getElementById('detailQuantity');
    if (qtyInput) {
        let currentValue = parseInt(qtyInput.value, 10);
        if (isNaN(currentValue)) currentValue = 1;
        
        currentValue += change;
        
        if (currentValue < 1) {
            currentValue = 1;
        }
        qtyInput.value = currentValue;
    }
}

// NEW: Function to add to cart from the detail page, handling quantity
function addDetailToCart(event, productId) {
    const qtyInput = document.getElementById('detailQuantity');
    const quantity = qtyInput ? parseInt(qtyInput.value, 10) : 1;

    if (isNaN(quantity) || quantity < 1) {
        alert("Veuillez entrer une quantité valide.");
        return;
    }
    
    let product = products.find(p => p.id === productId);

    // If product is not in the global list (page loaded directly)
    if (!product && event && event.target) {
        const button = event.target.closest('button');
        const id = parseInt(button.dataset.id, 10);
        const name = button.dataset.name;
        const price = parseFloat(button.dataset.price);

        if (id === productId && name && !isNaN(price)) {
            product = { id, name, price };
        }
    }

    if (!product || !product.id) {
        console.error('Impossible d\'ajouter le produit au panier. Données manquantes pour le produit ID:', productId);
        return;
    }

    const existingItem = cart.find(item => item.id === product.id);
    
    if (existingItem) {
        existingItem.quantity += quantity; // Add the selected quantity
    } else {
        cart.push({ id: product.id, name: product.name, price: product.price, quantity: quantity });
    }
    
    saveCart();
    updateCartCount();
    updateCartDisplay();
    
    showAddedToCartAnimation(event);
    
    console.log(`${quantity} x ${product.name} ajouté(s) au panier.`);
}

// NEW: Image Lightbox Functions
function openImageLightbox() {
    const lightbox = document.getElementById('imageLightbox');
    const mainImage = document.getElementById('mainProductImage');
    const lightboxImage = document.getElementById('lightboxImage');
    const lightboxCaption = document.getElementById('lightboxCaption');

    if (lightbox && mainImage && lightboxImage && lightboxCaption) {
        lightbox.style.display = 'flex';
        lightboxImage.src = mainImage.src;
        lightboxCaption.innerHTML = mainImage.alt;
        document.body.style.overflow = 'hidden';
    }
}

function closeImageLightbox() {
    const lightbox = document.getElementById('imageLightbox');
    if (lightbox) {
        lightbox.style.display = 'none';
        document.body.style.overflow = 'auto';
    }
}

// Vider le panier après une commande réussie
function clearCartAfterOrder() {
    cart = [];
    localStorage.removeItem('cart');
    updateCartCount();
    updateCartDisplay();
    console.log('Panier vidé après commande réussie');
}

function closePaymentModal() {
    const paymentModal = document.getElementById('paymentModal');
    if (paymentModal) {
        paymentModal.style.display = 'none';
        document.body.style.overflow = 'auto';
    }
}

// Formatage des champs de carte (du premier fichier)
function formatExpiration(input) {
    let value = input.value.replace(/\D/g, '');
    if (value.length > 4) {
        value = value.substring(0, 4);
    }
    if (value.length >= 2) {
        value = value.substring(0, 2) + '/' + value.substring(2);
    }
    input.value = value;
}

function formatCardNumber(input) {
    let value = input.value.replace(/\D/g, '');
    if (value.length > 16) {
        value = value.substring(0, 16);
    }
    value = value.replace(/(\d{4})(?=\d)/g, '$1 ');
    input.value = value;
}

// Initialiser la page
document.addEventListener('DOMContentLoaded', function() {
    loadCart();
    loadProducts(); // Charge les produits depuis la base de données
    updateCartCount();
    
    // NOUVEL ÉVÉNEMENT POUR LE BOUTON "VOIR PLUS"
    const loadMoreBtn = document.getElementById('loadMoreBtn');
    if (loadMoreBtn) {
        loadMoreBtn.addEventListener('click', displayMoreProducts);
    }

    // --- NOUVEAU : Intersection Observer pour l'animation des cartes ---
    const observerOptions = {
        root: null, // observation par rapport au viewport
        rootMargin: '0px 0px -50px 0px', // Déclenche l'animation un peu avant que l'élément n'atteigne le bas de l'écran
        threshold: 0.1 // Se déclenche quand 10% de l'élément est visible
    };

    productObserver = new IntersectionObserver((entries, observer) => {
        entries.forEach(entry => {
            // Si l'élément entre dans le viewport
            if (entry.isIntersecting) {
                entry.target.classList.add('is-visible'); // On ajoute la classe pour l'animer
                observer.unobserve(entry.target); // On arrête de l'observer pour la performance
            }
        });
    }, observerOptions);

    // --- NOUVEAU : Observer les cartes déjà présentes sur la page ---
    // Utile pour la section "Vous aimerez aussi" sur la page produit.
    const initialCards = document.querySelectorAll('.product-card');
    initialCards.forEach(card => {
        productObserver.observe(card);
    });
    
    // Smooth scrolling pour les liens
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function (e) {
            e.preventDefault();
            const target = document.querySelector(this.getAttribute('href'));
            if (target) {
                target.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });
            }
        });
    });
    
    // Menu burger
    const burgerBtn = document.getElementById('burgerBtn');
    const mobileNav = document.getElementById('mobileNav');

    if (burgerBtn && mobileNav) {
        burgerBtn.addEventListener('click', function() {
            const expanded = burgerBtn.getAttribute('aria-expanded') === 'true';
            burgerBtn.setAttribute('aria-expanded', !expanded);
            mobileNav.style.display = expanded ? 'none' : 'block';
            mobileNav.setAttribute('aria-hidden', expanded);
        });
    }
    
    // Bouton retour en haut
    const btn = document.getElementById('backToTop');
    if (btn) {
        if (window.scrollY > 300) {
            btn.style.display = 'flex';
        } else {
            btn.style.display = 'none';
        }
    }
});

// Fermer le menu mobile sur redimensionnement
window.addEventListener('resize', function() {
    if (window.innerWidth > 900) closeMobileNav();
});

// Fermer le panier en cliquant à l'extérieur
window.onclick = function(event) {
    const cartModal = document.getElementById('cartModal');
    if (event.target === cartModal) {
        cartModal.style.display = 'none';
        document.body.style.overflow = 'auto';
    }
    const paymentModal = document.getElementById('paymentModal');
    if (event.target === paymentModal) {
        closePaymentModal();
    }

    // Fermer la lightbox en cliquant à l'extérieur de l'image
    const lightbox = document.getElementById('imageLightbox');
    if (event.target === lightbox) {
        closeImageLightbox();
    }
}

// Effet de scroll sur le header
window.addEventListener('scroll', function() {
    const header = document.querySelector('header');
    if (header) {
        if (window.scrollY > 50) {
            header.classList.add('scrolled');
        } else {
            header.classList.remove('scrolled');
        }
    }
    
    const backToTopBtn = document.getElementById('backToTop');
    if (backToTopBtn) {
        backToTopBtn.style.display = (window.scrollY > 300) ? 'flex' : 'none';
    }
});

// Fermer la lightbox avec la touche "Echap"
document.addEventListener('keydown', function(event) {
    if (event.key === "Escape") {
        closeImageLightbox();
    }
});
