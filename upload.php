<?php
/**
 * 安全加固版文件上传脚本 - eo.cm
 * 修复：无访问控制、CORS滥用、文件类型验证不足、速率限制等漏洞
 */

// ============== 配置区 ==============
// 重要：修改这个密钥为复杂随机字符串（至少32位）
define('UPLOAD_SECRET_TOKEN', '2ff78e9ee5a71a5c4c87538ea40518e66277fd2e506a53a336608735755a5f13');

// 速率限制配置
define('MAX_UPLOADS_PER_HOUR', 10);    // 每小时最多上传次数
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 最大文件5MB

// 上传目录配置
define('UPLOAD_DIR', '/www/wwwroot/me.tg/tp/');

// 允许的域名（CORS白名单）
define('ALLOWED_ORIGIN', 'https://me.tg');
// ============== 配置区结束 ==============

// 基础配置
ini_set('max_execution_time', 60);
ini_set('memory_limit', '128M');
error_reporting(E_ALL); // 开启调试

// ============== 调试日志函数 ==============
function debugLog($step, $data = []) {
    $logFile = UPLOAD_DIR . 'debug.log';
    $logEntry = sprintf(
        "[%s] STEP: %s | IP: %s | Data: %s\n",
        date('Y-m-d H:i:s'),
        $step,
        $_SERVER['REMOTE_ADDR'] ?? 'unknown',
        json_encode($data, JSON_UNESCAPED_UNICODE)
    );
    @file_put_contents($logFile, $logEntry, FILE_APPEND | LOCK_EX);
}

// 记录请求开始
debugLog('REQUEST_START', [
    'method' => $_SERVER['REQUEST_METHOD'],
    'post_keys' => array_keys($_POST),
    'files_keys' => array_keys($_FILES),
    'content_type' => $_SERVER['CONTENT_TYPE'] ?? 'none'
]);

// 安全检查：密钥是否已修改
if (UPLOAD_SECRET_TOKEN === 'CHANGE_THIS_TO_RANDOM_STRING_32_CHARS_MIN') {
    http_response_code(503);
    die(json_encode(['success' => false, 'msg' => '服务未配置，请联系管理员']));
}

// 设置安全响应头
header("Access-Control-Allow-Origin: " . ALLOWED_ORIGIN);
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json; charset=utf-8");
header("Cache-Control: no-cache, no-store, must-revalidate");
header("X-Content-Type-Options: nosniff");

// 仅允许 POST 请求
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    die(json_encode(['success' => false, 'msg' => 'Method Not Allowed']));
}

// ============== 1. Token 验证（防止未授权上传） ==============
debugLog('TOKEN_CHECK', [
    'has_token' => isset($_POST['token']),
    'token_match' => isset($_POST['token']) && $_POST['token'] === UPLOAD_SECRET_TOKEN
]);

if (!isset($_POST['token']) || $_POST['token'] !== UPLOAD_SECRET_TOKEN) {
    debugLog('TOKEN_FAILED', ['provided' => $_POST['token'] ?? 'none']);
    http_response_code(403);
    die(json_encode(['success' => false, 'msg' => 'Unauthorized - Invalid Token']));
}
debugLog('TOKEN_PASSED');

// ============== 2. 速率限制（防止滥用） ==============
session_start();
$currentTime = time();

// 初始化计数器
if (!isset($_SESSION['upload_count']) || !isset($_SESSION['upload_window_start'])) {
    $_SESSION['upload_count'] = 0;
    $_SESSION['upload_window_start'] = $currentTime;
}

// 重置计数窗口（每小时）
if ($currentTime - $_SESSION['upload_window_start'] > 3600) {
    $_SESSION['upload_count'] = 0;
    $_SESSION['upload_window_start'] = $currentTime;
}

// 检查是否超出限制
if ($_SESSION['upload_count'] >= MAX_UPLOADS_PER_HOUR) {
    http_response_code(429);
    die(json_encode([
        'success' => false,
        'msg' => '上传次数超限，请1小时后再试'
    ]));
}

// ============== 3. 创建上传目录 ==============
if (!is_dir(UPLOAD_DIR)) {
    if (!mkdir(UPLOAD_DIR, 0755, true)) {
        http_response_code(500);
        die(json_encode(['success' => false, 'msg' => '无法创建上传目录']));
    }
}

// ============== 4. 检查上传文件 ==============
debugLog('FILE_CHECK', [
    'has_photo' => isset($_FILES['photo']),
    'error_code' => $_FILES['photo']['error'] ?? 'none',
    'file_size' => $_FILES['photo']['size'] ?? 0,
    'file_name' => $_FILES['photo']['name'] ?? 'none'
]);

if (!isset($_FILES['photo']) || $_FILES['photo']['error'] !== UPLOAD_ERR_OK) {
    $errorMessages = [
        UPLOAD_ERR_INI_SIZE => '文件超过服务器限制',
        UPLOAD_ERR_FORM_SIZE => '文件超过表单限制',
        UPLOAD_ERR_PARTIAL => '文件仅部分上传',
        UPLOAD_ERR_NO_FILE => '未收到文件',
        UPLOAD_ERR_NO_TMP_DIR => '服务器临时目录缺失',
        UPLOAD_ERR_CANT_WRITE => '磁盘写入失败',
        UPLOAD_ERR_EXTENSION => '上传被扩展阻止'
    ];

    $error = $_FILES['photo']['error'] ?? UPLOAD_ERR_NO_FILE;
    $errorMsg = $errorMessages[$error] ?? "未知错误(code: $error)";

    http_response_code(400);
    die(json_encode(['success' => false, 'msg' => $errorMsg]));
}

// ============== 5. 文件大小验证 ==============
if ($_FILES['photo']['size'] > MAX_FILE_SIZE) {
    http_response_code(413);
    die(json_encode([
        'success' => false,
        'msg' => '文件过大，最大允许' . (MAX_FILE_SIZE / 1024 / 1024) . 'MB'
    ]));
}

if ($_FILES['photo']['size'] < 100) { // 小于100字节可能是攻击
    http_response_code(400);
    die(json_encode(['success' => false, 'msg' => '文件过小，疑似无效文件']));
}

// ============== 6. 严格的文件类型验证 ==============
// 6.1 检查 MIME 类型（真实文件类型）
$finfo = finfo_open(FILEINFO_MIME_TYPE);
$detectedMimeType = finfo_file($finfo, $_FILES['photo']['tmp_name']);
finfo_close($finfo);

$allowedMimeTypes = ['image/jpeg', 'image/png', 'image/jpg'];
if (!in_array($detectedMimeType, $allowedMimeTypes)) {
    http_response_code(400);
    die(json_encode([
        'success' => false,
        'msg' => '仅支持JPEG/PNG图片，检测到: ' . $detectedMimeType
    ]));
}

// 6.2 检查文件扩展名（双重验证）
$originalFileName = basename($_FILES['photo']['name']);
$fileExtension = strtolower(pathinfo($originalFileName, PATHINFO_EXTENSION));

if (!in_array($fileExtension, ['jpg', 'jpeg', 'png'])) {
    http_response_code(400);
    die(json_encode(['success' => false, 'msg' => '不允许的文件扩展名']));
}

// 6.3 防止双重扩展名攻击（如 shell.php.jpg）
if (preg_match('/\.(php|phtml|php3|php4|php5|pht|phps|cgi|pl|asp|aspx|shtml|shtm|jsp)$/i', $originalFileName)) {
    http_response_code(400);
    die(json_encode(['success' => false, 'msg' => '文件名包含非法字符']));
}

// ============== 7. 安全的文件名生成 ==============
// 使用随机字符串 + 时间戳，防止文件名预测
$secureFileName = sprintf(
    'photo_%s_%s.%s',
    date('YmdHis'),
    bin2hex(random_bytes(8)), // 16位随机字符串
    $fileExtension
);

$targetPath = UPLOAD_DIR . $secureFileName;

// 防止文件名冲突
if (file_exists($targetPath)) {
    $secureFileName = sprintf(
        'photo_%s_%s_dup.%s',
        date('YmdHis'),
        bin2hex(random_bytes(8)),
        $fileExtension
    );
    $targetPath = UPLOAD_DIR . $secureFileName;
}

// ============== 8. 保存文件 ==============
if (!move_uploaded_file($_FILES['photo']['tmp_name'], $targetPath)) {
    http_response_code(500);
    die(json_encode(['success' => false, 'msg' => '文件保存失败']));
}

// 设置安全的文件权限（只读，不可执行）
chmod($targetPath, 0644);

// ============== 9. 更新速率计数器 ==============
$_SESSION['upload_count']++;

// ============== 10. 记录日志（可选，用于审计） ==============
$logEntry = sprintf(
    "[%s] IP: %s | File: %s | Size: %d bytes\n",
    date('Y-m-d H:i:s'),
    $_SERVER['REMOTE_ADDR'] ?? 'unknown',
    $secureFileName,
    $_FILES['photo']['size']
);
@file_put_contents(UPLOAD_DIR . 'upload.log', $logEntry, FILE_APPEND | LOCK_EX);

// ============== 11. 返回成功响应 ==============
debugLog('UPLOAD_SUCCESS', [
    'fileName' => $secureFileName,
    'fileSize' => $_FILES['photo']['size']
]);

http_response_code(200);
echo json_encode([
    'success' => true,
    'msg' => '上传成功',
    'fileName' => $secureFileName,
    'fileSize' => $_FILES['photo']['size'],
    'uploadTime' => date('Y-m-d H:i:s')
]);
