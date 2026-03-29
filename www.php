<?php
// 确保PHP 7.2兼容性检查
if (version_compare(PHP_VERSION, '7.2.0', '<')) {
    die('该页面需要PHP 7.2及以上版本运行');
}

// 屏蔽虚拟主机环境的警告（避免页面混乱）
error_reporting(E_ALL & ~E_WARNING & ~E_NOTICE);

// 系统负载信息（仅Linux可用，且无open_basedir限制）
function getServerLoad() {
    // 检查是否能安全访问/proc目录（避免open_basedir警告）
    $canAccessProc = @file_exists('/proc/cpuinfo') && @is_readable('/proc/cpuinfo');
    if (PHP_OS_FAMILY === 'Linux' && $canAccessProc) {
        $load = @sys_getloadavg();
        if ($load === false) return '受环境限制无法获取';
        
        $cpuCount = getCpuCount();
        $loadPercent = [];
        foreach ($load as $l) {
            $percent = $cpuCount > 0 ? round(($l / $cpuCount) * 100, 2) : 0;
            $loadPercent[] = $percent;
        }
        return [
            '1分钟' => ['value' => number_format($load[0], 2), 'percent' => $loadPercent[0]],
            '5分钟' => ['value' => number_format($load[1], 2), 'percent' => $loadPercent[1]],
            '15分钟' => ['value' => number_format($load[2], 2), 'percent' => $loadPercent[2]]
        ];
    }
    return '受环境限制无法获取';
}

// 获取CPU核心数（适配虚拟主机）
function getCpuCount() {
    $canAccessProc = @file_exists('/proc/cpuinfo') && @is_readable('/proc/cpuinfo');
    if (PHP_OS_FAMILY === 'Linux' && $canAccessProc) {
        $cpuinfo = @file_get_contents('/proc/cpuinfo');
        if ($cpuinfo === false) return 0;
        preg_match_all('/processor\s+:/i', $cpuinfo, $matches);
        return count($matches[0]);
    } elseif (PHP_OS_FAMILY === 'Windows') {
        // 检查exec函数是否可用
        if (!function_exists('exec')) return 0;
        $output = [];
        @exec('wmic cpu get NumberOfCores', $output);
        if (isset($output[1])) {
            return (int)trim($output[1]);
        }
    }
    return 0;
}

// 内存信息（适配虚拟主机）
function getMemoryInfo() {
    $canAccessProc = @file_exists('/proc/meminfo') && @is_readable('/proc/meminfo');
    if (PHP_OS_FAMILY === 'Linux' && $canAccessProc) {
        $meminfo = @file_get_contents('/proc/meminfo');
        if ($meminfo === false) return '受环境限制无法获取';
        
        preg_match_all('/(\w+):\s+(\d+)\s+kb/i', $meminfo, $matches);
        $mem = array_combine($matches[1], $matches[2]);
        
        $total = round($mem['MemTotal'] / 1024 / 1024, 2);
        $free = round($mem['MemFree'] / 1024 / 1024, 2);
        $available = round(($mem['MemFree'] + $mem['Buffers'] + $mem['Cached']) / 1024 / 1024, 2);
        $used = round($total - $available, 2);
        $usedPercent = round(($used / $total) * 100, 2);
        
        $swapTotal = round(($mem['SwapTotal'] ?? 0) / 1024 / 1024, 2);
        $swapFree = round(($mem['SwapFree'] ?? 0) / 1024 / 1024, 2);
        $swapUsed = round($swapTotal - $swapFree, 2);
        $swapUsedPercent = $swapTotal > 0 ? round(($swapUsed / $swapTotal) * 100, 2) : 0;
        
        return [
            '物理内存总量' => $total . ' GB',
            '物理内存已用' => $used . ' GB',
            '物理内存可用' => $available . ' GB',
            '物理内存使用率' => ['value' => $usedPercent . '%', 'percent' => $usedPercent],
            '交换分区总量' => $swapTotal . ' GB',
            '交换分区已用' => $swapUsed . ' GB',
            '交换分区可用' => $swapFree . ' GB',
            '交换分区使用率' => ['value' => $swapUsedPercent . '%', 'percent' => $swapUsedPercent]
        ];
    }
    return '受环境限制无法获取';
}

// 磁盘空间信息（适配虚拟主机，去掉exec依赖）
function getDiskInfo() {
    $disks = [];
    // 检查exec函数是否可用
    if (!function_exists('exec')) {
        return '受环境限制（exec函数禁用）无法获取';
    }
    
    if (PHP_OS_FAMILY === 'Linux') {
        $output = [];
        @exec('df -h --output=source,fstype,size,used,avail,pcent,target', $output);
        array_shift($output);
        
        foreach ($output as $line) {
            $parts = preg_split('/\s+/', trim($line), 7);
            if (count($parts) >= 7) {
                $percent = (int)preg_replace('/%/', '', $parts[5]);
                $disks[] = [
                    '设备' => $parts[0],
                    '类型' => $parts[1],
                    '大小' => $parts[2],
                    '已用' => $parts[3],
                    '可用' => $parts[4],
                    '使用率' => ['value' => $parts[5], 'percent' => $percent],
                    '挂载点' => $parts[6]
                ];
            }
        }
    } elseif (PHP_OS_FAMILY === 'Windows') {
        $output = [];
        @exec('wmic logicaldisk get caption,freespace,size,filesystem 2>nul', $output);
        array_shift($output);
        
        foreach ($output as $line) {
            $line = trim($line);
            if (empty($line)) continue;
            
            $parts = preg_split('/\s{2,}/', $line);
            if (count($parts) >= 4 && !empty($parts[2]) && !empty($parts[1])) {
                $total = round($parts[2] / 1024 / 1024 / 1024, 2);
                $free = round($parts[1] / 1024 / 1024 / 1024, 2);
                $used = round($total - $free, 2);
                $percent = $total > 0 ? round(($used / $total) * 100, 2) : 0;
                
                $disks[] = [
                    '设备' => $parts[0],
                    '类型' => $parts[3],
                    '大小' => $total . ' GB',
                    '已用' => $used . ' GB',
                    '可用' => $free . ' GB',
                    '使用率' => ['value' => $percent . '%', 'percent' => $percent],
                    '挂载点' => $parts[0]
                ];
            }
        }
    }
    
    return $disks ?: '受环境限制无法获取磁盘信息';
}

// 网络信息（适配虚拟主机）
function getNetworkInfo() {
    $info = [];
    $info['服务器IP'] = $_SERVER['SERVER_ADDR'] ?? '未知';
    $info['客户端IP'] = $_SERVER['REMOTE_ADDR'] ?? '未知';
    
    // 检查是否能访问/proc/net/dev
    $canAccessProc = @file_exists('/proc/net/dev') && @is_readable('/proc/net/dev');
    if (PHP_OS_FAMILY === 'Linux' && $canAccessProc) {
        $netdev = @file_get_contents('/proc/net/dev');
        if ($netdev !== false) {
            preg_match_all('/([^\s:]+):\s+(\d+)\s+(\d+)\s+(\d+)\s+(\d+)\s+(\d+)\s+(\d+)\s+(\d+)\s+(\d+)\s+(\d+)\s+(\d+)/', $netdev, $matches);
            
            $interfaces = [];
            for ($i = 0; $i < count($matches[1]); $i++) {
                $iface = $matches[1][$i];
                if (!in_array($iface, ['lo', 'lo0'])) {
                    $interfaces[$iface] = [
                        '接收字节' => formatBytes($matches[2][$i]),
                        '发送字节' => formatBytes($matches[10][$i])
                    ];
                }
            }
            $info['网卡信息'] = $interfaces;
        } else {
            $info['网卡信息'] = '受环境限制无法获取';
        }
    } else {
        $info['网卡信息'] = '受环境限制无法获取';
    }
    
    $dns = ini_get('resolver');
    $info['DNS服务器'] = $dns ?: '系统默认';
    $info['HTTP端口'] = $_SERVER['SERVER_PORT'] ?? '未知';
    $info['HTTPS支持'] = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? '是' : '否';
    
    return $info;
}

// 字节格式化
function formatBytes($bytes, $precision = 2) {
    $units = ['B', 'KB', 'MB', 'GB', 'TB'];
    $bytes = max($bytes, 0);
    $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
    $pow = min($pow, count($units) - 1);
    $bytes /= pow(1024, $pow);
    return round($bytes, $precision) . ' ' . $units[$pow];
}

// 数据库扩展信息
function getDatabaseExtensions() {
    $dbExtensions = [
        'MySQLi' => extension_loaded('mysqli'),
        'PDO' => extension_loaded('pdo'),
        'PDO MySQL' => extension_loaded('pdo_mysql'),
        'PostgreSQL' => extension_loaded('pgsql') || extension_loaded('pdo_pgsql'),
        'SQLite' => extension_loaded('sqlite3') || extension_loaded('pdo_sqlite'),
        'MongoDB' => extension_loaded('mongodb'),
        'Redis' => extension_loaded('redis'),
        'Memcached' => extension_loaded('memcached') || extension_loaded('memcache')
    ];
    
    $result = [];
    foreach ($dbExtensions as $name => $loaded) {
        $result[$name] = $loaded ? '已安装' : '未安装';
    }
    return $result;
}

// 获取服务器运行时间（适配虚拟主机）
function getServerUptime() {
    $canAccessProc = @file_exists('/proc/uptime') && @is_readable('/proc/uptime');
    if (PHP_OS_FAMILY === 'Linux' && $canAccessProc) {
        $uptime = @explode(' ', file_get_contents('/proc/uptime'))[0];
        if ($uptime === false) return '受环境限制无法获取';
        
        $seconds = (int)$uptime;
        $days = floor($seconds / 86400);
        $hours = floor(($seconds % 86400) / 3600);
        $minutes = floor(($seconds % 3600) / 60);
        $seconds = $seconds % 60;
        return "$days天 $hours小时 $minutes分钟 $seconds秒";
    } elseif (PHP_OS_FAMILY === 'Windows') {
        if (!function_exists('exec')) return '受环境限制无法获取';
        
        $output = [];
        @exec('systeminfo | find "系统启动时间"', $output);
        if (!empty($output[0])) {
            $bootTime = trim(preg_replace('/系统启动时间:\s+/', '', $output[0]));
            $bootTimestamp = strtotime($bootTime);
            $now = time();
            $diff = $now - $bootTimestamp;
            $days = floor($diff / 86400);
            $hours = floor(($diff % 86400) / 3600);
            $minutes = floor(($diff % 3600) / 60);
            return "$days天 $hours小时 $minutes分钟";
        }
    }
    return '受环境限制无法获取';
}

// 随机服务器名言（新增更多趣味名言）
function getServerQuote() {
    $quotes = [
        "服务器的稳定性，决定了业务的连续性 —— 运维格言",
        "CPU：我的存在就是为了不闲着",
        "内存越大，世界越美好",
        "磁盘空间就像衣橱，永远不够用",
        "没有备份的服务器，就像没有降落伞的跳伞",
        "PHP：世界上最好的编程语言（之一）",
        "缓存是解决性能问题的银弹",
        "日志是排查问题的灯塔",
        "安全更新要及时，漏洞修复不拖延",
        "带宽就像高速公路，越宽越通畅",
        "虚拟主机虽好，权限要珍惜",
        "open_basedir：我就是安全守门员",
        "禁用函数不可怕，优雅降级才是真",
        "服务器：我努力工作，但也需要休息",
        "运维的终极目标：没事可做"
    ];
    return $quotes[array_rand($quotes)];
}

// 简单网络测速（优化curl参数，避免环境限制）
function simpleSpeedTest() {
    // 检查curl是否可用
    if (!function_exists('curl_init')) {
        return "测速失败（curl扩展未安装）";
    }
    
    $start = microtime(true);
    $ch = curl_init('https://www.baidu.com');
    // 增加curl超时和兼容参数
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 8);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $time = round((microtime(true) - $start) * 1000, 2);
    curl_close($ch);
    
    if ($httpCode === 200) {
        return "连接百度：$time ms " . getSpeedGrade($time);
    }
    return "测速失败（HTTP $httpCode）";
}

// 速度评级（调整阈值，适配虚拟主机）
function getSpeedGrade($time) {
    if ($time < 200) return "⚡ 极速";
    if ($time < 500) return "🚀 快速";
    if ($time < 1000) return "✅ 良好";
    if ($time < 2000) return "⚠️  一般";
    return "⏳ 较慢";
}

// 颜色主题切换
$theme = $_COOKIE['theme'] ?? 'light';
if (isset($_GET['theme'])) {
    $theme = $_GET['theme'] === 'dark' ? 'dark' : 'light';
    setcookie('theme', $theme, time() + 3600 * 24 * 30, '/');
    header('Location: ' . strtok($_SERVER['REQUEST_URI'], '?'));
    exit;
}

// PHP配置信息（完全兼容虚拟主机）
$phpConfig = [
    '核心信息' => [
        'PHP版本' => PHP_VERSION,
        'Zend引擎版本' => zend_version(),
        'PHP运行方式' => PHP_SAPI,
        'PHP API版本' => defined('PHP_API_VERSION') ? PHP_API_VERSION : '未知',
        'Zend线程安全' => function_exists('zend_thread_safe') ? (zend_thread_safe() ? '开启' : '关闭') : '未知',
        '调试模式' => function_exists('zend_debugger_available') ? (zend_debugger_available() ? '开启' : '关闭') : '未知'
    ],
    '资源限制' => [
        '最大执行时间' => ini_get('max_execution_time') . 's',
        '最大输入时间' => ini_get('max_input_time') . 's',
        '内存限制' => ini_get('memory_limit'),
        '最大上传文件大小' => ini_get('upload_max_filesize'),
        '最大POST数据大小' => ini_get('post_max_size'),
        '最大表单提交变量数' => ini_get('max_input_vars'),
        '同时上传文件数限制' => ini_get('max_file_uploads')
    ],
    '环境配置' => [
        '时区' => date_default_timezone_get(),
        '默认字符集' => ini_get('default_charset'),
        '错误报告级别' => error_reporting() ? ini_get('error_reporting') : '关闭',
        '显示错误' => ini_get('display_errors') ? '开启' : '关闭',
        '日志错误' => ini_get('log_errors') ? '开启' : '关闭',
        '错误日志路径' => ini_get('error_log') ?: '默认路径',
        '短标签' => ini_get('short_open_tag') ? '开启' : '关闭',
        'open_basedir限制' => ini_get('open_basedir') ? '开启' : '关闭',
        '禁用函数数量' => count(explode(',', ini_get('disable_functions'))) . '个'
    ],
    '性能优化' => [
        'OPcache' => extension_loaded('Zend OPcache') ? '已安装 (v' . phpversion('Zend OPcache') . ')' : '未安装',
        'APC' => extension_loaded('apc') ? '已安装' : '未安装',
        'Xdebug' => extension_loaded('xdebug') ? '已安装' : '未安装',
        'cURL扩展' => extension_loaded('curl') ? '已安装' : '未安装'
    ]
];

// 服务器基本信息（适配虚拟主机）
$serverInfo = [
    '系统信息' => [
        '服务器软件' => $_SERVER['SERVER_SOFTWARE'] ?? '未知',
        '操作系统' => PHP_OS_FAMILY . ' (' . PHP_OS . ')',
        '内核版本' => PHP_OS_FAMILY === 'Linux' ? (@php_uname('r') ?: '未知') : '未知',
        'CPU核心数' => getCpuCount() ?: '受环境限制无法获取',
        '服务器负载' => getServerLoad(),
        '内存信息' => getMemoryInfo(),
        '运行时间' => getServerUptime()
    ],
    '路径信息' => [
        '文档根目录' => $_SERVER['DOCUMENT_ROOT'] ?? '未知',
        '当前脚本路径' => __FILE__,
        '脚本工作目录' => getcwd(),
        'PHP安装路径' => PHP_BINDIR,
        '扩展目录' => ini_get('extension_dir'),
        '临时目录' => sys_get_temp_dir()
    ],
    '请求信息' => [
        '请求时间' => date('Y-m-d H:i:s', $_SERVER['REQUEST_TIME'] ?? time()),
        '请求方法' => $_SERVER['REQUEST_METHOD'] ?? '未知',
        'HTTP协议版本' => $_SERVER['SERVER_PROTOCOL'] ?? '未知',
        '用户代理' => $_SERVER['HTTP_USER_AGENT'] ?? '未知',
        '请求URI' => $_SERVER['REQUEST_URI'] ?? '未知'
    ]
];

// 扩展分类
$extensions = get_loaded_extensions();
sort($extensions);
$extensionCategories = [
    '核心扩展' => ['core', 'date', 'pcre', 'sqlite3', 'zlib'],
    '数据库扩展' => ['mysqli', 'pdo', 'pdo_mysql', 'pgsql', 'pdo_pgsql', 'mongodb', 'redis', 'memcached'],
    '网络扩展' => ['curl', 'ftp', 'sockets', 'soap', 'xmlrpc'],
    '文件系统扩展' => ['fileinfo', 'ftp', 'zip'],
    '加密扩展' => ['openssl', 'hash', 'mcrypt'],
    '其他扩展' => []
];

$otherExtensions = [];
foreach ($extensions as $ext) {
    $found = false;
    foreach ($extensionCategories as $category => $exts) {
        if (in_array($ext, $exts)) {
            $found = true;
            break;
        }
    }
    if (!$found) {
        $otherExtensions[] = $ext;
    }
}
$extensionCategories['其他扩展'] = $otherExtensions;

// 网络信息和磁盘信息
$networkInfo = getNetworkInfo();
$diskInfo = getDiskInfo();
$dbExtensions = getDatabaseExtensions();

// 随机名言
$randomQuote = getServerQuote();

// 处理测速请求（适配虚拟主机）
if (isset($_GET['speedTest'])) {
    echo simpleSpeedTest();
    exit;
}
?>
<!DOCTYPE html>
<html lang="zh-CN" class="<?php echo $theme; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>服务器趣味信息面板（虚拟主机适配版）</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Arial', sans-serif;
            transition: background-color 0.3s, color 0.3s;
        }
        body.light {
            background: #f5f7fa;
            color: #333;
        }
        body.dark {
            background: #1a1a2e;
            color: #e0e0e0;
        }
        .container {
            max-width: 1400px;
            margin: 0 auto;
            border-radius: 8px;
            box-shadow: 0 2px 15px rgba(0,0,0,0.1);
            overflow: hidden;
            margin-bottom: 30px;
        }
        body.light .container {
            background: #fff;
        }
        body.dark .container {
            background: #162447;
        }
        .header {
            padding: 20px 30px;
            border-bottom: 1px solid #eee;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        body.light .header {
            background: #2c3e50;
            color: #fff;
        }
        body.dark .header {
            background: #0f3460;
            color: #fff;
        }
        .header h1 {
            font-size: 24px;
            font-weight: 600;
            margin-bottom: 5px;
        }
        .header .subtitle {
            font-size: 14px;
            opacity: 0.8;
        }
        .theme-switch {
            background: transparent;
            border: 1px solid rgba(255,255,255,0.3);
            color: #fff;
            padding: 6px 12px;
            border-radius: 20px;
            cursor: pointer;
            font-size: 14px;
        }
        .theme-switch:hover {
            background: rgba(255,255,255,0.1);
        }
        .content {
            padding: 30px;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 25px;
        }
        .card {
            border-radius: 6px;
            padding: 20px;
            border: 1px solid #eee;
            position: relative;
            overflow: hidden;
        }
        body.light .card {
            background: #f9fafb;
            border-color: #e0e0e0;
        }
        body.dark .card {
            background: #1e2a5a;
            border-color: #2d3a6c;
        }
        .card h2 {
            font-size: 18px;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 1px solid #eee;
            display: flex;
            align-items: center;
        }
        body.light .card h2 {
            color: #2c3e50;
            border-bottom-color: #e0e0e0;
        }
        body.dark .card h2 {
            color: #e0e0e0;
            border-bottom-color: #2d3a6c;
        }
        .card h2::before {
            content: '•';
            margin-right: 8px;
            font-size: 20px;
        }
        body.light .card h2::before {
            color: #3498db;
        }
        body.dark .card h2::before {
            color: #4cc9f0;
        }
        .card h3 {
            font-size: 15px;
            margin: 15px 0 10px;
            padding-left: 5px;
            border-left: 3px solid #3498db;
        }
        body.light .card h3 {
            color: #34495e;
        }
        body.dark .card h3 {
            color: #f1f1f1;
            border-left-color: #4cc9f0;
        }
        .info-list {
            list-style: none;
        }
        .info-list li {
            padding: 7px 0;
            border-bottom: 1px solid #f0f0f0;
            display: flex;
            flex-wrap: wrap;
        }
        body.dark .info-list li {
            border-bottom-color: #2d3a6c;
        }
        .info-list li:last-child {
            border-bottom: none;
        }
        .label {
            flex: 0 0 45%;
            font-weight: 500;
        }
        body.light .label {
            color: #555;
        }
        body.dark .label {
            color: #b0b0b0;
        }
        .value {
            flex: 0 0 55%;
            word-break: break-all;
        }
        body.light .value {
            color: #333;
        }
        body.dark .value {
            color: #e0e0e0;
        }
        .value .sub-info {
            font-size: 13px;
            margin-left: 10px;
        }
        body.light .value .sub-info {
            color: #7f8c8d;
        }
        body.dark .value .sub-info {
            color: #a0a0a0;
        }
        .progress-bar {
            height: 8px;
            background: #e0e0e0;
            border-radius: 4px;
            margin-top: 5px;
            overflow: hidden;
        }
        body.dark .progress-bar {
            background: #2d3a6c;
        }
        .progress-fill {
            height: 100%;
            border-radius: 4px;
            transition: width 0.5s ease;
        }
        .progress-low {
            background: #4caf50;
        }
        .progress-medium {
            background: #ffc107;
        }
        .progress-high {
            background: #f44336;
        }
        .extension-list {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-top: 10px;
        }
        .extension-tag {
            padding: 4px 10px;
            border-radius: 15px;
            font-size: 13px;
        }
        .extension-tag.core { background: #e8f5e9; color: #2e7d32; }
        .extension-tag.db { background: #fff3e0; color: #e65100; }
        .extension-tag.net { background: #f3e5f5; color: #7b1fa2; }
        .extension-tag.file { background: #e0f2f1; color: #00695c; }
        .extension-tag.crypto { background: #ffebee; color: #c62828; }
        .extension-tag.other { background: #f5f5f5; color: #616161; }
        body.dark .extension-tag.core { background: #2e7d3233; color: #81c784; }
        body.dark .extension-tag.db { background: #e6510033; color: #ffb74d; }
        body.dark .extension-tag.net { background: #7b1fa233; color: #ba68c8; }
        body.dark .extension-tag.file { background: #00695c33; color: #4db6ac; }
        body.dark .extension-tag.crypto { background: #c6282833; color: #ef5350; }
        body.dark .extension-tag.other { background: #61616133; color: #b0b0b0; }
        .disk-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
            font-size: 13px;
        }
        .disk-table th, .disk-table td {
            padding: 8px;
            text-align: left;
            border-bottom: 1px solid #f0f0f0;
        }
        body.dark .disk-table th, body.dark .disk-table td {
            border-bottom-color: #2d3a6c;
        }
        .disk-table th {
            font-weight: 600;
        }
        body.light .disk-table th {
            background: #f5f5f5;
            color: #555;
        }
        body.dark .disk-table th {
            background: #2d3a6c;
            color: #e0e0e0;
        }
        .disk-table tr:last-child td {
            border-bottom: none;
        }
        .status-badge {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 500;
        }
        .status-badge.success {
            background: #e8f5e9;
            color: #2e7d32;
        }
        .status-badge.error {
            background: #ffebee;
            color: #c62828;
        }
        .status-badge.limit {
            background: #fff3e0;
            color: #e65100;
        }
        body.dark .status-badge.success {
            background: #2e7d3233;
            color: #81c784;
        }
        body.dark .status-badge.error {
            background: #c6282833;
            color: #ef5350;
        }
        body.dark .status-badge.limit {
            background: #e6510033;
            color: #ffb74d;
        }
        .quote-card {
            padding: 15px;
            border-radius: 6px;
            margin-top: 15px;
            display: flex;
            align-items: center;
        }
        body.light .quote-card {
            background: #e3f2fd;
            border: 1px solid #bbdefb;
        }
        body.dark .quote-card {
            background: #2d3a6c;
            border: 1px solid #4cc9f0;
        }
        .quote-icon {
            font-size: 24px;
            margin-right: 10px;
            opacity: 0.7;
        }
        body.light .quote-icon {
            color: #1976d2;
        }
        body.dark .quote-icon {
            color: #4cc9f0;
        }
        .quote-text {
            font-style: italic;
            font-size: 14px;
        }
        .speed-test {
            margin-top: 15px;
            padding: 10px;
            border-radius: 4px;
            font-size: 14px;
        }
        body.light .speed-test {
            background: #f5f5f5;
        }
        body.dark .speed-test {
            background: #2d3a6c;
        }
        .refresh-btn {
            background: transparent;
            border: none;
            color: #3498db;
            cursor: pointer;
            font-size: 14px;
            margin-left: 10px;
        }
        body.dark .refresh-btn {
            color: #4cc9f0;
        }
        .footer {
            text-align: center;
            padding: 15px;
            font-size: 13px;
        }
        body.light .footer {
            color: #777;
        }
        body.dark .footer {
            color: #a0a0a0;
        }
        .limit-note {
            margin-top: 10px;
            padding: 8px;
            border-radius: 4px;
            font-size: 12px;
            display: flex;
            align-items: center;
        }
        body.light .limit-note {
            background: #fff3e0;
            color: #e65100;
        }
        body.dark .limit-note {
            background: #e6510033;
            color: #ffb74d;
        }
        .limit-note::before {
            content: 'ℹ️';
            margin-right: 6px;
        }
        @media (max-width: 768px) {
            .content {
                grid-template-columns: 1fr;
                padding: 20px;
            }
            .label, .value {
                flex: 100%;
            }
            .header {
                padding: 15px 20px;
                flex-direction: column;
                align-items: flex-start;
                gap: 10px;
            }
            .header h1 {
                font-size: 20px;
            }
            .disk-table th, .disk-table td {
                padding: 6px;
                font-size: 12px;
            }
        }
    </style>
</head>
<body class="<?php echo $theme; ?>">
    <div class="container">
        <div class="header">
            <div>
                <h1>服务器趣味信息面板（虚拟主机适配版）</h1>
                <div class="subtitle">更新时间: <?php echo date('Y-m-d H:i:s'); ?> | PHP版本: <?php echo PHP_VERSION; ?></div>
            </div>
            <button class="theme-switch" onclick="window.location.href='?theme=<?php echo $theme === 'dark' ? 'light' : 'dark'; ?>'">
                <?php echo $theme === 'dark' ? '切换亮色模式' : '切换暗色模式'; ?>
            </button>
        </div>
        <div class="content">
            <!-- 服务器系统信息 -->
            <div class="card">
                <h2>服务器系统信息</h2>
                <?php foreach ($serverInfo['系统信息'] as $key => $value): ?>
                    <?php if (is_array($value) && isset($value['value']) && isset($value['percent'])): ?>
                        <li class="info-list">
                            <span class="label"><?php echo $key; ?>:</span>
                            <span class="value"><?php echo $value['value']; ?></span>
                            <div class="progress-bar" style="width: 100%;">
                                <div class="progress-fill <?php 
                                    echo $value['percent'] < 50 ? 'progress-low' : 
                                         ($value['percent'] < 80 ? 'progress-medium' : 'progress-high');
                                ?>" style="width: <?php echo $value['percent']; ?>%"></div>
                            </div>
                        </li>
                    <?php elseif (is_array($value)): ?>
                        <h3><?php echo $key; ?></h3>
                        <ul class="info-list">
                            <?php foreach ($value as $k => $v): ?>
                                <li>
                                    <span class="label"><?php echo $k; ?>:</span>
                                    <?php if (is_array($v) && isset($v['value']) && isset($v['percent'])): ?>
                                        <span class="value"><?php echo $v['value']; ?></span>
                                        <div class="progress-bar" style="width: 100%;">
                                            <div class="progress-fill <?php 
                                                echo $v['percent'] < 50 ? 'progress-low' : 
                                                     ($v['percent'] < 80 ? 'progress-medium' : 'progress-high');
                                            ?>" style="width: <?php echo $v['percent']; ?>%"></div>
                                        </div>
                                    <?php else: ?>
                                        <span class="value"><?php 
                                            if (strpos($v, '受环境限制') !== false) {
                                                echo '<span class="status-badge limit">' . $v . '</span>';
                                            } else {
                                                echo is_array($v) ? json_encode($v, JSON_UNESCAPED_UNICODE) : $v;
                                            }
                                        ?></span>
                                    <?php endif; ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php else: ?>
                        <ul class="info-list">
                            <li>
                                <span class="label"><?php echo $key; ?>:</span>
                                <span class="value"><?php 
                                    if (strpos($value, '受环境限制') !== false) {
                                        echo '<span class="status-badge limit">' . $value . '</span>';
                                    } else {
                                        echo $value;
                                    }
                                ?></span>
                            </li>
                        </ul>
                    <?php endif; ?>
                <?php endforeach; ?>
                
                <!-- 虚拟主机限制说明 -->
                <div class="limit-note">
                    虚拟主机环境限制：部分系统信息需要服务器根权限，受open_basedir/禁用函数限制无法获取
                </div>
                
                <!-- 随机名言 -->
                <div class="quote-card">
                    <span class="quote-icon">💡</span>
                    <span class="quote-text"><?php echo $randomQuote; ?></span>
                </div>
            </div>

            <!-- 磁盘信息 -->
            <div class="card">
                <h2>磁盘空间信息</h2>
                <?php if (is_array($diskInfo)): ?>
                    <table class="disk-table">
                        <thead>
                            <tr>
                                <th>设备</th>
                                <th>大小</th>
                                <th>已用</th>
                                <th>使用率</th>
                                <th>挂载点</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($diskInfo as $disk): ?>
                                <tr>
                                    <td><?php echo $disk['设备']; ?></td>
                                    <td><?php echo $disk['大小']; ?></td>
                                    <td><?php echo $disk['已用']; ?></td>
                                    <td>
                                        <?php echo $disk['使用率']['value']; ?>
                                        <div class="progress-bar">
                                            <div class="progress-fill <?php 
                                                echo $disk['使用率']['percent'] < 50 ? 'progress-low' : 
                                                     ($disk['使用率']['percent'] < 80 ? 'progress-medium' : 'progress-high');
                                            ?>" style="width: <?php echo $disk['使用率']['percent']; ?>%"></div>
                                        </div>
                                    </td>
                                    <td><?php echo $disk['挂载点']; ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <ul class="info-list">
                        <li>
                            <span class="value"><span class="status-badge limit"><?php echo $diskInfo; ?></span></span>
                        </li>
                    </ul>
                <?php endif; ?>
                
                <!-- 网络测速 -->
                <div class="speed-test" id="speedTest">
                    网络测速: <span id="speedResult">测试中...</span>
                    <button class="refresh-btn" onclick="refreshSpeedTest()">🔄 重新测试</button>
                </div>
            </div>

            <!-- 网络信息 -->
            <div class="card">
                <h2>网络信息</h2>
                <ul class="info-list">
                    <?php foreach ($networkInfo as $key => $value): ?>
                        <?php if (is_array($value)): ?>
                            <li>
                                <span class="label"><?php echo $key; ?>:</span>
                                <span class="value">
                                    <?php foreach ($value as $iface => $ifinfo): ?>
                                        <div><?php echo $iface; ?>: 
                                            <?php foreach ($ifinfo as $k => $v): ?>
                                                <?php echo $k . ':' . $v . ' '; ?>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endforeach; ?>
                                </span>
                            </li>
                        <?php else: ?>
                            <li>
                                <span class="label"><?php echo $key; ?>:</span>
                                <span class="value"><?php 
                                    if (strpos($value, '受环境限制') !== false) {
                                        echo '<span class="status-badge limit">' . $value . '</span>';
                                    } else {
                                        echo $value;
                                    }
                                ?></span>
                            </li>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </ul>
                
                <h3>客户端信息</h3>
                <ul class="info-list">
                    <li>
                        <span class="label">浏览器:</span>
                        <span class="value"><?php echo $_SERVER['HTTP_USER_AGENT'] ?? '未知'; ?></span>
                    </li>
                    <li>
                        <span class="label">语言偏好:</span>
                        <span class="value"><?php echo $_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '未知'; ?></span>
                    </li>
                    <li>
                        <span class="label">访问IP:</span>
                        <span class="value"><?php echo $networkInfo['客户端IP']; ?></span>
                    </li>
                </ul>
            </div>

            <!-- PHP核心配置 -->
            <div class="card">
                <h2>PHP核心配置</h2>
                <?php foreach ($phpConfig['核心信息'] as $key => $value): ?>
                    <ul class="info-list">
                        <li>
                            <span class="label"><?php echo $key; ?>:</span>
                            <span class="value"><?php echo $value; ?></span>
                        </li>
                    </ul>
                <?php endforeach; ?>
                <h3>资源限制</h3>
                <ul class="info-list">
                    <?php foreach ($phpConfig['资源限制'] as $key => $value): ?>
                        <li>
                            <span class="label"><?php echo $key; ?>:</span>
                            <span class="value"><?php echo $value; ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <h3>环境限制</h3>
                <ul class="info-list">
                    <?php foreach (['open_basedir限制', '禁用函数数量'] as $key): ?>
                        <li>
                            <span class="label"><?php echo $key; ?>:</span>
                            <span class="value"><?php echo $phpConfig['环境配置'][$key]; ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>

            <!-- 数据库扩展 -->
            <div class="card">
                <h2>数据库与缓存扩展</h2>
                <ul class="info-list">
                    <?php foreach ($dbExtensions as $key => $value): ?>
                        <li>
                            <span class="label"><?php echo $key; ?>:</span>
                            <span class="value">
                                <span class="status-badge <?php echo $value === '已安装' ? 'success' : 'error'; ?>">
                                    <?php echo $value; ?>
                                </span>
                            </span>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <h3>性能优化</h3>
                <ul class="info-list">
                    <?php foreach ($phpConfig['性能优化'] as $key => $value): ?>
                        <li>
                            <span class="label"><?php echo $key; ?>:</span>
                            <span class="value"><?php echo $value; ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>

            <!-- 已加载扩展（分类） -->
            <div class="card">
                <h2>已加载扩展 (<?php echo count($extensions); ?>个)</h2>
                <?php foreach ($extensionCategories as $category => $exts): ?>
                    <?php if (!empty($exts)): ?>
                        <h3><?php echo $category; ?> (<?php echo count($exts); ?>个)</h3>
                        <div class="extension-list">
                            <?php foreach ($exts as $ext): ?>
                                <?php 
                                $class = 'other';
                                switch ($category) {
                                    case '核心扩展': $class = 'core'; break;
                                    case '数据库扩展': $class = 'db'; break;
                                    case '网络扩展': $class = 'net'; break;
                                    case '文件系统扩展': $class = 'file'; break;
                                    case '加密扩展': $class = 'crypto'; break;
                                }
                                ?>
                                <span class="extension-tag <?php echo $class; ?>">
                                    <?php echo $ext; ?>
                                    <span class="sub-info">v<?php echo phpversion($ext); ?></span>
                                </span>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>

            <!-- 趣味工具 -->
            <div class="card">
                <h2>趣味小工具</h2>
                <h3>时区转换</h3>
                <ul class="info-list">
                    <li>
                        <span class="label">服务器时间:</span>
                        <span class="value"><?php echo date('Y-m-d H:i:s'); ?></span>
                    </li>
                    <li>
                        <span class="label">UTC时间:</span>
                        <span class="value"><?php echo gmdate('Y-m-d H:i:s'); ?></span>
                    </li>
                    <li>
                        <span class="label">Unix时间戳:</span>
                        <span class="value"><?php echo time(); ?></span>
                    </li>
                </ul>
                
                <h3>PHP版本对比</h3>
                <ul class="info-list">
                    <li>
                        <span class="label">当前版本:</span>
                        <span class="value"><?php echo PHP_VERSION; ?> <?php 
                            $latestStable = '7.4.33'; // PHP 7.x最新稳定版
                            if (version_compare(PHP_VERSION, $latestStable, '<')) {
                                echo '⚠️  可升级到 ' . $latestStable;
                            } else {
                                echo '✅ 最新稳定版';
                            }
                        ?></span>
                    </li>
                </ul>
                
                <h3>服务器趣事</h3>
                <ul class="info-list">
                    <li>
                        <span class="label">扩展数量排名:</span>
                        <span class="value"><?php 
                            $extCount = count($extensions);
                            if ($extCount < 20) echo '精简版 📦';
                            elseif ($extCount < 50) echo '标准版 📱';
                            else echo '完整版 🚀';
                        ?></span>
                    </li>
                    <li>
                        <span class="label">运行时长评级:</span>
                        <span class="value"><?php 
                            $uptime = getServerUptime();
                            if (strpos($uptime, '天') !== false) {
                                $days = (int)$uptime;
                                if ($days > 30) echo '稳定运行 💎';
                                elseif ($days > 7) echo '良好运行 ✨';
                                else echo '正常运行 🌟';
                            } elseif (strpos($uptime, '受环境限制') === false) {
                                echo '刚启动 🚀';
                            } else {
                                echo '无法评估 📊';
                            }
                        ?></span>
                    </li>
                    <li>
                        <span class="label">虚拟主机评分:</span>
                        <span class="value"><?php 
                            $score = 100;
                            // 根据限制扣分
                            if (ini_get('open_basedir')) $score -= 20;
                            if (strpos(ini_get('disable_functions'), 'exec') !== false) $score -= 15;
                            if (!extension_loaded('curl')) $score -= 10;
                            
                            if ($score >= 80) echo '优秀 🎉 (' . $score . '分)';
                            elseif ($score >= 60) echo '良好 ✨ (' . $score . '分)';
                            else echo '一般 ⚠️ (' . $score . '分)';
                        ?></span>
                    </li>
                </ul>
            </div>
        </div>
    </div>
    
    <div class="footer">
        服务器信息面板（虚拟主机适配版） | 最后更新: <?php echo date('Y-m-d H:i:s'); ?> | 支持亮色/暗色模式切换
    </div>

    <script>
        // 网络测速
        function refreshSpeedTest() {
            const speedResult = document.getElementById('speedResult');
            speedResult.textContent = '测试中...';
            
            // 异步测速
            fetch('?speedTest=1')
                .then(response => response.text())
                .then(data => {
                    speedResult.textContent = data;
                })
                .catch(error => {
                    speedResult.textContent = '测试失败 ⚠️';
                });
        }
        
        // 页面加载完成后执行测速
        window.onload = function() {
            // 前端异步测速
            refreshSpeedTest();
        };
    </script>
</body>
</html>