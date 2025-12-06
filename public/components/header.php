<?php
// public/components/header.php
require_once __DIR__ . '/../../config/db.php';
$currentPage = basename($_SERVER['PHP_SELF'], '.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle ?? 'NewsStream Pro'; ?> - Latest News</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <header class="header">
        <div class="container">
            <div class="header-content">
                <div class="logo">
                    <a href="index.php">
                        <i class="fas fa-newspaper"></i>
                        <span>NewsStream <strong>Pro</strong></span>
                    </a>
                </div>
                
                <nav class="nav-menu">
                    <a href="index.php" class="<?php echo $currentPage === 'index' ? 'active' : ''; ?>">
                        <i class="fas fa-home"></i> Home
                    </a>
                    <?php foreach (CATEGORIES as $key => $label): ?>
                        <a href="category.php?cat=<?php echo $key; ?>" 
                           class="<?php echo (isset($_GET['cat']) && $_GET['cat'] === $key) ? 'active' : ''; ?>">
                            <?php echo $label; ?>
                        </a>
                    <?php endforeach; ?>
                </nav>
                
                <div class="header-actions">
                    <form action="search.php" method="GET" class="search-form">
                        <input type="text" 
                               name="q" 
                               placeholder="Search news..." 
                               value="<?php echo htmlspecialchars($_GET['q'] ?? ''); ?>"
                               required>
                        <button type="submit"><i class="fas fa-search"></i></button>
                    </form>
                </div>
                
                <button class="mobile-menu-toggle" onclick="toggleMobileMenu()">
                    <i class="fas fa-bars"></i>
                </button>
            </div>
        </div>
    </header>
    
    <div class="mobile-nav" id="mobileNav">
        <div class="mobile-nav-header">
            <span>Menu</span>
            <button onclick="toggleMobileMenu()">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <a href="index.php"><i class="fas fa-home"></i> Home</a>
        <?php foreach (CATEGORIES as $key => $label): ?>
            <a href="category.php?cat=<?php echo $key; ?>"><?php echo $label; ?></a>
        <?php endforeach; ?>
    </div>
    
    <div class="mobile-overlay" id="mobileOverlay" onclick="toggleMobileMenu()"></div>