<?php
// public/category.php - Category news page
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Load config first
require_once __DIR__ . '/../config/db.php';

// Get and validate category
$category = isset($_GET['cat']) ? $_GET['cat'] : 'general';

if (!array_key_exists($category, CATEGORIES)) {
    header('Location: index.php');
    exit;
}

$pageTitle = CATEGORIES[$category];
include __DIR__ . '/components/header.php';
?>

<main class="main-content">
    <section class="category-hero">
        <div class="container">
            <h1><?php echo CATEGORIES[$category]; ?> News</h1>
            <p>Latest <?php echo strtolower(CATEGORIES[$category]); ?> headlines and stories</p>
            
            <button class="btn-primary" onclick="fetchCategoryNews('<?php echo $category; ?>')">
                <i class="fas fa-sync-alt"></i> Fetch Latest <?php echo CATEGORIES[$category]; ?> News
            </button>
            <span id="refreshStatus" class="refresh-status"></span>
        </div>
    </section>
    
    <section class="news-section">
        <div class="container">
            <div id="loader" class="loader" style="display: none;">
                <div class="spinner"></div>
                <p>Loading news...</p>
            </div>
            
            <div id="newsGrid" class="news-grid">
                <!-- News cards will be loaded here -->
            </div>
            
            <div id="pagination" class="pagination">
                <!-- Pagination -->
            </div>
        </div>
    </section>
</main>

<?php include __DIR__ . '/components/footer.php'; ?>

<script>
const category = '<?php echo htmlspecialchars($category, ENT_QUOTES, 'UTF-8'); ?>';
let currentPage = 1;

document.addEventListener('DOMContentLoaded', function() {
    loadCategoryNews();
});

function loadCategoryNews() {
    const loader = document.getElementById('loader');
    const newsGrid = document.getElementById('newsGrid');
    
    loader.style.display = 'block';
    newsGrid.innerHTML = '';
    
    fetch(`../api/get_news.php?category=${encodeURIComponent(category)}&page=${currentPage}`)
        .then(response => {
            if (!response.ok) {
                throw new Error('Network response was not ok');
            }
            return response.json();
        })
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
                        <h3>No ${escapeHtml(category)} news found</h3>
                        <p>Try fetching latest news or check back later</p>
                    </div>
                `;
            }
        })
        .catch(error => {
            loader.style.display = 'none';
            console.error('Error:', error);
            newsGrid.innerHTML = `
                <div class="error-message">
                    <i class="fas fa-exclamation-circle"></i>
                    <h3>Error loading news</h3>
                    <p>${escapeHtml(error.message)}</p>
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
                <img src="${escapeHtml(imageUrl)}" 
                     alt="${escapeHtml(article.title)}" 
                     onerror="this.src='assets/images/placeholder.jpg'">
                <span class="category-badge">${escapeHtml(category)}</span>
            </div>
            <div class="news-content">
                <h3><a href="article.php?id=${article.id}">${escapeHtml(article.title)}</a></h3>
                <p class="news-meta">
                    <span><i class="fas fa-user"></i> ${escapeHtml(article.author || 'Unknown')}</span>
                    <span><i class="fas fa-clock"></i> ${escapeHtml(article.time_ago || 'Recently')}</span>
                </p>
                <p class="news-description">${escapeHtml((article.description || '').substring(0, 150))}${article.description && article.description.length > 150 ? '...' : ''}</p>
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
    loadCategoryNews();
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

function fetchCategoryNews(cat) {
    const btn = event.target.closest('button');
    const status = document.getElementById('refreshStatus');
    const originalText = btn.innerHTML;
    
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Fetching...';
    status.textContent = '';
    
    fetch(`../api/fetch_news.php?category=${encodeURIComponent(cat)}&pageSize=50`)
        .then(response => {
            if (!response.ok) {
                throw new Error('Network response was not ok');
            }
            return response.json();
        })
        .then(data => {
            btn.disabled = false;
            btn.innerHTML = originalText;
            
            if (data.success) {
                status.textContent = `✓ ${data.message}`;
                status.className = 'refresh-status success';
                setTimeout(() => {
                    loadCategoryNews();
                }, 1000);
            } else {
                status.textContent = `✗ ${data.message || 'Failed to fetch news'}`;
                status.className = 'refresh-status error';
            }
        })
        .catch(error => {
            btn.disabled = false;
            btn.innerHTML = originalText;
            console.error('Error:', error);
            status.textContent = `✗ Error: ${error.message}`;
            status.className = 'refresh-status error';
        });
}

function escapeHtml(text) {
    if (!text) return '';
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}
</script>