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

// 处理收款录入
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'add') {
        $db->prepare("
            INSERT INTO payments (room_id, tenant_id, amount, type, period, payment_date, note)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ")->execute([
            $_POST['room_id'],
            $_POST['tenant_id'],
            $_POST['amount'],
            $_POST['type'],
            $_POST['period'],
            $_POST['payment_date'],
            $_POST['note']
        ]);
        $message = '收款记录成功！';
        $messageType = 'success';
    }
    
    if ($_POST['action'] === 'delete') {
        $db->prepare("DELETE FROM payments WHERE id = ?")->execute([$_POST['id']]);
        $message = '记录已删除';
        $messageType = 'info';
    }
}

// 获取收款记录
$payments = $db->query("
    SELECT p.*, r.room_number, t.name as tenant_name
    FROM payments p
    JOIN rooms r ON p.room_id = r.id
    JOIN tenants t ON p.tenant_id = t.id
    ORDER BY p.payment_date DESC, p.created_at DESC
    LIMIT 50
")->fetchAll(PDO::FETCH_ASSOC);

// 获取已出租房间
$rooms = $db->query("
    SELECT r.*, t.id as tenant_id, t.name as tenant_name
    FROM rooms r
    JOIN tenants t ON r.tenant_id = t.id
    WHERE r.status = 'occupied'
    ORDER BY r.room_number
")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>收款记录 - <?php echo $CONFIG['app_name']; ?></title>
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
        .type-badge {
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 12px;
        }
        .type-rent { background: #d4edda; color: #155724; }
        .type-water { background: #d1ecf1; color: #0c5460; }
        .type-electricity { background: #fff3cd; color: #856404; }
        .type-other { background: #e2e3e5; color: #383d41; }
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
                    <a href="tenants.php"><i class="fas fa-users me-2"></i> 租客管理</a>
                    <a href="meter-reading.php"><i class="fas fa-tachometer-alt me-2"></i> 抄表录入</a>
                    <a href="payments.php" class="active"><i class="fas fa-yen-sign me-2"></i> 收款记录</a>
                    <a href="reports.php"><i class="fas fa-chart-line me-2"></i> 统计报表</a>
                    <a href="logout.php" class="mt-4"><i class="fas fa-sign-out-alt me-2"></i> 退出登录</a>
                </nav>
            </div>
            
            <div class="col-md-10 main-content">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2>💰 收款记录</h2>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addPaymentModal">
                        <i class="fas fa-plus me-2"></i> 登记收款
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
                                    <th>日期</th>
                                    <th>房间</th>
                                    <th>租客</th>
                                    <th>类型</th>
                                    <th>期间</th>
                                    <th>金额</th>
                                    <th>备注</th>
                                    <th>操作</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($payments as $p): ?>
                                <tr>
                                    <td><?php echo $p['payment_date']; ?></td>
                                    <td class="fw-bold"><?php echo htmlspecialchars($p['room_number']); ?></td>
                                    <td><?php echo htmlspecialchars($p['tenant_name']); ?></td>
                                    <td>
                                        <span class="type-badge type-<?php echo $p['type']; ?>">
                                            <?php
                                            $typeNames = [
                                                'rent' => '房租',
                                                'water' => '水费',
                                                'electricity' => '电费',
                                                'other' => '其他'
                                            ];
                                            echo $typeNames[$p['type']] ?? $p['type'];
                                            ?>
                                        </span>
                                    </td>
                                    <td><?php echo htmlspecialchars($p['period'] ?: '-'); ?></td>
                                    <td class="text-success fw-bold">¥<?php echo number_format($p['amount'], 2); ?></td>
                                    <td><?php echo htmlspecialchars($p['note'] ?: '-'); ?></td>
                                    <td>
                                        <form method="POST" style="display:inline;" onsubmit="return confirm('确定删除？')">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?php echo $p['id']; ?>">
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
    
    <!-- 新增收款模态框 -->
    <div class="modal fade" id="addPaymentModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">💰 登记收款</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form method="POST">
                        <input type="hidden" name="action" value="add">
                        
                        <div class="mb-3">
                            <label class="form-label">房间 *</label>
                            <select name="room_id" class="form-select" required onchange="updateTenantAndRent(this.value)">
                                <option value="">-- 选择房间 --</option>
                                <?php foreach ($rooms as $r): ?>
                                    <option value="<?php echo $r['id']; ?>" 
                                            data-tenant="<?php echo $r['tenant_id']; ?>"
                                            data-rent="<?php echo $r['rent_amount']; ?>">
                                        <?php echo htmlspecialchars($r['room_number']); ?> - <?php echo htmlspecialchars($r['tenant_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">租客</label>
                            <input type="text" class="form-control" id="tenantName" disabled>
                            <input type="hidden" name="tenant_id" id="tenantId">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">收款类型 *</label>
                            <select name="type" class="form-select" required onchange="updatePeriodHint(this.value)">
                                <option value="rent">🏠 房租</option>
                                <option value="water">💧 水费</option>
                                <option value="electricity">⚡ 电费</option>
                                <option value="other">📦 其他</option>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">期间</label>
                            <input type="text" name="period" class="form-control" id="periodInput" placeholder="如：2024 年 1 月">
                            <small class="text-muted" id="periodHint">选择房租后自动填写月份</small>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">金额（元）*</label>
                            <input type="number" step="0.01" name="amount" class="form-control" id="amountInput" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">收款日期</label>
                            <input type="date" name="payment_date" class="form-control" value="<?php echo date('Y-m-d'); ?>">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">备注</label>
                            <textarea name="note" class="form-control" rows="2"></textarea>
                        </div>
                        
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="fas fa-check me-2"></i> 确认收款
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.bootcdn.net/ajax/libs/twitter-bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
    <script>
    function updateTenantAndRent(roomId) {
        const select = document.querySelector(`select[name="room_id"]`);
        const option = select.options[select.selectedIndex];
        
        if (!roomId) {
            document.getElementById('tenantName').value = '';
            document.getElementById('tenantId').value = '';
            return;
        }
        
        const tenantId = option.dataset.tenant;
        const rent = option.dataset.rent;
        
        document.getElementById('tenantId').value = tenantId;
        document.getElementById('tenantName').value = option.text.split(' - ')[1] || '';
        
        // 如果是房租类型，自动填充金额
        if (document.querySelector('select[name="type"]').value === 'rent') {
            document.getElementById('amountInput').value = rent;
        }
    }
    
    function updatePeriodHint(type) {
        const periodInput = document.getElementById('periodInput');
        const periodHint = document.getElementById('periodHint');
        
        if (type === 'rent') {
            const now = new Date();
            const period = now.getFullYear() + '年' + (now.getMonth() + 1) + '月';
            periodInput.value = period;
            periodHint.textContent = '房租自动填写当前月份';
        } else if (type === 'water' || type === 'electricity') {
            periodHint.textContent = '填写抄表期间，如：1 月 1 日 -1 月 31 日';
        } else {
            periodHint.textContent = '';
        }
    }
    </script>
</body>
</html>
