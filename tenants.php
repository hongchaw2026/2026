<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header('Location: index.php');
    exit;
}

$db = getDb();
$message = '';
$messageType = '';

// 处理新增租客
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'add') {
        try {
            $stmt = $db->prepare("
                INSERT INTO tenants (name, id_card, phone, address) 
                VALUES (?, ?, ?, ?)
            ");
            $stmt->execute([
                $_POST['name'],
                $_POST['id_card'],
                $_POST['phone'] ?? '',
                $_POST['address'] ?? ''
            ]);
            $message = '租客添加成功！';
            $messageType = 'success';
        } catch (Exception $e) {
            $message = '添加失败：' . $e->getMessage();
            $messageType = 'danger';
        }
    }
    
    // 处理删除
    if ($_POST['action'] === 'delete') {
        $db->prepare("DELETE FROM tenants WHERE id = ?")->execute([$_POST['id']]);
        $message = '租客已删除';
        $messageType = 'info';
    }
}

// 处理图片上传 OCR
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['id_card_image'])) {
    $file = $_FILES['id_card_image'];
    if ($file['error'] === UPLOAD_ERR_OK) {
        $imageData = file_get_contents($file['tmp_name']);
        $base64 = base64_encode($imageData);
        
        $ocrResult = recognizeIdCard($base64);
        
        if (isset($ocrResult['success']) && $ocrResult['success']) {
            echo json_encode(['success' => true, 'data' => $ocrResult]);
            exit;
        } else {
            echo json_encode(['success' => false, 'error' => $ocrResult['error']]);
            exit;
        }
    }
}

// 获取租客列表
$tenants = $db->query("SELECT * FROM tenants ORDER BY created_at DESC")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>租客管理 - <?php echo $CONFIG['app_name']; ?></title>
    <link href="https://cdn.bootcdn.net/ajax/libs/twitter-bootstrap/5.3.0/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.bootcdn.net/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        body { background: #f5f6fa; }
        .sidebar {
            min-height: 100vh;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        .sidebar a {
            color: rgba(255,255,255,0.8);
            text-decoration: none;
            padding: 12px 20px;
            display: block;
            border-radius: 8px;
            margin: 4px 10px;
        }
        .sidebar a:hover, .sidebar a.active {
            background: rgba(255,255,255,0.2);
            color: white;
        }
        .main-content { padding: 30px; }
        .table-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <div class="col-md-2 sidebar py-3">
                <h4 class="text-center mb-4">🏠 租房管理</h4>
                <nav>
                    <a href="dashboard.php"><i class="fas fa-home me-2"></i> 仪表盘</a>
                    <a href="rooms.php"><i class="fas fa-door-open me-2"></i> 房间管理</a>
                    <a href="tenants.php" class="active"><i class="fas fa-users me-2"></i> 租客管理</a>
                    <a href="meter-reading.php"><i class="fas fa-tachometer-alt me-2"></i> 抄表录入</a>
                    <a href="payments.php"><i class="fas fa-yen-sign me-2"></i> 收款记录</a>
                    <a href="reports.php"><i class="fas fa-chart-line me-2"></i> 统计报表</a>
                    <a href="logout.php" class="mt-4"><i class="fas fa-sign-out-alt me-2"></i> 退出登录</a>
                </nav>
            </div>
            
            <div class="col-md-10 main-content">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2>👥 租客管理</h2>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addTenantModal">
                        <i class="fas fa-plus me-2"></i> 新增租客
                    </button>
                </div>
                
                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $messageType; ?>"><?php echo $message; ?></div>
                <?php endif; ?>
                
                <div class="table-card p-3">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>姓名</th>
                                    <th>身份证号</th>
                                    <th>电话</th>
                                    <th>地址</th>
                                    <th>登记时间</th>
                                    <th>操作</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($tenants as $t): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($t['name']); ?></td>
                                    <td><?php echo htmlspecialchars($t['id_card']); ?></td>
                                    <td><?php echo htmlspecialchars($t['phone']); ?></td>
                                    <td><?php echo htmlspecialchars($t['address']); ?></td>
                                    <td><?php echo $t['created_at']; ?></td>
                                    <td>
                                        <form method="POST" style="display:inline;" onsubmit="return confirm('确定删除？')">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?php echo $t['id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-danger">删除</button>
                                        </form>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- 新增租客模态框 -->
    <div class="modal fade" id="addTenantModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">📝 新增租客</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="action" value="add">
                        
                        <div class="mb-3">
                            <label class="form-label">📸 身份证拍照（自动识别）</label>
                            <input type="file" name="id_card_image" class="form-control" accept="image/*" capture="user" id="idCardUpload" onchange="uploadForOCR()">
                            <small class="text-muted">支持手机拍照自动填写</small>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">姓名 *</label>
                            <input type="text" name="name" class="form-control" id="tenantName" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">身份证号 *</label>
                            <input type="text" name="id_card" class="form-control" id="tenantIdCard" required pattern="\d{17}[\dX]">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">电话</label>
                            <input type="tel" name="phone" class="form-control" id="tenantPhone">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">地址</label>
                            <textarea name="address" class="form-control" id="tenantAddress" rows="2"></textarea>
                        </div>
                        
                        <button type="submit" class="btn btn-primary w-100">保存</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.bootcdn.net/ajax/libs/twitter-bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
    <script>
    function uploadForOCR() {
        const fileInput = document.getElementById('idCardUpload');
        const file = fileInput.files[0];
        
        if (!file) return;
        
        const formData = new FormData();
        formData.append('id_card_image', file);
        
        fetch('tenants.php', {
            method: 'POST',
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                document.getElementById('tenantName').value = data.data.name || '';
                document.getElementById('tenantIdCard').value = data.data.id_card || '';
                document.getElementById('tenantAddress').value = data.data.address || '';
                alert('✅ 识别成功！请核对信息');
            } else {
                alert('⚠️ ' + (data.error || '识别失败，请手动输入'));
            }
        })
        .catch(err => {
            alert('⚠️ 识别失败，请手动输入');
        });
    }
    </script>
</body>
</html>
