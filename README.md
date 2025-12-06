# NewsStream Pro 📰

A complete news aggregator application built with PHP, MySQL, and NewsAPI.org. Features include real-time news fetching, category filtering, search functionality, and a modern responsive UI.

## 🚀 Features

### User Features
- ✨ Fetch latest news from multiple categories
- 🔍 Search news by keywords
- 📱 Fully responsive modern UI
- 📰 Category-based news filtering (Business, Tech, Sports, Health, Entertainment, Science)
- 📖 Full article preview page
- 🔄 Auto-refresh with cron jobs
- 💾 All news saved in MySQL database

### Backend Features
- 🔌 RESTful PHP API endpoints
- 🗄️ MySQL database storage
- 🚫 Duplicate prevention using article_id
- 📝 Comprehensive logging system
- ⏱️ Pagination support

## 📋 Requirements

- PHP 7.4 or higher
- MySQL 5.7 or higher
- Apache/Nginx web server
- cURL PHP extension
- PDO PHP extension
- News API key from [NewsAPI.org](https://newsapi.org)

## 🛠️ Installation

### Step 1: Clone/Download Files

Place all files in your web server directory (e.g., `/var/www/html/news_app/` or `C:\xampp\htdocs\news_app\`)

### Step 2: Create Database

```bash
# Login to MySQL
mysql -u root -p

# Run the schema file
mysql -u root -p < sql/news_schema.sql
```

Or manually create the database:
```sql
CREATE DATABASE newsstream_pro;
USE newsstream_pro;

-- Then run the SQL from sql/news_schema.sql
```

### Step 3: Configure Database Connection

Edit `config/db.php`:

```php
define('DB_HOST', 'localhost');
define('DB_USER', 'your_username');
define('DB_PASS', 'your_password');
define('DB_NAME', 'newsstream_pro');
```

### Step 4: Add News API Key

Get your free API key from [NewsAPI.org](https://newsapi.org/register)

Edit `config/db.php`:

```php
define('NEWS_API_KEY', 'YOUR_NEWS_API_KEY_HERE');
```

### Step 5: Set Permissions

```bash
# Make sure PHP can read/write
chmod -R 755 news_app/
chown -R www-data:www-data news_app/
```

### Step 6: Configure Web Server

#### Apache (.htaccess already included)

Make sure `mod_rewrite` is enabled:
```bash
sudo a2enmod rewrite
sudo systemctl restart apache2
```

#### Nginx

Add to your nginx config:
```nginx
location / {
    try_files $uri $uri/ /index.php?$query_string;
}

location ~ \.php$ {
    fastcgi_pass unix:/var/run/php/php7.4-fpm.sock;
    fastcgi_index index.php;
    include fastcgi_params;
}
```

### Step 7: Access Application

Open your browser and navigate to:
```
http://localhost/news_app/public/
```

## 📁 Directory Structure

```
news_app/
│
├── api/                    # Backend API endpoints
│   ├── fetch_news.php      # Fetch news from News API
│   ├── get_news.php        # Get news from database
│   ├── search.php          # Search functionality
│   ├── categories.php      # Category filtering
│   └── news_details.php    # Article details
│
├── config/
│   └── db.php             # Database configuration
│
├── cron/
│   └── refresh_news.php   # Auto-refresh script
│
├── public/                 # Frontend files
│   ├── index.php          # Homepage
│   ├── search.php         # Search page
│   ├── category.php       # Category page
│   ├── article.php        # Article detail page
│   │
│   ├── assets/
│   │   ├── css/
│   │   │   └── style.css
│   │   ├── js/
│   │   │   └── app.js
│   │   └── images/
│   │       └── placeholder.jpg
│   │
│   └── components/
│       ├── header.php
│       └── footer.php
│
├── sql/
│   └── news_schema.sql    # Database schema
│
└── README.md
```

## 🔧 Configuration

### Setting Up Cron Job

To automatically fetch news every 2 hours:

```bash
# Open crontab editor
crontab -e

# Add this line (adjust path to your installation)
0 */2 * * * /usr/bin/php /path/to/news_app/cron/refresh_news.php >> /path/to/news_app/cron/logs.txt 2>&1
```

Or manually run:
```bash
php cron/refresh_news.php
```

## 🎯 Usage

### Fetch Latest News

1. Go to homepage
2. Click "Fetch Latest News" button
3. News will be fetched from News API and saved to database

### Browse by Category

1. Click on any category card on homepage
2. Or use the navigation menu
3. Click "Fetch Latest [Category] News" to get fresh articles

### Search News

1. Use the search bar in header
2. Or go to Search page
3. Enter keywords and press search
4. Results will be displayed with pagination

### Read Full Articles

1. Click "Read More" on any news card
2. View full article with image, content, and metadata
3. Click "Read Full Article on [Source]" to visit original article
4. See related articles at the bottom

## 📊 API Endpoints

### GET `/api/fetch_news.php`
Fetch news from News API and save to database

**Parameters:**
- `category` (optional): business, technology, sports, health, entertainment, science, general
- `country` (optional): us, in, gb, etc. (default: us)
- `pageSize` (optional): Number of articles (default: 100)

**Response:**
```json
{
  "success": true,
  "message": "Successfully fetched and saved 50 articles",
  "count": 50
}
```

### GET `/api/get_news.php`
Get news from database

**Parameters:**
- `page` (optional): Page number (default: 1)
- `limit` (optional): Items per page (default: 12)
- `category` (optional): Filter by category

**Response:**
```json
{
  "success": true,
  "data": [...],
  "total": 150,
  "page": 1,
  "pages": 13
}
```

### GET `/api/search.php`
Search news in database

**Parameters:**
- `query` (required): Search keywords
- `page` (optional): Page number
- `limit` (optional): Items per page

### GET `/api/news_details.php`
Get full article details

**Parameters:**
- `id` (required): Article ID

## 🎨 Customization

### Change Theme Colors

Edit `public/assets/css/style.css`:

```css
:root {
    --primary-color: #2563eb;    /* Change primary color */
    --secondary-color: #1e40af;  /* Change secondary color */
    --accent-color: #f59e0b;     /* Change accent color */
}
```

### Modify Categories

Edit `config/db.php`:

```php
define('CATEGORIES', [
    'business' => 'Business',
    'your_category' => 'Your Category Name'
    // Add more categories
]);
```

### Change Items Per Page

Edit `config/db.php`:

```php
define('ITEMS_PER_PAGE', 12); // Change to your preferred number
```

## 🐛 Troubleshooting

### Database Connection Failed
- Check MySQL service is running
- Verify credentials in `config/db.php`
- Ensure database exists

### News API Errors
- Verify API key is correct
- Check API rate limits (100 requests/day on free plan)
- Ensure internet connection is active

### Images Not Loading
- Check if `assets/images/placeholder.jpg` exists
- Verify image URLs from News API

### Cron Job Not Working
- Check PHP path: `which php`
- Verify file permissions
- Check cron logs: `grep CRON /var/log/syslog`

## 📝 Database Tables

### `news_articles`
Stores all fetched news articles

| Column | Type | Description |
|--------|------|-------------|
| id | INT | Primary key |
| article_id | VARCHAR | Unique article identifier |
| title | VARCHAR | Article title |
| author | VARCHAR | Author name |
| description | TEXT | Short description |
| content | TEXT | Full content |
| url | VARCHAR | Source URL |
| image_url | VARCHAR | Article image |
| source | VARCHAR | News source |
| category | VARCHAR | Article category |
| published_at | DATETIME | Publication date |
| saved_at | DATETIME | Database save time |

### `fetch_logs`
Logs all API fetch operations

| Column | Type | Description |
|--------|------|-------------|
| id | INT | Primary key |
| endpoint | VARCHAR | API endpoint called |
| status | VARCHAR | success/error |
| message | TEXT | Status message |
| articles_count | INT | Articles fetched |
| fetched_at | DATETIME | Fetch timestamp |

## 🔒 Security Notes

- **API Key**: Never commit your API key to version control
- **SQL Injection**: All queries use prepared statements
- **XSS Prevention**: All user inputs are escaped
- **HTTPS**: Use HTTPS in production
- **Database User**: Create a limited MySQL user for the app

## 📄 License

This project is open source and available for educational purposes.

## 🤝 Support

For issues and questions:
- Check the troubleshooting section
- Review API documentation at [NewsAPI.org](https://newsapi.org/docs)
- Check PHP error logs

## 🎉 Credits

- News data provided by [NewsAPI.org](https://newsapi.org)
- Icons from [Font Awesome](https://fontawesome.com)

---

**Happy News Streaming! 📰✨**