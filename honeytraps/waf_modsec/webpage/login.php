<?php
session_start();
// 从环境变量获取数据库配置
$db_host = getenv('MYSQL_HOST') ?: 'mysql';
$db_port = getenv('MYSQL_PORT') ?: '3306';
$db_name = getenv('MYSQL_DATABASE') ?: 'admin_system';
$db_user = getenv('MYSQL_USER') ?: 'root';
$db_pass = getenv('MYSQL_PASSWORD') ?: 'Dissertation1!';

// 启动会话（用于登录状态保持）
//session_start();

// 如果用户已登录则跳转
if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit();
}

// 初始化消息变量
$message = '';
$message_type = ''; // 'success' 或 'error'

// 处理表单提交
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    try {
        // 创建数据库连接
        $dsn = "mysql:host=$db_host;port=$db_port;dbname=$db_name;charset=utf8mb4";
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];
        
        $pdo = new PDO($dsn, $db_user, $db_pass, $options);

        // 查询用户（使用预处理语句防止SQL注入）
        $stmt = $pdo->prepare("SELECT id, username, password FROM users WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        // 验证用户
        if ($user && password_verify($password, $user['password'])) {
            // 登录成功 - 设置会话
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            
            // 重定向到仪表盘
            header('Location: dashboard.php');
            exit();
        } else {
            $message = 'Invalid username or password';
            $message_type = 'error';
        }
    } catch (PDOException $e) {
        error_log('Database error: ' . $e->getMessage());
        $message = 'The system is temporarily unavailable. Please try again later.';
        $message_type = 'error';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login</title>
    <style>
        :root {
            --primary-color: #4285f4;
            --error-color: #d32f2f;
            --success-color: #388e3c;
        }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f5f7fa;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            margin: 0;
        }
        .login-container {
            background-color: white;
            padding: 2.5rem;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
            width: 100%;
            max-width: 400px;
        }
        .login-header {
            text-align: center;
            margin-bottom: 2rem;
        }
        .login-header h2 {
            color: #2c3e50;
            margin-bottom: 0.5rem;
        }
        .logo {
            font-size: 2rem;
            font-weight: bold;
            color: #4285f4;
            margin-bottom: 1rem;
            display: flex;
            justify-content: center;
            align-items: center;
        }
        .logo span:first-child {
            color: #4285f4;
        }
        .logo span:nth-child(2) {
            color: #34a853;
        }
        .logo span:nth-child(3) {
            color: #fbbc05;
        }
        .logo span:nth-child(4) {
            color: #ea4335;
        }
        .form-group {
            margin-bottom: 1.5rem;
        }
        label {
            display: block;
            margin-bottom: 0.5rem;
            color: #34495e;
            font-weight: 500;
        }
        input[type="text"],
        input[type="password"] {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 1rem;
            transition: border 0.3s;
        }
        input:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 2px rgba(66, 133, 244, 0.2);
        }
        .btn {
            width: 100%;
            padding: 0.75rem;
            background-color: var(--primary-color);
            color: white;
            border: none;
            border-radius: 6px;
            font-size: 1rem;
            font-weight: 500;
            cursor: pointer;
            transition: background-color 0.3s;
        }
        .btn:hover {
            background-color: #3367d6;
        }
        .alert {
            padding: 0.75rem 1rem;
            border-radius: 6px;
            margin-bottom: 1.5rem;
            text-align: center;
        }
        .alert-error {
            background-color: rgba(211, 47, 47, 0.1);
            color: var(--error-color);
        }
        .alert-success {
            background-color: rgba(56, 142, 60, 0.1);
            color: var(--success-color);
        }
        .footer {
            text-align: center;
            margin-top: 20px;
            font-size: 12px;
            color: #7f8c8d;
        }
        .hidden-field {
            display: none;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-header">
            <div class="logo">
                <span>F</span><span>U</span><span>T</span><span>U</span><span>R</span><span>E</span><span>-</span><span>T</span><span>E</span><span>C</span><span>H</span>
            </div>
            <h2>Admin Login</h2>
        </div>
        
        <?php if ($message): ?>
            <div class="alert alert-<?= $message_type ?>">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" required autofocus>
            </div>
            
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required>
            </div>
                        <!-- 蜜罐隐藏字段 -->
            <div class="hidden-field">
                <input type="text" name="honeypot" value="">
                <input type="hidden" name="debug_mode" value="false">
            </div>
            <button type="submit" class="btn">Sign In</button>
        </form>
        <div class="footer">
            © 2023 TechDrone Pro All rights reserved
        </div>
    </div>
</body>
</html>
