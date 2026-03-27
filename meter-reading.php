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

// 处理抄表录入
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'add_water') {
        $db->prepare("
            INSERT INTO water_meters (room_id, previous_reading, current_reading, reading_date, price_per_unit)
            VALUES (?, ?, ?, ?, ?)
        ")->execute([
            $_POST['room_id'],
            $_POST['previous_reading'],
            $_POST['current_reading'],
            $_POST['reading_date'],
            $_POST['price_per_unit']
        ]);
        $message = '水表读数录入成功！';
        $messageType = 'success';
    }
    
    if ($_POST['action'] === 'add_electricity') {
        $db->prepare("
            INSERT INTO electricity_meters (room_id, previous_reading, current_reading, reading_date, price_per_unit)
            VALUES (?, ?, ?, ?, ?)
        ")->execute([
            $_POST['room_id'],
            $_POST['previous_reading'],
            $_POST['current_reading'],
            $_POST['reading_date'],
            $_POST['price_per_unit']
        ]);
        $message = '电表读数录入成功！';
        $messageType = 'success';
    }
}

// 获取房间列表
$rooms = $db->query("
    SELECT r.*, t.name as tenant_name 
    FROM rooms r
    LEFT JOIN tenants t ON r.tenant_id = t.id
    WHERE r.status = 'occupied'
    ORDER BY r.room_number
")->fetchAll(PDO::FETCH_ASSOC);

// 获取最新水表读数
$latestWater = $db->query("
    SELECT wm.*, r.room_number 
    FROM water_meters wm
    JOIN rooms r ON wm.room_id = r.id
    ORDER BY wm.reading_date DESC, wm.created_at DESC
    LIMIT 10
")->fetchAll(PDO::FETCH_ASSOC);

// 获取最新电表读数
$latestElectricity = $db->query("
    SELECT em.*, r.room_number 
    FROM electricity_meters em
    JOIN rooms r ON em.room_id = r.id
    ORDER BY em.reading_date DESC, em.created_at DESC
    LIMIT 10
")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>抄表录入 - <?php echo $CONFIG['app_name']; ?></title>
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
            margin-bottom: 20px;
        }
        .meter-card {
            background: white;
            border-radius: 12px;
            padding: 25px;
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
                    <a href="tenants.php"><i class="fas fa-users me-2"></i> 租客管理</a>
                    <a href="meter-reading.php" class="active"><i class="fas fa-tachometer-alt me-2"></i> 抄表录入</a>
                    <a href="payments.php"><i class="fas fa-yen-sign me-2"></i> 收款记录</a>
                    <a href="reports.php"><i class="fas fa-chart-line me-2"></i> 统计报表</a>
                    <a href="logout.php" class="mt-4"><i class="fas fa-sign-out-alt me-2"></i> 退出登录</a>
                </nav>
            </div>
            
            <div class="col-md-10 main-content">
                <h2 class="mb-4">📊 抄表录入</h2>
                
                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $messageType; ?>"><?php echo $message; ?></div>
                <?php endif; ?>
                
                <div class="row g-4 mb-4">
                    <!-- 水表录入 -->
                    <div class="col-md-6">
                        <div class="meter-card">
                            <h4 class="mb-3">💧 水表读数</h4>
                            <form method="POST">
                                <input type="hidden" name="action" value="add_water">
                                
                                <div class="mb-3">
                                    <label class="form-label">房间</label>
                                    <select name="room_id" class="form-select" required onchange="updatePreviousReading('water', this.value)">
                                        <option value="">-- 选择房间 --</option>
                                        <?php foreach ($rooms as $r): ?>
                                            <option value="<?php echo $r['id']; ?>"><?php echo htmlspecialchars($r['room_number']); ?> - <?php echo htmlspecialchars($r['tenant_name'] ?: '空置'); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">上期读数</label>
                                    <input type="number" step="0.1" name="previous_reading" class="form-control" id="waterPrevious" required>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">本期读数 *</label>
                                    <input type="number" step="0.1" name="current_reading" class="form-control" required onchange="calculateUsage('water')">
                                    <small class="text-muted">本期用量 = 本期 - 上期</small>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">单价（元/吨）</label>
                                    <input type="number" step="0.1" name="price_per_unit" class="form-control" value="3.5">
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">抄表日期</label>
                                    <input type="date" name="reading_date" class="form-control" value="<?php echo date('Y-m-d'); ?>">
                                </div>
                                
                                <div class="alert alert-info" id="waterUsage">
                                    预计水费：¥0.00
                                </div>
                                
                                <button type="submit" class="btn btn-primary w-100">
                                    <i class="fas fa-save me-2"></i> 保存水表读数
                                </button>
                            </form>
                        </div>
                    </div>
                    
                    <!-- 电表录入 -->
                    <div class="col-md-6">
                        <div class="meter-card">
                            <h4 class="mb-3">⚡ 电表读数</h4>
                            <form method="POST">
                                <input type="hidden" name="action" value="add_electricity">
                                
                                <div class="mb-3">
                                    <label class="form-label">房间</label>
                                    <select name="room_id" class="form-select" required onchange="updatePreviousReading('electricity', this.value)">
                                        <option value="">-- 选择房间 --</option>
                                        <?php foreach ($rooms as $r): ?>
                                            <option value="<?php echo $r['id']; ?>"><?php echo htmlspecialchars($r['room_number']); ?> - <?php echo htmlspecialchars($r['tenant_name'] ?: '空置'); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">上期读数</label>
                                    <input type="number" step="0.1" name="previous_reading" class="form-control" id="electricityPrevious" required>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">本期读数 *</label>
                                    <input type="number" step="0.1" name="current_reading" class="form-control" required onchange="calculateUsage('electricity')">
                                    <small class="text-muted">本期用量 = 本期 - 上期</small>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">单价（元/度）</label>
                                    <input type="number" step="0.1" name="price_per_unit" class="form-control" value="1.0">
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">抄表日期</label>
                                    <input type="date" name="reading_date" class="form-control" value="<?php echo date('Y-m-d'); ?>">
                                </div>
                                
                                <div class="alert alert-info" id="electricityUsage">
                                    预计电费：¥0.00
                                </div>
                                
                                <button type="submit" class="btn btn-warning w-100">
                                    <i class="fas fa-save me-2"></i> 保存电表读数
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
                
                <!-- 最近记录 -->
                <div class="row g-4">
                    <div class="col-md-6">
                        <div class="table-card p-3">
                            <h5 class="mb-3">💧 最近水表记录</h5>
                            <div class="table-responsive">
                                <table class="table table-sm">
                                    <thead>
                                        <tr>
                                            <th>房间</th>
                                            <th>上期</th>
                                            <th>本期</th>
                                            <th>用量</th>
                                            <th>日期</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($latestWater as $w): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($w['room_number']); ?></td>
                                            <td><?php echo $w['previous_reading']; ?></td>
                                            <td><?php echo $w['current_reading']; ?></td>
                                            <td class="text-primary"><?php echo number_format($w['current_reading'] - $w['previous_reading'], 1); ?> 吨</td>
                                            <td><?php echo $w['reading_date']; ?></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-6">
                        <div class="table-card p-3">
                            <h5 class="mb-3">⚡ 最近电表记录</h5>
                            <div class="table-responsive">
                                <table class="table table-sm">
                                    <thead>
                                        <tr>
                                            <th>房间</th>
                                            <th>上期</th>
                                            <th>本期</th>
                                            <th>用量</th>
                                            <th>日期</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($latestElectricity as $e): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($e['room_number']); ?></td>
                                            <td><?php echo $e['previous_reading']; ?></td>
                                            <td><?php echo $e['current_reading']; ?></td>
                                            <td class="text-warning"><?php echo number_format($e['current_reading'] - $e['previous_reading'], 1); ?> 度</td>
                                            <td><?php echo $e['reading_date']; ?></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.bootcdn.net/ajax/libs/twitter-bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
    <script>
    const meterData = {};
    
    // 初始化房间数据
    <?php foreach ($rooms as $r): ?>
        meterData[<?php echo $r['id']; ?>] = {
            water: { previous: 0, price: 3.5 },
            electricity: { previous: 0, price: 1.0 }
        };
    <?php endforeach; ?>
    
    function updatePreviousReading(type, roomId) {
        if (!roomId) return;
        
        // 这里应该从服务器获取最新读数，简化处理
        const prevInput = document.getElementById(type + 'Previous');
        prevInput.value = meterData[roomId][type].previous;
    }
    
    function calculateUsage(type) {
        const prev = parseFloat(document.getElementById(type + 'Previous').value) || 0;
        const current = parseFloat(event.target.value) || 0;
        const usage = current - prev;
        const price = parseFloat(document.querySelector(`input[name="price_per_unit"]`).value) || 0;
        const total = usage * price;
        
        const display = document.getElementById(type + 'Usage');
        const label = type === 'water' ? '水费' : '电费';
        const unit = type === 'water' ? '吨' : '度';
        
        display.innerHTML = `用量：${usage.toFixed(1)} ${unit} | 预计${label}：¥${total.toFixed(2)}`;
    }
    </script>
</body>
</html>
