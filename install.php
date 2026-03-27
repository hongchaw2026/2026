<?php
/**
 * 安装检查脚本
 * 访问此页面检查系统是否就绪
 */

require_once 'config.php';

$errors = [];
$warnings = [];
$success = [];

// 检查 PHP 版本
if (version_compare(PHP_VERSION, '7.0.0', '<')) {
    $errors[] = 'PHP 版本过低，需要 7.0 或以上（当前：' . PHP_VERSION . '）';
} else {
    $success[] = 'PHP 版本正常：' . PHP_VERSION;
}

// 检查 PDO SQLite 扩展
if (!extension_loaded('pdo_sqlite')) {
    $errors[] = '缺少 PDO SQLite 扩展';
} else {
    $success[] = 'PDO SQLite 扩展已启用';
}

// 检查数据目录
$dataDir = dirname($CONFIG['db_path']);
if (!file_exists($dataDir)) {
    if (!mkdir($dataDir, 0755, true)) {
        $errors[] = '无法创建数据目录：' . $dataDir;
    } else {
        $success[] = '数据目录已创建：' . $dataDir;
    }
} else {
    $success[] = '数据目录存在：' . $dataDir;
}

// 检查数据目录写入权限
if (file_exists($dataDir) && !is_writable($dataDir)) {
    $errors[] = '数据目录不可写，请设置权限为 755 或 777';
} else {
    $success[] = '数据目录可写';
}

// 尝试初始化数据库
try {
    $db = initDatabase();
    $success[] = '数据库初始化成功';
} catch (Exception $e) {
    $errors[] = '数据库初始化失败：' . $e->getMessage();
}

// 检查 OCR 配置
if (!empty($CONFIG['ocr_api_key']) && !empty($CONFIG['ocr_secret_key'])) {
    $success[] = 'OCR API 已配置';
} else {
    $warnings[] = 'OCR API 未配置（不影响基本功能，只是无法拍照识别身份证）';
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>安装检查 - 房屋租赁管理系统</title>
    <link href="https://cdn.bootcdn.net/ajax/libs/twitter-bootstrap/5.3.0/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #f5f6fa; padding: 40px 20px; }
        .check-card {
            background: white;
            border-radius: 12px;
            padding: 30px;
            max-width: 600px;
            margin: 0 auto;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
        }
    </style>
</head>
<body>
    <div class="check-card">
        <h2 class="text-center mb-4">🔧 安装检查</h2>
        
        <?php if (empty($errors)): ?>
            <div class="alert alert-success">
                <h5>✅ 系统检查通过！</h5>
                <p class="mb-0">你可以访问 <a href="index.php">index.php</a> 登录使用系统了。</p>
            </div>
        <?php else: ?>
            <div class="alert alert-danger">
                <h5>❌ 发现错误，请修复后重试</h5>
            </div>
        <?php endif; ?>
        
        <h5 class="mb-3">✅ 通过项</h5>
        <ul class="list-group mb-4">
            <?php foreach ($success as $s): ?>
                <li class="list-group-item text-success">✓ <?php echo $s; ?></li>
            <?php endforeach; ?>
        </ul>
        
        <?php if (!empty($warnings)): ?>
        <h5 class="mb-3">⚠️ 警告</h5>
        <ul class="list-group mb-4">
            <?php foreach ($warnings as $w): ?>
                <li class="list-group-item text-warning">⚠ <?php echo $w; ?></li>
            <?php endforeach; ?>
        </ul>
        <?php endif; ?>
        
        <?php if (!empty($errors)): ?>
        <h5 class="mb-3">❌ 错误</h5>
        <ul class="list-group mb-4">
            <?php foreach ($errors as $e): ?>
                <li class="list-group-item text-danger">✗ <?php echo $e; ?></li>
            <?php endforeach; ?>
        </ul>
        <?php endif; ?>
        
        <div class="text-center">
            <a href="index.php" class="btn btn-primary">前往登录页</a>
            <a href="README.md" class="btn btn-outline-secondary ms-2">查看部署说明</a>
        </div>
    </div>
</body>
</html>
