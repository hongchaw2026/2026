<?php
/**
 * OCR 测试页面
 * 测试百度身份证识别是否正常工作
 */
require_once 'config.php';

$result = null;
$error = null;

// 处理图片上传
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['id_card'])) {
    $file = $_FILES['id_card'];
    
    if ($file['error'] === UPLOAD_ERR_OK) {
        // 检查文件大小（最大 5MB）
        if ($file['size'] > 5 * 1024 * 1024) {
            $error = '图片太大，请上传 5MB 以内的图片';
        } else {
            // 读取图片并转 Base64
            $imageData = file_get_contents($file['tmp_name']);
            $base64 = base64_encode($imageData);
            
            // 调用 OCR 识别
            $ocrResult = recognizeIdCard($base64);
            
            if (isset($ocrResult['success']) && $ocrResult['success']) {
                $result = $ocrResult;
            } else {
                $error = $ocrResult['error'] ?? '识别失败';
            }
        }
    } else {
        $error = '文件上传失败，错误码：' . $file['error'];
    }
}

// 检查 OCR 配置
$ocrConfigured = !empty($CONFIG['ocr_api_key']) && !empty($CONFIG['ocr_secret_key']);
$token = getBaiduOcrToken();
$tokenValid = $token !== null;
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>OCR 测试 - 房屋租赁管理系统</title>
    <link href="https://cdn.bootcdn.net/ajax/libs/twitter-bootstrap/5.3.0/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.bootcdn.net/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        body { 
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 40px 20px;
        }
        .test-card {
            background: white;
            border-radius: 15px;
            padding: 40px;
            max-width: 700px;
            margin: 0 auto;
            box-shadow: 0 10px 40px rgba(0,0,0,0.3);
        }
        .status-badge {
            display: inline-block;
            padding: 6px 15px;
            border-radius: 20px;
            font-weight: bold;
        }
        .status-ok { background: #d4edda; color: #155724; }
        .status-error { background: #f8d7da; color: #721c24; }
        .result-box {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            margin-top: 20px;
        }
        .result-item {
            display: flex;
            padding: 10px 0;
            border-bottom: 1px solid #dee2e6;
        }
        .result-item:last-child {
            border-bottom: none;
        }
        .result-label {
            width: 100px;
            font-weight: bold;
            color: #6c757d;
        }
        .result-value {
            flex: 1;
            color: #212529;
        }
        .preview-image {
            max-width: 100%;
            max-height: 300px;
            border-radius: 10px;
            margin: 15px 0;
        }
    </style>
</head>
<body>
    <div class="test-card">
        <div class="text-center mb-4">
            <h2>🧪 OCR 身份证识别测试</h2>
            <p class="text-muted">测试百度 OCR API 是否正常工作</p>
        </div>
        
        <!-- 配置状态 -->
        <div class="mb-4">
            <h5>🔧 配置状态</h5>
            <div class="mb-2">
                <span class="status-label">API Key:</span>
                <span class="status-badge <?php echo $ocrConfigured ? 'status-ok' : 'status-error'; ?>">
                    <?php echo $ocrConfigured ? '✅ 已配置' : '❌ 未配置'; ?>
                </span>
            </div>
            <div class="mb-2">
                <span class="status-label">Access Token:</span>
                <span class="status-badge <?php echo $tokenValid ? 'status-ok' : 'status-error'; ?>">
                    <?php echo $tokenValid ? '✅ 获取成功' : '❌ 获取失败'; ?>
                </span>
            </div>
            <?php if ($ocrConfigured): ?>
                <div class="text-muted small">
                    API Key: <?php echo substr($CONFIG['ocr_api_key'], 0, 6); ?>...***
                </div>
            <?php endif; ?>
        </div>
        
        <!-- 上传测试 -->
        <div class="mb-4">
            <h5>📸 上传身份证测试</h5>
            
            <?php if ($error): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" enctype="multipart/form-data">
                <div class="mb-3">
                    <label class="form-label">选择身份证正面照片</label>
                    <input type="file" name="id_card" class="form-control" accept="image/*" required>
                    <small class="text-muted">支持 JPG、PNG 格式，最大 5MB</small>
                </div>
                
                <button type="submit" class="btn btn-primary w-100">
                    <i class="fas fa-upload me-2"></i> 上传并识别
                </button>
            </form>
        </div>
        
        <!-- 识别结果 -->
        <?php if ($result): ?>
            <div class="result-box">
                <h5 class="text-success mb-3">
                    <i class="fas fa-check-circle me-2"></i>识别成功！
                </h5>
                
                <div class="result-item">
                    <span class="result-label">姓名</span>
                    <span class="result-value"><?php echo htmlspecialchars($result['name']); ?></span>
                </div>
                <div class="result-item">
                    <span class="result-label">性别</span>
                    <span class="result-value"><?php echo htmlspecialchars($result['gender']); ?></span>
                </div>
                <div class="result-item">
                    <span class="result-label">民族</span>
                    <span class="result-value"><?php echo htmlspecialchars($result['ethnicity']); ?></span>
                </div>
                <div class="result-item">
                    <span class="result-label">出生</span>
                    <span class="result-value"><?php echo htmlspecialchars($result['birth']); ?></span>
                </div>
                <div class="result-item">
                    <span class="result-label">身份证号</span>
                    <span class="result-value"><?php echo htmlspecialchars($result['id_card']); ?></span>
                </div>
                <div class="result-item">
                    <span class="result-label">地址</span>
                    <span class="result-value"><?php echo htmlspecialchars($result['address']); ?></span>
                </div>
            </div>
            
            <div class="text-center mt-3">
                <a href="tenants.php?action=add&prefill=<?php echo urlencode(json_encode($result)); ?>" class="btn btn-success">
                    <i class="fas fa-arrow-right me-2"></i> 前往添加租客
                </a>
            </div>
        <?php endif; ?>
        
        <!-- 测试建议 -->
        <div class="mt-4 p-3 bg-light rounded">
            <h6>💡 测试建议：</h6>
            <ul class="mb-0 small">
                <li>确保上传的是身份证<strong>正面</strong>（有照片的那面）</li>
                <li>照片要清晰，不要模糊或反光</li>
                <li>身份证四角要完整，不要裁剪</li>
                <li>光线充足，背景简单</li>
                <li>如果失败，检查 API Key 和 Secret Key 是否正确</li>
            </ul>
        </div>
        
        <div class="text-center mt-4">
            <a href="index.php" class="btn btn-outline-secondary">返回登录页</a>
            <a href="install.php" class="btn btn-outline-primary ms-2">系统检查</a>
        </div>
    </div>
    
    <script src="https://cdn.bootcdn.net/ajax/libs/twitter-bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
</body>
</html>
