// Création des particules
        function createParticles() {
            const particlesContainer = document.getElementById('particles');
            const particleCount = 50;
            
            for (let i = 0; i < particleCount; i++) {
                const particle = document.createElement('div');
                particle.className = 'particle';
                particle.style.left = Math.random() * 100 + '%';
                particle.style.animationDelay = Math.random() * 6 + 's';
                particle.style.animationDuration = (Math.random() * 3 + 3) + 's';
                particlesContainer.appendChild(particle);
            }
        }

        // Gestion des onglets
        const toggleBtns = document.querySelectorAll('.toggle-btn');
        const authForms = document.querySelectorAll('.auth-form');
        
        toggleBtns.forEach(btn => {
            btn.addEventListener('click', () => {
                const targetForm = btn.dataset.form;
                
                toggleBtns.forEach(b => b.classList.remove('active'));
                btn.classList.add('active');
                
                authForms.forEach(form => {
                    form.classList.remove('active');
                    if (form.id === targetForm + 'Form') {
                        form.classList.add('active');
                    }
                });
            });
        });

        // Gestion de l'upload de photo
        const profilePreview = document.getElementById('profilePreview');
        const profilePhoto = document.getElementById('profilePhoto');
        
        profilePreview.addEventListener('click', () => {
            profilePhoto.click();
        });
        
        profilePhoto.addEventListener('change', (e) => {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = (e) => {
                    profilePreview.style.backgroundImage = `url(${e.target.result})`;
                    profilePreview.style.backgroundSize = 'cover';
                    profilePreview.style.backgroundPosition = 'center';
                    profilePreview.textContent = '';
                };
                reader.readAsDataURL(file);
            }
        });

        // Indicateur de force du mot de passe
        const registerPassword = document.getElementById('registerPassword');
        const strengthFill = document.getElementById('strengthFill');
        
        registerPassword.addEventListener('input', (e) => {
            const password = e.target.value;
            let strength = 0;
            
            if (password.length >= 8) strength++;
            if (/[a-z]/.test(password)) strength++;
            if (/[A-Z]/.test(password)) strength++;
            if (/[0-9]/.test(password)) strength++;
            if (/[^A-Za-z0-9]/.test(password)) strength++;
            
            strengthFill.className = 'strength-fill';
            if (strength >= 1) strengthFill.classList.add('strength-weak');
            if (strength >= 2) strengthFill.classList.add('strength-fair');
            if (strength >= 3) strengthFill.classList.add('strength-good');
            if (strength >= 4) strengthFill.classList.add('strength-strong');
        });

        // Notifications
        function showNotification(message, type = 'success') {
            const notification = document.getElementById('notification');
            notification.textContent = message;
            notification.className = `notification ${type}`;
            notification.classList.add('show');
            
            setTimeout(() => {
                notification.classList.remove('show');
            }, 4000);
        }

        // Gestion du formulaire de connexion
        document.getElementById('loginForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            const btn = e.target.querySelector('.submit-btn');
            const btnText = btn.querySelector('.btn-text');
            
            btnText.innerHTML = '<div class="loading"></div>';
            btn.disabled = true;
            
            // Simulation d'authentification
            setTimeout(() => {
                showNotification('Connexion réussie ! Redirection en cours...', 'success');
                setTimeout(() => {
                    window.location.href = 'index.html';
                }, 1500);
            }, 2000);
        });

        // Gestion du formulaire d'inscription
        document.getElementById('registerForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            const btn = e.target.querySelector('.submit-btn');
            const btnText = btn.querySelector('.btn-text');
            
            const password = document.getElementById('registerPassword').value;
            const confirmPassword = document.getElementById('confirmPassword').value;
            
            if (password !== confirmPassword) {
                showNotification('Les mots de passe ne correspondent pas', 'error');
                return;
            }
            
            btnText.innerHTML = '<div class="loading"></div>';
            btn.disabled = true;
            
            // Simulation d'inscription
            setTimeout(() => {
                showNotification('Compte créé avec succès ! Vous pouvez maintenant vous connecter.', 'success');
                btnText.textContent = 'Créer mon compte';
                btn.disabled = false;
                
                // Basculer vers l'onglet connexion
                setTimeout(() => {
                    document.querySelector('[data-form="login"]').click();
                }, 1500);
            }, 2000);
        });

        // Initialisation
        createParticles();