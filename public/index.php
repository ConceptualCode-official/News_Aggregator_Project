<?php
// public/index.php - Homepage
error_reporting(E_ALL);
ini_set('display_errors', 1);

$pageTitle = 'Home';

// Check if header file exists
if (!file_exists(__DIR__ . '/components/header.php')) {
    die('Error: header.php not found at: ' . __DIR__ . '/components/header.php');
}

include __DIR__ . '/components/header.php';
?>

<main class="main-content">
    <!-- Hero Section -->
    <section class="hero">
        <div class="container">
            <h1>Stay Informed with <span class="highlight">Real-Time News</span></h1>
            <p>Get the latest headlines from trusted sources around the world</p>
            
            <div class="refresh-button-container">
                <button class="btn-primary" onclick="fetchLatestNews()">
                    <i class="fas fa-sync-alt"></i> Fetch Latest News
                </button>
                <span id="refreshStatus" class="refresh-status"></span>
            </div>
        </div>
    </section>
    
    <!-- Trending Categories -->
    <section class="trending-categories">
        <div class="container">
            <h2><i class="fas fa-fire"></i> Trending Categories</h2>
            <div class="category-grid">
                <?php 
                $categoryIcons = [
                    'business' => 'briefcase',
                    'technology' => 'microchip',
                    'sports' => 'football-ball',
                    'health' => 'heartbeat',
                    'entertainment' => 'film',
                    'science' => 'flask',
                    'general' => 'globe'
                ];
                foreach (CATEGORIES as $key => $label): 
                    $icon = $categoryIcons[$key] ?? 'newspaper';
                ?>
                    <a href="category.php?cat=<?php echo $key; ?>" class="category-card">
                        <i class="fas fa-<?php echo $icon; ?>"></i>
                        <h3><?php echo $label; ?></h3>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    
    <!-- Latest News -->
    <section class="news-section">
        <div class="container">
            <div class="section-header">
                <h2><i class="fas fa-newspaper"></i> Latest Headlines</h2>
                <div class="filter-buttons">
                    <button class="filter-btn active" data-category="all">All</button>
                    <?php foreach (CATEGORIES as $key => $label): ?>
                        <button class="filter-btn" data-category="<?php echo $key; ?>"><?php echo $label; ?></button>
                    <?php endforeach; ?>
                </div>
            </div>
            
            <div id="loader" class="loader" style="display: none;">
                <div class="spinner"></div>
                <p>Loading news...</p>
            </div>
            
            <div id="newsGrid" class="news-grid">
                <!-- News cards will be loaded here via JavaScript -->
            </div>
            
            <div id="pagination" class="pagination">
                <!-- Pagination will be loaded here -->
            </div>
        </div>
    </section>
</main>

<?php include 'components/footer.php'; ?>

<script>
let currentPage = 1;
let currentCategory = 'all';

document.addEventListener('DOMContentLoaded', function() {
    loadNews();
    
    // Filter buttons
    document.querySelectorAll('.filter-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            document.querySelectorAll('.filter-btn').forEach(b => b.classList.remove('active'));
            this.classList.add('active');
            currentCategory = this.dataset.category;
            currentPage = 1;
            loadNews();
        });
    });
});

function loadNews() {
    const loader = document.getElementById('loader');
    const newsGrid = document.getElementById('newsGrid');
    
    loader.style.display = 'block';
    newsGrid.innerHTML = '';
    
    let url = `../api/get_news.php?page=${currentPage}`;
    if (currentCategory !== 'all') {
        url += `&category=${currentCategory}`;
    }
    
    fetch(url)
        .then(response => response.json())
        .then(data => {
            loader.style.display = 'none';
            
            if (data.success && data.data.length > 0) {
                data.data.forEach(article => {
                    newsGrid.innerHTML += createNewsCard(article);
                });
                
                renderPagination(data.page, data.pages);
            } else {
                newsGrid.innerHTML = `
                    <div class="no-results">
                        <i class="fas fa-inbox"></i>
                        <h3>No news found</h3>
                        <p>Try fetching latest news or check back later</p>
                    </div>
                `;
            }
        })
        .catch(error => {
            loader.style.display = 'none';
            newsGrid.innerHTML = `
                <div class="error-message">
                    <i class="fas fa-exclamation-circle"></i>
                    <h3>Error loading news</h3>
                    <p>${error.message}</p>
                </div>
            `;
        });
}

function createNewsCard(article) {
    const imageUrl = article.image_url || 'assets/images/placeholder.jpg';
    const category = article.category || 'general';
    
    return `
        <article class="news-card">
            <div class="news-image">
                <img src="${imageUrl}" alt="${escapeHtml(article.title)}" onerror="this.src='assets/images/placeholder.jpg'">
                <span class="category-badge">${category}</span>
            </div>
            <div class="news-content">
                <h3><a href="article.php?id=${article.id}">${escapeHtml(article.title)}</a></h3>
                <p class="news-meta">
                    <span><i class="fas fa-user"></i> ${escapeHtml(article.author)}</span>
                    <span><i class="fas fa-clock"></i> ${article.time_ago}</span>
                </p>
                <p class="news-description">${escapeHtml(article.description || '').substring(0, 150)}...</p>
                <a href="article.php?id=${article.id}" class="read-more">
                    Read More <i class="fas fa-arrow-right"></i>
                </a>
            </div>
        </article>
    `;
}

function renderPagination(page, totalPages) {
    const pagination = document.getElementById('pagination');
    if (totalPages <= 1) {
        pagination.innerHTML = '';
        return;
    }
    
    let html = '';
    
    if (page > 1) {
        html += `<button onclick="changePage(${page - 1})"><i class="fas fa-chevron-left"></i> Previous</button>`;
    }
    
    for (let i = Math.max(1, page - 2); i <= Math.min(totalPages, page + 2); i++) {
        html += `<button class="${i === page ? 'active' : ''}" onclick="changePage(${i})">${i}</button>`;
    }
    
    if (page < totalPages) {
        html += `<button onclick="changePage(${page + 1})">Next <i class="fas fa-chevron-right"></i></button>`;
    }
    
    pagination.innerHTML = html;
}

function changePage(page) {
    currentPage = page;
    loadNews();
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

function fetchLatestNews() {
    const btn = event.target.closest('button');
    const status = document.getElementById('refreshStatus');
    const originalText = btn.innerHTML;
    
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Fetching...';
    status.textContent = '';
    
    fetch('../api/fetch_news.php?category=general&pageSize=50')
        .then(response => response.json())
        .then(data => {
            btn.disabled = false;
            btn.innerHTML = originalText;
            
            if (data.success) {
                status.textContent = `✓ ${data.message}`;
                status.className = 'refresh-status success';
                setTimeout(() => loadNews(), 1000);
            } else {
                status.textContent = `✗ ${data.message}`;
                status.className = 'refresh-status error';
            }
        })
        .catch(error => {
            btn.disabled = false;
            btn.innerHTML = originalText;
            status.textContent = `✗ Error: ${error.message}`;
            status.className = 'refresh-status error';
        });
}
    
function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}
</script>