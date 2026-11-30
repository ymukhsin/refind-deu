<?php

require_once __DIR__ . '/auth.php';

$page_title = $page_title ?? 'ReFind — Dong-Eui University';

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= sanitize($page_title) ?></title>

    <link rel="stylesheet" href="assets/css/style.css?v=3">
</head>

<body>

    <header class="site-header">

        <nav class="navbar">

            <a class="brand" href="index.php">ReFind</a>

            <div class="nav-links">

                <a href="listings.php">Browse Listings</a>

                <?php if (is_logged_in()): ?>

                    <?php $user = current_user(); ?>

                    <?php if (($user['role'] ?? '') === 'user'): ?>

                        <a href="my-listings.php">My Listings</a>

                        <a href="my-claims.php">My Claims</a>

                        <a href="received-claims.php">Received Claims</a>

                        <a href="my-returns.php">My Returns</a>

                    <?php endif; ?>

                    <?php if (($user['role'] ?? '') === 'admin'): ?>
                        <a href="admin.php">Admin Panel</a>
                    <?php endif; ?>

                    <a href="logout.php">Logout</a>

                    <span class="user-name">
                        <?= sanitize($user['full_name'] ?? 'User') ?>
                    </span>

                <?php else: ?>

                    <a href="login.php">Login</a>

                    <a href="register.php">Register</a>

                <?php endif; ?>

            </div>

        </nav>

    </header>