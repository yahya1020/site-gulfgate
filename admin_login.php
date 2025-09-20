<?php
session_start();

// Identifiants hardcodés pour la simplicité.
// Pour un vrai site, utilisez des mots de passe hachés stockés en base de données.
define('ADMIN_USERNAME', 'yahya');
define('ADMIN_PASSWORD', '123');

$error = '';

// Si l'admin est déjà connecté, on le redirige vers le panel
if (isset($_SESSION['is_admin_logged_in']) && $_SESSION['is_admin_logged_in'] === true) {
    header('Location: admin.php');
    exit;
}

// Traitement du formulaire de connexion
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';

    if ($username === ADMIN_USERNAME && $password === ADMIN_PASSWORD) {
        // Les identifiants sont corrects, on crée la session
        $_SESSION['is_admin_logged_in'] = true;
        header('Location: admin.php');
        exit;
    } else {
        $error = 'Nom d\'utilisateur ou mot de passe incorrect.';
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Connexion Administrateur - GulfGate</title>
    <link rel="stylesheet" href="styles.css">
    <style>
        body {
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            background-color: #f4f7f6;
            font-family: 'Montserrat', sans-serif;
        }
        .login-container {
            background: white;
            padding: 3rem;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            width: 100%;
            max-width: 400px;
            text-align: center;
        }
        h1 {
            color: var(--gg-blue-dark);
            margin-bottom: 2rem;
        }
        .form-group { margin-bottom: 1.5rem; text-align: left; }
        label { display: block; margin-bottom: 0.5rem; font-weight: 600; }
        input { width: 100%; padding: 0.8rem; border: 1px solid #ddd; border-radius: 5px; font-size: 1rem; }
        button {
            width: 100%;
            background: var(--gg-orange);
            color: white;
            padding: 0.8rem 1.5rem;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 1.1rem;
            font-weight: bold;
            transition: background 0.3s;
        }
        button:hover { background: #e55c32; }
        .error-message { color: #dc3545; background: #f8d7da; border: 1px solid #f5c6cb; padding: 1rem; border-radius: 5px; margin-bottom: 1.5rem; }
    </style>
</head>
<body>
    <div class="login-container">
        <h1>Connexion Admin</h1>
        <?php if ($error): ?>
            <div class="error-message"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <form action="admin_login.php" method="POST">
            <div class="form-group"><label for="username">Nom d'utilisateur</label><input type="text" name="username" id="username" required></div>
            <div class="form-group"><label for="password">Mot de passe</label><input type="password" name="password" id="password" required></div>
            <button type="submit">Se connecter</button>
        </form>
    </div>
</body>
</html>