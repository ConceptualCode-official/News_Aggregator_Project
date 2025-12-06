<?php
// public/search.php - Search news page
$searchQuery = isset($_GET['q']) ? trim($_GET['q']) : '';
$pageTitle = $searchQuery ? "Search: {$searchQuery}" : 'Search News';
include 'components/header.php';
?>

<main class="main-content">
    <section class="search-hero">
        <div class="container">
            <h1><i class="fas fa-search"></i> Search News</h1>
            
            <form action="search.php" method="GET" class="search-form-large">
                <input type="text" 
                       name="q" 
                       placeholder="Enter keywords to search..." 
                       value="<?php echo htmlspecialchars($searchQuery); ?>"
                       required
                       autofocus>
                <button type="submit">
                    <i class="fas fa-search"></i> Search
                </button>
            </form>
            
            <?php if ($searchQuery): ?>
                <p class="search-info">Showing results for: <strong>"<?php echo htmlspecialchars($searchQuery); ?>"</strong></p>
            <?php endif; ?>
        </div>
    </section>
    
    <?php if ($searchQuery): ?>
    <section class="news-section">
        <div class="container">
            <div id="loader" class="loader" style="display: none;">
                <div class="spinner"></div>
                <p>Searching...</p>
            </div>
            
            <div id="searchResults" class="news-grid">
                <!-- Search results will be loaded here -->
            </div>
            
            <div id="pagination" class="pagination">
                <!-- Pagination -->
            </div>
        </div>
    </section>
    <?php else: ?>
    <section class="search-suggestions">
        <div class="container">
            <h2>Popular Topics</h2>
            <div class="topic-tags">
                <a href="?q=technology" class="topic-tag">Technology</a>
                <a href="?q=climate" class="topic-tag">Climate</a>
                <a href="?q=politics" class="topic-tag">Politics</a>
                <a href="?q=economy" class="topic-tag">Economy</a>
                <a href="?q=sports" class="topic-tag">Sports</a>
                <a href="?q=health" class="topic-tag">Health</a>
                <a href="?q=science" class="topic-tag">Science</a>
                <a href="?q=entertainment" class="topic-tag">Entertainment</a>
            </div>
        </div>
    </section>
    <?php endif; ?>
</main>

<?php include 'components/footer.php'; ?>

<?php if ($searchQuery): ?>
<script>
const searchQuery = '<?php echo addslashes($searchQuery); ?>';
let currentPage = 1;

document.addEventListener('DOMContentLoaded', function() {
    if (searchQuery) {
        performSearch();
    }
});

function performSearch() {
    const loader = document.getElementById('loader');
    const results = document.getElementById('searchResults');
    
    loader.style.display = 'block';
    results.innerHTML = '';
    
    fetch(`../api/search.php?query=${encodeURIComponent(searchQuery)}&page=${currentPage}`)
        .then(response => response.json())
        .then(data => {
            loader.style.display = 'none';
            
            if (data.success && data.data.length > 0) {
                results.innerHTML = `<div class="search-count"><i class="fas fa-check-circle"></i> Found ${data.total} results</div>`;
                
                data.data.forEach(article => {
                    results.innerHTML += createSearchResultCard(article);
                });
                
                renderPagination(data.page, data.pages);
            } else {
                results.innerHTML = `
                    <div class="no-results">
                        <i class="fas fa-search"></i>
                        <h3>No results found</h3>
                        <p>Try different keywords or browse by category</p>
                        <a href="index.php" class="btn-primary">Browse All News</a>
                    </div>
                `;
            }
        })
        .catch(error => {
            loader.style.display = 'none';
            results.innerHTML = `
                <div class="error-message">
                    <i class="fas fa-exclamation-circle"></i>
                    <p>${error.message}</p>
                </div>
            `;
        });
}

function createSearchResultCard(article) {
    const imageUrl = article.image_url || 'assets/images/placeholder.jpg';
    
    return `
        <article class="news-card">
            <div class="news-image">
                <img src="${imageUrl}" alt="${escapeHtml(article.title)}" onerror="this.src='assets/images/placeholder.jpg'">
                <span class="category-badge">${article.category}</span>
            </div>
            <div class="news-content">
                <h3><a href="article.php?id=${article.id}">${escapeHtml(article.title)}</a></h3>
                <p class="news-meta">
                    <span><i class="fas fa-user"></i> ${escapeHtml(article.author)}</span>
                    <span><i class="fas fa-clock"></i> ${article.time_ago}</span>
                    <span><i class="fas fa-tag"></i> ${article.category}</span>
                </p>
                <p class="news-description">${escapeHtml(article.description || '').substring(0, 200)}...</p>
                <a href="article.php?id=${article.id}" class="read-more">
                    Read Full Article <i class="fas fa-arrow-right"></i>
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
    performSearch();
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}
</script>
<?php endif; ?>