<?php
// public/article.php - Full article page
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Load config
require_once __DIR__ . '/../config/db.php';

$articleId = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($articleId <= 0) {
    header('Location: index.php');
    exit;
}

$pageTitle = 'Article';
include __DIR__ . '/components/header.php';
?>

<main class="main-content">
    <div id="loader" class="loader" style="display: block;">
        <div class="spinner"></div>
        <p>Loading article...</p>
    </div>
    
    <article id="articleContent" class="article-detail" style="display: none;">
        <!-- Article content will be loaded here -->
    </article>
    
    <section id="similarSection" class="similar-articles" style="display: none;">
        <div class="container">
            <h2><i class="fas fa-newspaper"></i> Related Articles</h2>
            <div id="similarArticles" class="news-grid">
                <!-- Similar articles will be loaded here -->
            </div>
        </div>
    </section>
</main>

<?php include __DIR__ . '/components/footer.php'; ?>

<script>
const articleId = <?php echo $articleId; ?>;

document.addEventListener('DOMContentLoaded', function() {
    loadArticle();
});

function loadArticle() {
    fetch(`../api/news_details.php?id=${articleId}`)
        .then(response => {
            if (!response.ok) {
                throw new Error('Network response was not ok');
            }
            return response.json();
        })
        .then(data => {
            document.getElementById('loader').style.display = 'none';
            
            if (data.success && data.data) {
                displayArticle(data.data);
                
                if (data.similar && data.similar.length > 0) {
                    displaySimilarArticles(data.similar);
                }
            } else {
                document.getElementById('articleContent').innerHTML = `
                    <div class="container">
                        <div class="error-message">
                            <i class="fas fa-exclamation-circle"></i>
                            <h2>Article Not Found</h2>
                            <p>${escapeHtml(data.message || 'The article you are looking for does not exist.')}</p>
                            <a href="index.php" class="btn-primary">Back to Home</a>
                        </div>
                    </div>
                `;
                document.getElementById('articleContent').style.display = 'block';
            }
        })
        .catch(error => {
            document.getElementById('loader').style.display = 'none';
            console.error('Error:', error);
            document.getElementById('articleContent').innerHTML = `
                <div class="container">
                    <div class="error-message">
                        <i class="fas fa-exclamation-circle"></i>
                        <h2>Error Loading Article</h2>
                        <p>${escapeHtml(error.message)}</p>
                        <a href="index.php" class="btn-primary">Back to Home</a>
                    </div>
                </div>
            `;
            document.getElementById('articleContent').style.display = 'block';
        });
}

function displayArticle(article) {
    document.title = `${article.title} - NewsStream Pro`;
    
    const imageUrl = article.image_url || 'assets/images/placeholder.jpg';
    const description = article.description || '';
    const content = article.content || '';
    
    const articleHtml = `
        <div class="container">
            <div class="article-header">
                <div class="article-meta-top">
                    <span class="category-badge">${escapeHtml(article.category || 'general')}</span>
                    <span class="article-source">
                        <i class="fas fa-newspaper"></i> ${escapeHtml(article.source || 'Unknown')}
                    </span>
                </div>
                
                <h1 class="article-title">${escapeHtml(article.title)}</h1>
                
                <div class="article-meta">
                    <span><i class="fas fa-user"></i> ${escapeHtml(article.author || 'Unknown')}</span>
                    <span><i class="fas fa-clock"></i> ${escapeHtml(article.time_ago || 'Recently')}</span>
                    <span><i class="fas fa-calendar"></i> ${escapeHtml(article.published_at_formatted || '')}</span>
                </div>
            </div>
            
            <div class="article-image">
                <img src="${escapeHtml(imageUrl)}" 
                     alt="${escapeHtml(article.title)}" 
                     onerror="this.src='assets/images/placeholder.jpg'">
            </div>
            
            <div class="article-body">
                ${description ? `<p class="article-lead">${escapeHtml(description)}</p>` : ''}
                
                ${content ? `<div class="article-text">${formatContent(content)}</div>` : ''}
                
                <div class="article-footer">
                    <a href="${escapeHtml(article.url)}" 
                       target="_blank" 
                       rel="noopener noreferrer" 
                       class="btn-primary">
                        <i class="fas fa-external-link-alt"></i> Read Full Article on ${escapeHtml(article.source || 'Source')}
                    </a>
                    
                    <div class="article-share">
                        <span>Share:</span>
                        <a href="https://twitter.com/intent/tweet?url=${encodeURIComponent(window.location.href)}&text=${encodeURIComponent(article.title)}" 
                           target="_blank" 
                           rel="noopener noreferrer"
                           class="share-btn twitter">
                            <i class="fab fa-twitter"></i>
                        </a>
                        <a href="https://www.facebook.com/sharer/sharer.php?u=${encodeURIComponent(window.location.href)}" 
                           target="_blank" 
                           rel="noopener noreferrer"
                           class="share-btn facebook">
                            <i class="fab fa-facebook"></i>
                        </a>
                        <a href="https://www.linkedin.com/sharing/share-offsite/?url=${encodeURIComponent(window.location.href)}" 
                           target="_blank" 
                           rel="noopener noreferrer"
                           class="share-btn linkedin">
                            <i class="fab fa-linkedin"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    `;
    
    document.getElementById('articleContent').innerHTML = articleHtml;
    document.getElementById('articleContent').style.display = 'block';
}

function displaySimilarArticles(articles) {
    const container = document.getElementById('similarArticles');
    container.innerHTML = '';
    
    articles.forEach(article => {
        const imageUrl = article.image_url || 'assets/images/placeholder.jpg';
        
        container.innerHTML += `
            <article class="news-card">
                <div class="news-image">
                    <img src="${escapeHtml(imageUrl)}" 
                         alt="${escapeHtml(article.title)}" 
                         onerror="this.src='assets/images/placeholder.jpg'">
                    <span class="category-badge">${escapeHtml(article.category || 'general')}</span>
                </div>
                <div class="news-content">
                    <h3><a href="article.php?id=${article.id}">${escapeHtml(article.title)}</a></h3>
                    <p class="news-meta">
                        <span><i class="fas fa-user"></i> ${escapeHtml(article.author || 'Unknown')}</span>
                        <span><i class="fas fa-clock"></i> ${escapeHtml(article.time_ago || 'Recently')}</span>
                    </p>
                    <a href="article.php?id=${article.id}" class="read-more">
                        Read More <i class="fas fa-arrow-right"></i>
                    </a>
                </div>
            </article>
        `;
    });
    
    document.getElementById('similarSection').style.display = 'block';
}

function formatContent(content) {
    if (!content) return '';
    
    // Remove [+X chars] from content
    content = content.replace(/\[\+\d+\s+chars\]/g, '');
    
    // Split into paragraphs and filter empty ones
    const paragraphs = content.split('\n').filter(p => p.trim());
    
    // Create paragraphs with escaped HTML
    return paragraphs.map(p => `<p>${escapeHtml(p)}</p>`).join('');
}

function escapeHtml(text) {
    if (!text) return '';
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}
</script>