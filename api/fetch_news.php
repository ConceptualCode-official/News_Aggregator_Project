<?php
// api/fetch_news.php - Fetch news from News API and save to database

header('Content-Type: application/json');
require_once '../config/db.php';

$response = ['success' => false, 'message' => '', 'count' => 0];

try {
    $db = getDB();
    
    // Get parameters
    $category = isset($_GET['category']) ? $_GET['category'] : 'general';
    $country = isset($_GET['country']) ? $_GET['country'] : 'us';
    $pageSize = isset($_GET['pageSize']) ? intval($_GET['pageSize']) : 100;
    
    // Validate category
    if (!array_key_exists($category, CATEGORIES)) {
        $category = 'general';
    }
    
    // Build API URL
    $apiUrl = NEWS_API_URL . "top-headlines?country={$country}&category={$category}&pageSize={$pageSize}&apiKey=" . NEWS_API_KEY;
    
    // Fetch from News API
    $curl = curl_init();
    curl_setopt_array($curl, [
        CURLOPT_URL => $apiUrl,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
        CURLOPT_HTTPHEADER => ['User-Agent: NewsStreamPro/1.0']
    ]);
    
    $apiResponse = curl_exec($curl);
    $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    curl_close($curl);
    
    if ($httpCode !== 200) {
        throw new Exception("API returned status code: {$httpCode}");
    }
    
    $data = json_decode($apiResponse, true);
    
    if (!isset($data['status']) || $data['status'] !== 'ok') {
        throw new Exception($data['message'] ?? 'API request failed');
    }
    
    $articles = $data['articles'] ?? [];
    $savedCount = 0;
    
    // Prepare insert statement
    $stmt = $db->prepare("
        INSERT INTO news_articles 
        (article_id, title, author, description, content, url, image_url, source, category, published_at) 
        VALUES 
        (:article_id, :title, :author, :description, :content, :url, :image_url, :source, :category, :published_at)
        ON DUPLICATE KEY UPDATE
        title = VALUES(title),
        description = VALUES(description),
        content = VALUES(content),
        image_url = VALUES(image_url)
    ");
    
    foreach ($articles as $article) {
        // Skip articles without title or URL
        if (empty($article['title']) || empty($article['url'])) {
            continue;
        }
        
        // Generate unique article_id from URL
        $articleId = md5($article['url']);
        
        // Parse published date
        $publishedAt = isset($article['publishedAt']) ? 
            date('Y-m-d H:i:s', strtotime($article['publishedAt'])) : 
            date('Y-m-d H:i:s');
        
        try {
            $stmt->execute([
                ':article_id' => $articleId,
                ':title' => $article['title'] ?? '',
                ':author' => $article['author'] ?? 'Unknown',
                ':description' => $article['description'] ?? '',
                ':content' => $article['content'] ?? '',
                ':url' => $article['url'] ?? '',
                ':image_url' => $article['urlToImage'] ?? '',
                ':source' => $article['source']['name'] ?? 'Unknown',
                ':category' => $category,
                ':published_at' => $publishedAt
            ]);
            $savedCount++;
        } catch (PDOException $e) {
            // Duplicate entry - skip
            continue;
        }
    }
    
    // Log the fetch operation
    $logStmt = $db->prepare("
        INSERT INTO fetch_logs (endpoint, status, message, articles_count) 
        VALUES (:endpoint, :status, :message, :count)
    ");
    $logStmt->execute([
        ':endpoint' => "top-headlines/{$category}",
        ':status' => 'success',
        ':message' => "Fetched {$savedCount} articles",
        ':count' => $savedCount
    ]);
    
    $response['success'] = true;
    $response['message'] = "Successfully fetched and saved {$savedCount} articles";
    $response['count'] = $savedCount;
    
} catch (Exception $e) {
    $response['message'] = $e->getMessage();
    
    // Log error
    if (isset($db)) {
        try {
            $logStmt = $db->prepare("
                INSERT INTO fetch_logs (endpoint, status, message) 
                VALUES (:endpoint, :status, :message)
            ");
            $logStmt->execute([
                ':endpoint' => "top-headlines/" . ($category ?? 'unknown'),
                ':status' => 'error',
                ':message' => $e->getMessage()
            ]);
        } catch (Exception $logError) {
            // Silent fail on log error
        }
    }
}

echo json_encode($response);
?>