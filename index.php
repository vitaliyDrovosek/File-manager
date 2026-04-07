<?php
// ==================== КОНФИГУРАЦИЯ ====================
define('UPLOAD_DIR', 'uploads/');
define('DATA_FILE', 'posts.json');
define('CATEGORIES_FILE', 'categories.json');
define('MAX_FILES', 10);
define('MAX_FILE_SIZE', 20 * 1024 * 1024 * 1024);

if (!file_exists(UPLOAD_DIR)) {
    mkdir(UPLOAD_DIR, 0777, true);
}

function getCategories() {
    if (file_exists(CATEGORIES_FILE)) {
        $data = file_get_contents(CATEGORIES_FILE);
        return json_decode($data, true) ?? [];
    }
    return [];
}

function saveCategories($categories) {
    file_put_contents(CATEGORIES_FILE, json_encode($categories, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}

function getPosts() {
    if (file_exists(DATA_FILE)) {
        $data = file_get_contents(DATA_FILE);
        return json_decode($data, true) ?? [];
    }
    return [];
}

function savePosts($posts) {
    file_put_contents(DATA_FILE, json_encode($posts, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}

function formatFileSize($bytes) {
    if ($bytes >= 1073741824) {
        return round($bytes / 1073741824, 2) . ' GB';
    } elseif ($bytes >= 1048576) {
        return round($bytes / 1048576, 2) . ' MB';
    } elseif ($bytes >= 1024) {
        return round($bytes / 1024, 2) . ' KB';
    }
    return $bytes . ' B';
}

function generateCategoryId($name) {
    $translit = [
        'а' => 'a', 'б' => 'b', 'в' => 'v', 'г' => 'g', 'д' => 'd', 'е' => 'e', 'ё' => 'e',
        'ж' => 'zh', 'з' => 'z', 'и' => 'i', 'й' => 'y', 'к' => 'k', 'л' => 'l', 'м' => 'm',
        'н' => 'n', 'о' => 'o', 'п' => 'p', 'р' => 'r', 'с' => 's', 'т' => 't', 'у' => 'u',
        'ф' => 'f', 'х' => 'h', 'ц' => 'ts', 'ч' => 'ch', 'ш' => 'sh', 'щ' => 'sch',
        'ы' => 'y', 'э' => 'e', 'ю' => 'yu', 'я' => 'ya',
        'А' => 'A', 'Б' => 'B', 'В' => 'V', 'Г' => 'G', 'Д' => 'D', 'Е' => 'E', 'Ё' => 'E',
        'Ж' => 'Zh', 'З' => 'Z', 'И' => 'I', 'Й' => 'Y', 'К' => 'K', 'Л' => 'L', 'М' => 'M',
        'Н' => 'N', 'О' => 'O', 'П' => 'P', 'Р' => 'R', 'С' => 'S', 'Т' => 'T', 'У' => 'U',
        'Ф' => 'F', 'Х' => 'H', 'Ц' => 'Ts', 'Ч' => 'Ch', 'Ш' => 'Sh', 'Щ' => 'Sch',
        'Ы' => 'Y', 'Э' => 'E', 'Ю' => 'Yu', 'Я' => 'Ya'
    ];
    $name = strtr($name, $translit);
    $name = preg_replace('/[^a-zA-Z0-9]/', '_', $name);
    $name = preg_replace('/_+/', '_', $name);
    $name = trim($name, '_');
    if (strlen($name) < 3) {
        $name = $name . '_' . substr(md5($name . time()), 0, 4);
    }
    return strtolower($name);
}

function decodeHtmlEntities($text) {
    return htmlspecialchars_decode($text, ENT_QUOTES);
}

function formatText($text) {
    $text = decodeHtmlEntities($text);
    
    if (strpos($text, 'const express') !== false || 
        strpos($text, '<?php') !== false ||
        strpos($text, 'function') !== false ||
        strpos($text, 'class ') !== false ||
        strpos($text, 'require(') !== false) {
        return '<pre>' . htmlspecialchars($text, ENT_QUOTES, 'UTF-8') . '</pre>';
    }
    
    $text = htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
    
    $text = preg_replace_callback('/(https?:\/\/[^\s<]+)|([a-zA-Z0-9][-a-zA-Z0-9]*\.[a-zA-Z]{2,}(?:\/[^\s<]*)?)/i', function($matches) {
        if ($matches[1]) {
            return '<a href="' . $matches[1] . '" target="_blank">' . $matches[1] . '</a>';
        }
        if ($matches[2]) {
            return '<a href="http://' . $matches[2] . '" target="_blank">' . $matches[2] . '</a>';
        }
        return $matches[0];
    }, $text);
    
    return nl2br($text);
}

$message = '';
$error = '';
$activeCategory = $_GET['category'] ?? 'all';
$savedAuthor = '';
$savedText = '';
$savedDescription = '';
$savedCategory = $_COOKIE['last_category'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax']) && $_POST['ajax'] === 'create_category') {
    header('Content-Type: application/json');
    $categoryName = trim($_POST['category_name'] ?? '');
    
    if (empty($categoryName)) {
        echo json_encode(['success' => false, 'error' => 'Введите название категории']);
        exit;
    }
    
    $categories = getCategories();
    $categoryId = generateCategoryId($categoryName);
    
    $exists = false;
    foreach ($categories as $cat) {
        if ($cat['id'] === $categoryId) {
            $exists = true;
            break;
        }
    }
    
    if (!$exists) {
        $categories[] = [
            'id' => $categoryId,
            'name' => $categoryName,
            'created' => date('Y-m-d H:i:s')
        ];
        saveCategories($categories);
        echo json_encode(['success' => true, 'id' => $categoryId, 'name' => $categoryName]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Такая категория уже существует']);
    }
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create_category') {
    $categoryName = trim($_POST['category_name'] ?? '');
    $savedAuthor = $_POST['author'] ?? '';
    $savedText = $_POST['text'] ?? '';
    $savedDescription = $_POST['description'] ?? '';
    $savedCategory = $_POST['category'] ?? '';
    
    if (empty($categoryName)) {
        $error = 'Введите название категории';
    } else {
        $categories = getCategories();
        $categoryId = generateCategoryId($categoryName);
        
        $exists = false;
        foreach ($categories as $cat) {
            if ($cat['id'] === $categoryId) {
                $exists = true;
                break;
            }
        }
        
        if (!$exists) {
            $categories[] = [
                'id' => $categoryId,
                'name' => $categoryName,
                'created' => date('Y-m-d H:i:s')
            ];
            saveCategories($categories);
            $message = 'Категория создана';
            $activeCategory = $categoryId;
            $savedCategory = $categoryId;
            setcookie('last_category', $categoryId, time() + 365 * 24 * 60 * 60, '/');
        } else {
            $error = 'Такая категория уже существует';
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_post') {
    $author = trim($_POST['author'] ?? 'Аноним');
    $text = trim($_POST['text'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $category = trim($_POST['category'] ?? '');
    
    if (empty($text) && (!isset($_FILES['files']) || empty($_FILES['files']['name'][0]))) {
        $error = 'Добавьте текст или файл';
    } else {
        $uploadedFiles = [];
        $uploadErrors = [];
        
        if (isset($_FILES['files']) && !empty($_FILES['files']['name'][0])) {
            $filesCount = count($_FILES['files']['name']);
            
            if ($filesCount > MAX_FILES) {
                $error = 'Можно загрузить не более ' . MAX_FILES . ' файлов';
            } else {
                for ($i = 0; $i < $filesCount; $i++) {
                    if ($_FILES['files']['error'][$i] === UPLOAD_ERR_OK) {
                        $fileTmp = $_FILES['files']['tmp_name'][$i];
                        $fileName = basename($_FILES['files']['name'][$i]);
                        $fileSize = $_FILES['files']['size'][$i];
                        $fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
                        
                        if ($fileSize > MAX_FILE_SIZE) {
                            $uploadErrors[] = "Файл \"$fileName\" слишком большой";
                            continue;
                        }
                        
                        $newFileName = uniqid() . '_' . time() . '_' . $i . '.' . $fileExt;
                        $uploadPath = UPLOAD_DIR . $newFileName;
                        
                        if (move_uploaded_file($fileTmp, $uploadPath)) {
                            $uploadedFiles[] = [
                                'path' => $uploadPath,
                                'name' => $fileName,
                                'size' => $fileSize,
                                'ext' => $fileExt,
                                'size_formatted' => formatFileSize($fileSize)
                            ];
                        } else {
                            $uploadErrors[] = "Ошибка загрузки файла \"$fileName\"";
                        }
                    }
                }
            }
        }
        
        if (empty($error) && empty($uploadErrors)) {
            $posts = getPosts();
            $categories = getCategories();
            
            $categoryName = '';
            if (!empty($category)) {
                foreach ($categories as $cat) {
                    if ($cat['id'] === $category) {
                        $categoryName = $cat['name'];
                        break;
                    }
                }
            }
            
            $newPost = [
                'id' => uniqid(),
                'author' => $author ?: 'Аноним',
                'text' => $text,
                'description' => $description,
                'category' => $category ?: '',
                'category_name' => $categoryName ?: 'без категории',
                'files' => $uploadedFiles,
                'date' => date('Y-m-d H:i:s'),
                'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown'
            ];
            
            array_unshift($posts, $newPost);
            savePosts($posts);
            
            $message = 'Запись добавлена';
            
            if (!empty($category)) {
                setcookie('last_category', $category, time() + 365 * 24 * 60 * 60, '/');
                $savedCategory = $category;
            }
            
            $savedAuthor = '';
            $savedText = '';
            $savedDescription = '';
        } elseif (!empty($uploadErrors)) {
            $error = implode(', ', $uploadErrors);
            $savedAuthor = $author;
            $savedText = $text;
            $savedDescription = $description;
            $savedCategory = $category;
        }
    }
}

$posts = getPosts();
$categories = getCategories();

if ($activeCategory !== 'all') {
    if ($activeCategory === 'without') {
        $filteredPosts = array_filter($posts, fn($p) => empty($p['category']));
    } else {
        $filteredPosts = array_filter($posts, fn($p) => $p['category'] === $activeCategory);
    }
} else {
    $filteredPosts = $posts;
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Вложения</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, monospace;
            background: #f5f5f5;
            color: #1a1a1a;
            line-height: 1.5;
        }

        .app {
            display: flex;
            min-height: 100vh;
        }

        .posts-section {
            flex: 2;
            background: #fff;
            border-right: 1px solid #e5e5e5;
            overflow-y: auto;
            height: 100vh;
            position: sticky;
            top: 0;
        }

        .posts-container {
            max-width: 800px;
            margin: 0 auto;
            padding: 30px;
        }

        .sidebar {
            flex: 1;
            background: #fafafa;
            position: sticky;
            top: 0;
            height: 100vh;
            overflow-y: auto;
            padding: 30px;
        }

        .mobile-header {
            display: none;
            position: sticky;
            top: 0;
            background: #fff;
            border-bottom: 1px solid #e5e5e5;
            padding: 12px 16px;
            z-index: 100;
            align-items: center;
            justify-content: space-between;
        }

        .burger-btn {
            background: none;
            border: none;
            width: 40px;
            height: 40px;
            cursor: pointer;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            gap: 5px;
            border-radius: 8px;
        }

        .burger-btn:hover {
            background: #f0f0f0;
        }

        .burger-line {
            width: 22px;
            height: 2px;
            background: #333;
            transition: all 0.3s;
            border-radius: 2px;
        }

        .burger-btn.active .burger-line:nth-child(1) {
            transform: translateY(7px) rotate(45deg);
        }

        .burger-btn.active .burger-line:nth-child(2) {
            opacity: 0;
        }

        .burger-btn.active .burger-line:nth-child(3) {
            transform: translateY(-7px) rotate(-45deg);
        }

        @media (max-width: 768px) {
            .app {
                display: block;
            }
            
            .posts-section {
                display: block;
                height: auto;
                position: static;
                border-right: none;
            }
            
            .sidebar {
                display: none;
                position: fixed;
                top: 0;
                left: 0;
                right: 0;
                bottom: 0;
                z-index: 200;
                height: 100%;
                padding: 60px 20px 20px;
                background: #fff;
                overflow-y: auto;
            }
            
            .sidebar.active {
                display: block;
            }
            
            .mobile-header {
                display: flex;
            }
            
            .posts-container {
                padding: 16px;
            }
            
            .overlay {
                display: none;
                position: fixed;
                top: 0;
                left: 0;
                right: 0;
                bottom: 0;
                background: rgba(0,0,0,0.5);
                z-index: 150;
            }
            
            .overlay.active {
                display: block;
            }
            
            .close-sidebar-btn {
                position: absolute;
                top: 16px;
                right: 16px;
                background: #f0f0f0;
                border: none;
                width: 40px;
                height: 40px;
                border-radius: 8px;
                font-size: 20px;
                cursor: pointer;
                display: flex;
                align-items: center;
                justify-content: center;
            }
            
            .close-sidebar-btn:hover {
                background: #e0e0e0;
            }
        }
        
        @media (min-width: 769px) {
            .close-sidebar-btn {
                display: none;
            }
        }

        .stats {
            background: #f8f8f8;
            padding: 10px 16px;
            font-size: 13px;
            color: #666;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        
        .category-bar {
            margin-bottom: 25px;
        }
        
        .category-links {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }
        
        .category-link {
            padding: 6px 14px;
            background: #f0f0f0;
            border-radius: 20px;
            text-decoration: none;
            font-size: 13px;
            color: #666;
            transition: all 0.2s;
        }
        
        .category-link:hover {
            background: #e0e0e0;
            color: #000;
        }
        
        .category-link.active {
            background: #000;
            color: #fff;
        }
        
        .post {
            background: #fff;
            border: 1px solid #e5e5e5;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 20px;
        }
        
        .post-header {
            display: flex;
            align-items: baseline;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 12px;
            font-size: 13px;
        }
        
        .post-author {
            font-weight: 600;
            color: #000;
        }
        
        .post-category {
            color: #666;
            background: #f0f0f0;
            padding: 2px 10px;
            border-radius: 12px;
        }
        
        .post-date {
            color: #999;
            margin-left: auto;
        }
        
        .post-description {
            color: #666;
            font-style: italic;
            margin: 10px 0;
            padding-left: 10px;
            border-left: 3px solid #ccc;
        }
        
        .post-text {
            color: #333;
            margin: 12px 0;
            white-space: pre-wrap;
            word-break: break-word;
        }
        
        .post-text a {
            color: #0066cc;
            text-decoration: none;
        }
        
        .post-text a:hover {
            text-decoration: underline;
        }
        
        .post-text pre {
            background: #f5f5f5;
            padding: 12px;
            overflow-x: auto;
            border-radius: 8px;
            font-size: 12px;
        }
        
        .files-section {
            margin-top: 12px;
            padding-top: 12px;
            border-top: 1px solid #f0f0f0;
        }
        
        .files-title {
            font-size: 12px;
            font-weight: 500;
            color: #666;
            margin-bottom: 8px;
        }
        
        .files-list {
            list-style: none;
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
        }
        
        .files-list li {
            background: #f8f8f8;
            border-radius: 6px;
            padding: 6px 12px;
            font-size: 12px;
        }
        
        .files-list a {
            color: #0066cc;
            text-decoration: none;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        label {
            display: block;
            font-size: 12px;
            font-weight: 600;
            color: #666;
            margin-bottom: 6px;
            text-transform: uppercase;
        }
        
        input, select, textarea {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 14px;
            font-family: monospace;
            background: #fff;
        }
        
        input:focus, select:focus, textarea:focus {
            outline: none;
            border-color: #999;
        }
        
        button {
            width: 100%;
            padding: 12px;
            background: #000;
            color: #fff;
            border: none;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
        }
        
        button:hover {
            background: #333;
        }
        
        .message {
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 13px;
        }
        
        .success {
            background: #e8f5e9;
            color: #2e7d32;
            border: 1px solid #c8e6c9;
        }
        
        .error {
            background: #ffebee;
            color: #c62828;
            border: 1px solid #ffcdd2;
        }
        
        .empty-state {
            text-align: center;
            padding: 40px;
            color: #999;
        }
        
        hr {
            margin: 20px 0;
            border: none;
            border-top: 1px solid #e5e5e5;
        }
        
        h2 {
            font-size: 18px;
            margin-bottom: 20px;
        }
        
        h3 {
            font-size: 16px;
            margin: 20px 0 15px;
        }
        
        .editor {
            font-family: monospace;
            font-size: 14px;
            line-height: 1.4;
            resize: vertical;
            overflow-y: hidden;
        }
    </style>
</head>
<body>
<div class="mobile-header">
    <button class="burger-btn" id="burgerBtn">
        <span class="burger-line"></span>
        <span class="burger-line"></span>
        <span class="burger-line"></span>
    </button>
</div>
<div class="overlay" id="overlay"></div>

<div class="app">
    <div class="posts-section" id="postsView">
        <div class="posts-container">
            <div class="stats">
                Записей: <?php echo count($posts); ?> | 
                Файлов: <?php 
                    $totalFiles = 0;
                    foreach ($posts as $post) $totalFiles += count($post['files']);
                    echo $totalFiles;
                ?> | 
                Категорий: <?php echo count($categories); ?>
            </div>
            
            <div class="category-bar">
                <div class="category-links">
                    <a href="?category=all" class="category-link <?php echo $activeCategory === 'all' ? 'active' : ''; ?>">Все</a>
                    <a href="?category=without" class="category-link <?php echo $activeCategory === 'without' ? 'active' : ''; ?>">Без кат</a>
                    <?php foreach ($categories as $cat): ?>
                        <a href="?category=<?php echo $cat['id']; ?>" class="category-link <?php echo $activeCategory === $cat['id'] ? 'active' : ''; ?>">
                            <?php echo htmlspecialchars($cat['name']); ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
            
            <?php if (empty($filteredPosts)): ?>
                <div class="empty-state">
                    <p>Нет записей</p>
                </div>
            <?php else: ?>
                <?php foreach ($filteredPosts as $post): ?>
                    <div class="post">
                        <div class="post-header">
                            <span class="post-author"><?php echo htmlspecialchars($post['author']); ?></span>
                            <span class="post-category"><?php echo htmlspecialchars($post['category_name'] ?? ($post['category'] ?: 'без кат')); ?></span>
                            <span class="post-date"><?php echo $post['date']; ?></span>
                        </div>
                        <?php if (!empty($post['description'])): ?>
                            <div class="post-description"><?php echo htmlspecialchars($post['description']); ?></div>
                        <?php endif; ?>
                        <div class="post-text"><?php echo formatText($post['text']); ?></div>
                        
                        <?php if (!empty($post['files'])): ?>
                            <div class="files-section">
                                <div class="files-title">Файлы (<?php echo count($post['files']); ?>)</div>
                                <ul class="files-list">
                                <?php foreach ($post['files'] as $file): ?>
                                    <?php if (file_exists($file['path'])): ?>
                                        <li>
                                            <a href="<?php echo $file['path']; ?>" target="_blank"><?php echo htmlspecialchars($file['name']); ?></a>
                                            (<?php echo $file['size_formatted'] ?? round($file['size'] / 1024) . ' KB'; ?>)
                                        </li>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                                </ul>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
    
    <div class="sidebar" id="sidebarView">
        <button class="close-sidebar-btn" id="closeSidebarBtn">✕</button>
        
        <?php if ($message): ?>
            <div class="message success"><?php echo $message; ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="message error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <h2>Добавить</h2>
        
        <form method="post" enctype="multipart/form-data" id="mainForm">
            <input type="hidden" name="action" value="add_post">
            
            <div class="form-group">
                <label>Категория</label>
                <select name="category" id="categorySelect">
                    <option value="">Без категории</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?php echo $cat['id']; ?>" <?php echo $savedCategory == $cat['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($cat['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="form-group">
                <label>Автор</label>
                <input type="text" name="author" id="authorInput" value="<?php echo htmlspecialchars($savedAuthor); ?>" placeholder="Аноним">
            </div>
            
            <div class="form-group">
                <label>Описание</label>
                <input type="text" name="description" id="descriptionInput" value="<?php echo htmlspecialchars($savedDescription); ?>" placeholder="Краткое описание">
            </div>
            
            <div class="form-group">
                <label>Текст</label>
                <textarea name="text" id="textInput" rows="5" placeholder="Вставьте текст"><?php echo htmlspecialchars($savedText); ?></textarea>
            </div>
            
            <div class="form-group">
                <label>Файлы (до <?php echo MAX_FILES; ?> шт., до 20 GB)</label>
                <input type="file" name="files[]" multiple>
            </div>
            
            <button type="submit" id="submitBtn">Опубликовать</button>
        </form>
        
        <hr>
        
        <h3>Создать категорию</h3>
        
        <form method="post" id="categoryForm">
            <input type="hidden" name="action" value="create_category">
            <input type="hidden" name="author" id="catAuthor" value="">
            <input type="hidden" name="text" id="catText" value="">
            <input type="hidden" name="description" id="catDescription" value="">
            <input type="hidden" name="category" id="catCategory" value="">
            
            <div class="form-group">
                <input type="text" name="category_name" id="categoryNameInput" placeholder="Название категории" required>
            </div>
        </form>
        
        <hr>
        
        <h3>Редактор</h3>
        <textarea id="textEditor" class="editor" rows="1" placeholder="Введите текст..."></textarea>
    </div>
</div>

<script>
var textEditor = document.getElementById('textEditor');
var textInput = document.getElementById('textInput');

function autoResize(textarea) {
    if (!textarea) return;
    textarea.style.height = 'auto';
    var newHeight = Math.max(textarea.scrollHeight, 34);
    textarea.style.height = newHeight + 'px';
}

if (textEditor && textInput) {
    textEditor.addEventListener('input', function() {
        textInput.value = this.value;
        autoResize(textEditor);
    });
    
    textEditor.value = textInput.value;
    autoResize(textEditor);
    
    new MutationObserver(function() {
        if (textEditor.value !== textInput.value) {
            textEditor.value = textInput.value;
            autoResize(textEditor);
        }
    }).observe(textInput, { attributes: true, childList: true, subtree: true, characterData: true });
}

function updateCategoryForm() {
    var authorInput = document.getElementById('authorInput');
    var textInputField = document.getElementById('textInput');
    var descriptionInput = document.getElementById('descriptionInput');
    var categorySelect = document.getElementById('categorySelect');
    var catAuthor = document.getElementById('catAuthor');
    var catText = document.getElementById('catText');
    var catDescription = document.getElementById('catDescription');
    var catCategory = document.getElementById('catCategory');
    
    if (catAuthor) catAuthor.value = authorInput ? authorInput.value : '';
    if (catText) catText.value = textInputField ? textInputField.value : '';
    if (catDescription) catDescription.value = descriptionInput ? descriptionInput.value : '';
    if (catCategory) catCategory.value = categorySelect ? categorySelect.value : '';
}

document.getElementById('authorInput')?.addEventListener('input', updateCategoryForm);
document.getElementById('textInput')?.addEventListener('input', updateCategoryForm);
document.getElementById('descriptionInput')?.addEventListener('input', updateCategoryForm);
document.getElementById('categorySelect')?.addEventListener('change', updateCategoryForm);
updateCategoryForm();

var categoryNameInput = document.getElementById('categoryNameInput');
var categorySelect = document.getElementById('categorySelect');

if (categoryNameInput) {
    var saveTimeout = null;
    
    function autoSaveCategory() {
        var categoryName = categoryNameInput.value.trim();
        
        if (categoryName.length < 2) return;
        
        var xhr = new XMLHttpRequest();
        xhr.open('POST', '', true);
        xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
        xhr.onreadystatechange = function() {
            if (xhr.readyState === 4 && xhr.status === 200) {
                try {
                    var response = JSON.parse(xhr.responseText);
                    if (response.success) {
                        var newOption = document.createElement('option');
                        newOption.value = response.id;
                        newOption.textContent = response.name;
                        if (categorySelect) {
                            categorySelect.appendChild(newOption);
                            categorySelect.value = response.id;
                        }
                        categoryNameInput.value = '';
                        
                        var cookieDate = new Date();
                        cookieDate.setFullYear(cookieDate.getFullYear() + 1);
                        document.cookie = 'last_category=' + response.id + '; path=/; expires=' + cookieDate.toUTCString();
                        
                        updateCategoryForm();
                    } else if (response.error) {
                        alert('Ошибка: ' + response.error);
                    }
                } catch(e) {
                    console.error(e);
                }
            }
        };
        xhr.send('ajax=create_category&category_name=' + encodeURIComponent(categoryName));
    }
    
    categoryNameInput.addEventListener('blur', function() {
        if (saveTimeout) clearTimeout(saveTimeout);
        saveTimeout = setTimeout(autoSaveCategory, 100);
    });
}

var submitBtn = document.getElementById('submitBtn');
var mainForm = document.getElementById('mainForm');

if (submitBtn && mainForm) {
    mainForm.addEventListener('submit', function(e) {
        var categorySelect = document.getElementById('categorySelect');
        var selectedCategory = categorySelect ? categorySelect.value : '';
        
        if (!selectedCategory || selectedCategory === '') {
            var confirmSubmit = confirm('Вы уверены, что хотите сделать пост без категории?');
            if (!confirmSubmit) {
                e.preventDefault();
                return false;
            }
        }
    });
}

var burgerBtn = document.getElementById('burgerBtn');
var sidebarView = document.getElementById('sidebarView');
var overlay = document.getElementById('overlay');
var closeSidebarBtn = document.getElementById('closeSidebarBtn');

function toggleSidebar() {
    if (sidebarView.classList.contains('active')) {
        sidebarView.classList.remove('active');
        overlay.classList.remove('active');
        document.body.style.overflow = '';
        if (burgerBtn) burgerBtn.classList.remove('active');
    } else {
        sidebarView.classList.add('active');
        overlay.classList.add('active');
        document.body.style.overflow = 'hidden';
        if (burgerBtn) burgerBtn.classList.add('active');
    }
}

function closeSidebar() {
    sidebarView.classList.remove('active');
    overlay.classList.remove('active');
    document.body.style.overflow = '';
    if (burgerBtn) burgerBtn.classList.remove('active');
}

if (burgerBtn) {
    burgerBtn.addEventListener('click', toggleSidebar);
}

if (closeSidebarBtn) {
    closeSidebarBtn.addEventListener('click', closeSidebar);
}

if (overlay) {
    overlay.addEventListener('click', closeSidebar);
}

window.addEventListener('resize', function() {
    if (window.innerWidth > 768) {
        closeSidebar();
    }
});
</script>

</body>
</html>