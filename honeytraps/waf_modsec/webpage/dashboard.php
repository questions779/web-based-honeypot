<?php
session_start();

// 检查登录状态
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// 设置上次登录时间（每次访问都更新为当前时间）
date_default_timezone_set('Asia/Shanghai');
$_SESSION['last_login_time'] = date('Y-m-d H:i:s');

// 从环境变量获取数据库配置
$db_host = getenv('MYSQL_HOST') ?: 'mysql';
$db_port = getenv('MYSQL_PORT') ?: '3306';
$db_name = getenv('MYSQL_DATABASE') ?: 'admin_system';
$db_user = getenv('MYSQL_USER') ?: 'root';
$db_pass = getenv('MYSQL_PASSWORD') ?: 'Dissertation1!';

try {
    $dsn = "mysql:host=$db_host;port=$db_port;dbname=$db_name;charset=utf8mb4";
    $pdo = new PDO($dsn, $db_user, $db_pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);
    
    // 获取用户信息
    $stmt = $pdo->prepare("SELECT username FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}

// 处理表单提交状态
$show_search_message = isset($_GET['query']) && $_GET['query'] !== '';
$show_announcement_message = isset($_POST['title']) && $_POST['title'] !== '';
$show_email_message = isset($_POST['email']) && $_POST['email'] !== '';

// 处理虚假文件上传
$show_upload_message = isset($_POST['product_name']) && $_POST['product_name'] !== '';
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <title>TechDrone Pro - 控制面板</title>
    <style>
        /* 原有样式保持不变 */
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 0;
            background-color: #f4f6f9;
        }
        .header {
            background-color: #2c3e50;
            color: white;
            padding: 15px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        .username {
            color: #3498db;
            font-weight: bold;
        }
        .btn-logout {
            background-color: #e74c3c;
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 4px;
            cursor: pointer;
            transition: background-color 0.3s;
        }
        .btn-logout:hover {
            background-color: #c0392b;
        }
        .sidebar {
            width: 200px;
            background-color: #34495e;
            color: white;
            height: 100vh;
            position: fixed;
            overflow-y: auto;
        }
        .sidebar a {
            color: white;
            display: block;
            padding: 12px 20px;
            text-decoration: none;
            transition: all 0.3s;
        }
        .sidebar a:hover {
            background-color: #2c3e50;
            padding-left: 25px;
        }
        .content {
            margin-left: 200px;
            padding: 20px;
        }
        .panel {
            background: white;
            border-radius: 5px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        .email-management {
            background: #e8f5e9;
            padding: 15px;
            border-left: 4px solid #4caf50;
        }
        .form-label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
            color: #2c3e50;
        }
        .form-input {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            box-sizing: border-box;
            margin-bottom: 15px;
        }
        .form-note {
            font-size: 12px;
            color: #666;
            margin-top: 5px;
        }
        .btn {
            background-color: #3498db;
            color: white;
            border: none;
            padding: 10px 15px;
            border-radius: 4px;
            cursor: pointer;
            transition: background-color 0.3s;
        }
        .btn:hover {
            background-color: #2980b9;
        }
        .upload-section {
            margin-top: 20px;
        }
        .upload-preview {
            margin-top: 15px;
            border: 1px dashed #ddd;
            padding: 15px;
            border-radius: 4px;
            text-align: center;
        }
        .search-container {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .search-message {
            color: #f44336;
            font-size: 14px;
        }
        .success-message {
            margin-top: 15px;
            padding: 10px;
            border-radius: 4px;
            background-color: #e8f5e9;
            color: #4caf50;
            border: 1px solid #4caf50;
            text-align: center;
        }
        .error-message {
            color: #f44336;
            font-size: 14px;
            margin-top: 5px;
        }
    </style>
</head>
<body>
    <div class="header">
        <div>TechDrone Pro Dashboard</div>
        <div class="user-info">
            <span>Welcome, <span class="username"><?= htmlspecialchars($user['username']) ?></span></span>
            <a href="logout.php" class="btn-logout">LOGOUT</a>
        </div>
    </div>
    
    <div class="sidebar">
        <a href="#product-search" onclick="smoothScroll('product-search')">Product Search</a>
        <a href="#announcement" onclick="smoothScroll('announcement')">Announcement Publishing</a>
        <a href="#product-upload" onclick="smoothScroll('product-upload')">Product Upload</a>
        <a href="#email-management" onclick="smoothScroll('email-management')">Email Managemnet</a>
    </div>
    
    <div class="content">
        <div class="panel">
            <h2>Welcome back，<?= htmlspecialchars($user['username']) ?></h2>
            <p>Current login time: <?= htmlspecialchars($_SESSION['last_login_time']) ?></p>
            <p>System status: <span style="color: #4caf50;">normal</span></p>
        </div>
        
        <!-- 产品搜索表单 -->
        <div id="product-search" class="panel section-anchor">
            <h3>Product search</h3>
            <form method="GET" id="search-form">
                <div class="search-container">
                    <input type="text" name="query" placeholder="Enter product name or model" class="form-input" style="flex-grow:1;" id="search-input">
                    <button type="submit" class="btn">Search</button>
                    <?php if ($show_search_message): ?>
                        <span class="search-message" id="search-message">No matching products found</span>
                    <?php endif; ?>
                </div>
                <span id="search-error" class="error-message" style="display:none;">Please enter product name or model</span>
            </form>
        </div>
        
        <!-- 公告管理 -->
        <div id="announcement" class="panel section-anchor">
            <h3>Announcement publishing</h3>
            <form method="POST" id="announcement-form">
                <input type="text" name="title" placeholder="announcement title" class="form-input" id="announcement-title">
                <span id="title-error" class="error-message" style="display:none;">Please enter announcement title</span>
                <textarea name="content" placeholder="Enter announcement content..." style="width: 100%; height: 100px;" class="form-input"></textarea>
                <button type="submit" class="btn">Publish</button>
                <?php if ($show_announcement_message): ?>
                    <div class="success-message">Announcement posted successfully</div>
                <?php endif; ?>
            </form>
        </div>
        
        <!-- 上传产品 -->
        <div id="product-upload" class="panel section-anchor">
            <h3>Product upload</h3>
            <form method="POST" enctype="multipart/form-data" id="upload-form">
                <div class="form-group">
                    <label for="product-name" class="form-label">Product name</label>
                    <input type="text" id="product-name" name="product_name" class="form-input">
                    <span id="product-name-error" class="error-message" style="display:none;">Please enter product name</span>
                </div>
                
                <div class="form-group">
                    <label for="product-description" class="form-label">Product description</label>
                    <textarea id="product-description" name="product_description" class="form-input" rows="4"></textarea>
                </div>
                
                <div class="upload-section">
                    <label for="product-images" class="form-label">Product Image</label>
                    <input type="file" id="product-images" name="product_images[]" class="form-input" multiple accept="image/*">
                    <div class="upload-preview">
                        <p>Preview area</p>
                        <div id="image-preview-container"></div>
                    </div>
                </div>
                
                <button type="submit" class="btn">Product upload</button>
                <?php if ($show_upload_message): ?>
                    <div class="success-message">Product upload successfully</div>
                <?php endif; ?>
            </form>
        </div>
        
        <!-- 邮箱管理 -->
        <div id="email-management" class="panel section-anchor">
            <h3></h3>
            <div class="email-management">
                <form method="POST">
                    <label for="email" class="form-label">Set notification email:</label>
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <span style="background: #4caf50; color: white; padding: 5px 10px; border-radius: 4px;">Important</span>
                        <input type="email" id="email" name="email" placeholder="Please enter your email address" class="form-input" style="flex-grow: 1;">
                    </div>
                    <button type="submit" class="btn">Link email</button>
                    <p class="form-note">After binding the email, the backend management system will send important notifications to this email address</p>
                    <?php if ($show_email_message): ?>
                        <div class="success-message">Email bound successfully</div>
                    <?php endif; ?>
                </form>
            </div>
        </div>
    </div>

    <script>
        // 平滑滚动函数
        function smoothScroll(targetId) {
            const target = document.getElementById(targetId);
            if (target) {
                window.scrollTo({
                    top: target.offsetTop - 20,
                    behavior: 'smooth'
                });
            }
        }

        // 页面加载时检查URL hash并滚动到对应位置
        window.addEventListener('load', function() {
            if (window.location.hash) {
                setTimeout(() => {
                    const target = document.querySelector(window.location.hash);
                    if (target) {
                        target.scrollIntoView({ behavior: 'smooth' });
                    }
                }, 100);
            }

            // 初始化表单验证
            initFormValidations();
        });

        // 图片预览功能
        document.getElementById('product-images').addEventListener('change', function(event) {
            const previewContainer = document.getElementById('image-preview-container');
            previewContainer.innerHTML = '';
            
            const files = event.target.files;
            for (let i = 0; i < files.length; i++) {
                const file = files[i];
                if (!file.type.match('image.*')) continue;
                
                const reader = new FileReader();
                reader.onload = function(e) {
                    const img = document.createElement('img');
                    img.src = e.target.result;
                    img.style.maxWidth = '150px';
                    img.style.maxHeight = '150px';
                    img.style.margin = '5px';
                    previewContainer.appendChild(img);
                }
                reader.readAsDataURL(file);
            }
        });
    // 产品搜索消息5秒后自动消失
    document.addEventListener('DOMContentLoaded', function() {
        const searchMessage = document.getElementById('search-message');
        if (searchMessage) {
            setTimeout(function() {
                searchMessage.style.opacity = '0';
                setTimeout(function() {
                    searchMessage.style.display = 'none';
                }, 500); // 淡出动画时间
            }, 5000); // 5秒后开始消失
        }
    });

        // 初始化所有表单验证
        function initFormValidations() {
            // 产品搜索表单验证
            document.getElementById('search-form').addEventListener('submit', function(e) {
                const searchInput = document.getElementById('search-input');
                const errorElement = document.getElementById('search-error');
                
                if (searchInput.value.trim() === '') {
                    errorElement.style.display = 'block';
                    e.preventDefault();
                } else {
                    errorElement.style.display = 'none';
                }
            });

            // 公告表单验证
            document.getElementById('announcement-form').addEventListener('submit', function(e) {
                const titleInput = document.getElementById('announcement-title');
                const errorElement = document.getElementById('title-error');
                
                if (titleInput.value.trim() === '') {
                    errorElement.style.display = 'block';
                    e.preventDefault();
                } else {
                    errorElement.style.display = 'none';
                }
            });

            // 上传产品表单验证
            document.getElementById('upload-form').addEventListener('submit', function(e) {
                const productName = document.getElementById('product-name');
                const errorElement = document.getElementById('product-name-error');
                
                if (productName.value.trim() === '') {
                    errorElement.style.display = 'block';
                    e.preventDefault();
                } else {
                    errorElement.style.display = 'none';
                }
            });
        }
    </script>
</body>
</html>
