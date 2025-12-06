<?php
// cron/refresh_news.php - Auto refresh news from all categories
// Add to crontab: 0 */2 * * * /usr/bin/php /path/to/news_app/cron/refresh_news.php

require_once dirname(__DIR__) . '/config/db.php';

echo "=== NewsStream Pro - Auto Refresh Started ===\n";
echo "Time: " . date('Y-m-d H:i:s') . "\n\n";

$categories = array_keys(CATEGORIES);
$totalFetched = 0;

foreach ($categories as $category) {
    echo "Fetching {$category}...\n";
    
    try {
        // Build API URL
        $apiUrl = NEWS_API_URL . "top-headlines?country=us&category={$category}&pageSize=50&apiKey=" . NEWS_API_KEY;
        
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
            echo "  ERROR: API returned status code: {$httpCode}\n";
            continue;
        }
        
        $data = json_decode($apiResponse, true);
        
        if (!isset($data['status']) || $data['status'] !== 'ok') {
            echo "  ERROR: " . ($data['message'] ?? 'API request failed') . "\n";
            continue;
        }
        
        $articles = $data['articles'] ?? [];
        $savedCount = 0;
        
        $db = getDB();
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
            if (empty($article['title']) || empty($article['url'])) {
                continue;
            }
            
            $articleId = md5($article['url']);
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
                continue;
            }
        }
        
        echo "  SUCCESS: Saved {$savedCount} articles\n";
        $totalFetched += $savedCount;
        
        // Log success
        $logStmt = $db->prepare("
            INSERT INTO fetch_logs (endpoint, status, message, articles_count) 
            VALUES (:endpoint, :status, :message, :count)
        ");
        $logStmt->execute([
            ':endpoint' => "cron/{$category}",
            ':status' => 'success',
            ':message' => "Auto-refresh saved {$savedCount} articles",
            ':count' => $savedCount
        ]);
        
        // Rate limiting - wait 1 second between requests
        sleep(1);
        
    } catch (Exception $e) {
        echo "  ERROR: " . $e->getMessage() . "\n";
        
        // Log error
        try {
            $db = getDB();
            $logStmt = $db->prepare("
                INSERT INTO fetch_logs (endpoint, status, message) 
                VALUES (:endpoint, :status, :message)
            ");
            $logStmt->execute([
                ':endpoint' => "cron/{$category}",
                ':status' => 'error',
                ':message' => $e->getMessage()
            ]);
        } catch (Exception $logError) {
            // Silent fail
        }
    }
}

echo "\n=== Auto Refresh Completed ===\n";
echo "Total articles fetched: {$totalFetched}\n";
echo "Time: " . date('Y-m-d H:i:s') . "\n";
?>