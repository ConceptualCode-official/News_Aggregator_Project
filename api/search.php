<?php
// api/search.php - Search news in database

header('Content-Type: application/json');
require_once '../config/db.php';

$response = ['success' => false, 'data' => [], 'total' => 0, 'query' => ''];

try {
    $db = getDB();
    
    // Get parameters
    $query = isset($_GET['query']) ? trim($_GET['query']) : '';
    $page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
    $limit = isset($_GET['limit']) ? min(100, max(1, intval($_GET['limit']))) : ITEMS_PER_PAGE;
    $offset = ($page - 1) * $limit;
    
    if (empty($query)) {
        throw new Exception('Search query is required');
    }
    
    if (strlen($query) < 2) {
        throw new Exception('Search query must be at least 2 characters');
    }
    
    // Prepare search query
    $searchTerm = "%{$query}%";
    
    // Get total count
    $countStmt = $db->prepare("
        SELECT COUNT(*) as total 
        FROM news_articles 
        WHERE title LIKE :query 
           OR description LIKE :query 
           OR content LIKE :query
           OR author LIKE :query
    ");
    $countStmt->execute([':query' => $searchTerm]);
    $total = $countStmt->fetch()['total'];
    
    // Get articles
    $stmt = $db->prepare("
        SELECT 
            id, article_id, title, author, description, url, image_url, 
            source, category, published_at, saved_at
        FROM news_articles 
        WHERE title LIKE :query 
           OR description LIKE :query 
           OR content LIKE :query
           OR author LIKE :query
        ORDER BY published_at DESC
        LIMIT :limit OFFSET :offset
    ");
    
    $stmt->bindValue(':query', $searchTerm);
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    
    $articles = $stmt->fetchAll();
    
    // Format dates and highlight search term
    foreach ($articles as &$article) {
        $article['published_at_formatted'] = date('M d, Y • h:i A', strtotime($article['published_at']));
        $article['time_ago'] = timeAgo($article['published_at']);
    }
    
    $response['success'] = true;
    $response['data'] = $articles;
    $response['total'] = $total;
    $response['query'] = $query;
    $response['page'] = $page;
    $response['pages'] = ceil($total / $limit);
    $response['limit'] = $limit;
    
} catch (Exception $e) {
    $response['message'] = $e->getMessage();
}

echo json_encode($response);

function timeAgo($datetime) {
    $timestamp = strtotime($datetime);
    $diff = time() - $timestamp;
    
    if ($diff < 60) return 'Just now';
    if ($diff < 3600) return floor($diff / 60) . ' minutes ago';
    if ($diff < 86400) return floor($diff / 3600) . ' hours ago';
    if ($diff < 604800) return floor($diff / 86400) . ' days ago';
    
    return date('M d, Y', $timestamp);
}
?>