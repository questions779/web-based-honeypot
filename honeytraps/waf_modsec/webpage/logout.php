<?php
// logout.php - 安全注销处理脚本

// 启动会话并设置安全头部
session_start();
header('Cache-Control: no-store, no-cache, must-revalidate');
header('Expires: Thu, 01 Jan 1970 00:00:00 GMT');
header('Pragma: no-cache');

// 销毁会话数据（分步骤安全处理）
$_SESSION = array(); // 清空所有会话变量

// 删除会话cookie（浏览器端）
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params["path"],
        $params["domain"],
        $params["secure"],
        $params["httponly"]
    );
}

// 最终销毁会话
session_destroy();

// 重定向到登录页（带防缓存头）
header("Location: login.php");
exit();
?>
