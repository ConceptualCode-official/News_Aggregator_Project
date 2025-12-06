<?php
// api/news_details.php - Get full article details

header('Content-Type: application/json');
require_once '../config/db.php';

$response = ['success' => false, 'data' => null, 'similar' => []];

try {
    $db = getDB();
    
    // Get article ID
    $id = isset($_GET['id']) ? intval($_GET['id']) : 0;
    
    if ($id <= 0) {
        throw new Exception('Invalid article ID');
    }
    
    // Get article details
    $stmt = $db->prepare("
        SELECT 
            id, article_id, title, author, description, content, url, image_url, 
            source, category, published_at, saved_at
        FROM news_articles 
        WHERE id = :id
    ");
    $stmt->execute([':id' => $id]);
    $article = $stmt->fetch();
    
    if (!$article) {
        throw new Exception('Article not found');
    }
    
    // Format dates
    $article['published_at_formatted'] = date('M d, Y • h:i A', strtotime($article['published_at']));
    $article['time_ago'] = timeAgo($article['published_at']);
    
    // Get similar articles (same category, exclude current)
    $similarStmt = $db->prepare("
        SELECT 
            id, article_id, title, author, description, url, image_url, 
            source, category, published_at
        FROM news_articles 
        WHERE category = :category 
          AND id != :id
        ORDER BY published_at DESC
        LIMIT 4
    ");
    $similarStmt->execute([
        ':category' => $article['category'],
        ':id' => $id
    ]);
    $similar = $similarStmt->fetchAll();
    
    // Format similar articles
    foreach ($similar as &$item) {
        $item['time_ago'] = timeAgo($item['published_at']);
    }
    
    $response['success'] = true;
    $response['data'] = $article;
    $response['similar'] = $similar;
    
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