<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($pageTitle) ? htmlspecialchars($pageTitle) : 'Nimonspedia'; ?></title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/public/css/style.css">
    <?php if (isset($pageStyles) && is_array($pageStyles)): ?>
        <?php foreach ($pageStyles as $href): ?>
            <link rel="stylesheet" href="<?php echo htmlspecialchars($href); ?>">
        <?php endforeach; ?>
    <?php endif; ?>
</head>
<body>
    <header class="main-header">
        <nav class="navbar-container container">
            <div class="logo">
                <a href="/"><i class="fas fa-store"></i> Nimonspedia</a>
            </div>
            
            <div class="search-bar" id="mainSearchBar">
                <input type="text" placeholder="Cari produk..." id="globalSearchInput">
                <button type="button" id="globalSearchBtn">
                    <i class="fas fa-search"></i>
                </button>
            </div>

            <div class="user-actions" id="authNav">
                <!-- Dynamic content loaded by utils.js -->
            </div>
        </nav>
    </header>
    <main>