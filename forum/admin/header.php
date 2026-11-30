<?php require_once __DIR__ . '/auth.php'; ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Admin - Forum</title>
    <!-- Lien CSS absolu basé sur ton chemin -->
    <link rel="stylesheet" href="/forum/public/css/bootstrap.min.css">
</head>
<body class="bg-light">
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark mb-4">
        <div class="container">
            <a class="navbar-brand" href="index.php">Admin Panel</a>
            <div class="navbar-nav">
                <a class="nav-link" href="index.php">Dashboard</a>
                <a class="nav-link" href="categories.php">Catégories</a>
                <a class="nav-link" href="sujets.php">Sujets</a>
                <a class="nav-link" href="messages.php">Messages</a>
                <a class="nav-link" href="utilisateurs.php">Utilisateurs</a>
                <a class="nav-link text-danger" href="../public/index.php">Retour au forum</a>
            </div>
        </div>
    </nav>
    <div class="container">