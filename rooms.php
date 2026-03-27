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

// 处理房间操作
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'add') {
        try {
            $stmt = $db->prepare("
                INSERT INTO rooms (room_number, tenant_id, rent_amount, rent_day, start_date, end_date, status) 
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $_POST['room_number'],
                $_POST['tenant_id'] ?: null,
                $_POST['rent_amount'],
                $_POST['rent_day'],
                $_POST['start_date'] ?: null,
                $_POST['end_date'] ?: null,
                $_POST['tenant_id'] ? 'occupied' : 'vacant'
            ]);
            $message = '房间添加成功！';
            $messageType = 'success';
        } catch (Exception $e) {
            $message = '添加失败：房间号可能已存在';
            $messageType = 'danger';
        }
    }
    
    if ($_POST['action'] === 'update') {
        $db->prepare("
            UPDATE rooms SET 
                tenant_id = ?, rent_amount = ?, rent_day = ?, 
                start_date = ?, end_date = ?, status = ?
            WHERE id = ?
        ")->execute([
            $_POST['tenant_id'] ?: null,
            $_POST['rent_amount'],
            $_POST['rent_day'],
            $_POST['start_date'] ?: null,
            $_POST['end_date'] ?: null,
            $_POST['tenant_id'] ? 'occupied' : 'vacant',
            $_POST['id']
        ]);
        $message = '房间更新成功！';
        $messageType = 'success';
    }
    
    if ($_POST['action'] === 'delete') {
        $db->prepare("DELETE FROM rooms WHERE id = ?")->execute([$_POST['id']]);
        $message = '房间已删除';
        $messageType = 'info';
    }
}

// 获取房间列表（含租客信息）
$rooms = $db->query("
    SELECT r.*, t.name as tenant_name, t.phone as tenant_phone
    FROM rooms r
    LEFT JOIN tenants t ON r.tenant_id = t.id
    ORDER BY r.room_number
")->fetchAll(PDO::FETCH_ASSOC);

// 获取租客列表（用于下拉框）
$tenants = $db->query("SELECT id, name FROM tenants ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>房间管理 - <?php echo $CONFIG['app_name']; ?></title>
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
        .status-badge {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
        }
        .status-occupied { background: #d4edda; color: #155724; }
        .status-vacant { background: #fff3cd; color: #856404; }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <div class="col-md-2 sidebar py-3">
                <h4 class="text-center mb-4">🏠 租房管理</h4>
                <nav>
                    <a href="dashboard.php"><i class="fas fa-home me-2"></i> 仪表盘</a>
                    <a href="rooms.php" class="active"><i class="fas fa-door-open me-2"></i> 房间管理</a>
                    <a href="tenants.php"><i class="fas fa-users me-2"></i> 租客管理</a>
                    <a href="meter-reading.php"><i class="fas fa-tachometer-alt me-2"></i> 抄表录入</a>
                    <a href="payments.php"><i class="fas fa-yen-sign me-2"></i> 收款记录</a>
                    <a href="reports.php"><i class="fas fa-chart-line me-2"></i> 统计报表</a>
                    <a href="logout.php" class="mt-4"><i class="fas fa-sign-out-alt me-2"></i> 退出登录</a>
                </nav>
            </div>
            
            <div class="col-md-10 main-content">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2>🚪 房间管理</h2>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addRoomModal">
                        <i class="fas fa-plus me-2"></i> 新增房间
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
                                    <th>房间号</th>
                                    <th>租客</th>
                                    <th>月租金</th>
                                    <th>缴费日</th>
                                    <th>租期</th>
                                    <th>状态</th>
                                    <th>操作</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($rooms as $r): ?>
                                <tr>
                                    <td class="fw-bold"><?php echo htmlspecialchars($r['room_number']); ?></td>
                                    <td>
                                        <?php if ($r['tenant_name']): ?>
                                            <?php echo htmlspecialchars($r['tenant_name']); ?>
                                            <small class="text-muted d-block"><?php echo htmlspecialchars($r['tenant_phone']); ?></small>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>¥<?php echo number_format($r['rent_amount'], 0); ?></td>
                                    <td>每月<?php echo $r['rent_day']; ?>日</td>
                                    <td>
                                        <?php if ($r['start_date']): ?>
                                            <small><?php echo $r['start_date']; ?> 至 <?php echo $r['end_date'] ?: '长期'; ?></small>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="status-badge status-<?php echo $r['status']; ?>">
                                            <?php echo $r['status'] === 'occupied' ? '已出租' : '空置'; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <button class="btn btn-sm btn-outline-primary" onclick='editRoom(<?php echo json_encode($r); ?>)'>
                                            编辑
                                        </button>
                                        <form method="POST" style="display:inline;" onsubmit="return confirm('确定删除？')">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?php echo $r['id']; ?>">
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
    
    <!-- 新增房间模态框 -->
    <div class="modal fade" id="addRoomModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">🚪 新增房间</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form method="POST">
                        <input type="hidden" name="action" value="add">
                        
                        <div class="mb-3">
                            <label class="form-label">房间号 *</label>
                            <input type="text" name="room_number" class="form-control" required placeholder="如：101, A-201">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">租客（可选）</label>
                            <select name="tenant_id" class="form-select" id="roomTenant">
                                <option value="">-- 选择租客 --</option>
                                <?php foreach ($tenants as $t): ?>
                                    <option value="<?php echo $t['id']; ?>"><?php echo htmlspecialchars($t['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">月租金（元）*</label>
                            <input type="number" name="rent_amount" class="form-control" required value="0">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">每月缴费日</label>
                            <input type="number" name="rent_day" class="form-control" value="1" min="1" max="31">
                        </div>
                        
                        <div class="row">
                            <div class="col-6 mb-3">
                                <label class="form-label">起租日期</label>
                                <input type="date" name="start_date" class="form-control">
                            </div>
                            <div class="col-6 mb-3">
                                <label class="form-label">到期日期</label>
                                <input type="date" name="end_date" class="form-control">
                            </div>
                        </div>
                        
                        <button type="submit" class="btn btn-primary w-100">保存</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    
    <!-- 编辑房间模态框 -->
    <div class="modal fade" id="editRoomModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">✏️ 编辑房间</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form method="POST">
                        <input type="hidden" name="action" value="update">
                        <input type="hidden" name="id" id="editRoomId">
                        
                        <div class="mb-3">
                            <label class="form-label">房间号</label>
                            <input type="text" class="form-control" id="editRoomNumber" disabled>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">租客</label>
                            <select name="tenant_id" class="form-select" id="editRoomTenant">
                                <option value="">-- 选择租客 --</option>
                                <?php foreach ($tenants as $t): ?>
                                    <option value="<?php echo $t['id']; ?>"><?php echo htmlspecialchars($t['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">月租金</label>
                            <input type="number" name="rent_amount" class="form-control" id="editRentAmount">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">每月缴费日</label>
                            <input type="number" name="rent_day" class="form-control" id="editRentDay">
                        </div>
                        
                        <div class="row">
                            <div class="col-6 mb-3">
                                <label class="form-label">起租日期</label>
                                <input type="date" name="start_date" class="form-control" id="editStartDate">
                            </div>
                            <div class="col-6 mb-3">
                                <label class="form-label">到期日期</label>
                                <input type="date" name="end_date" class="form-control" id="editEndDate">
                            </div>
                        </div>
                        
                        <button type="submit" class="btn btn-primary w-100">保存</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.bootcdn.net/ajax/libs/twitter-bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
    <script>
    function editRoom(room) {
        document.getElementById('editRoomId').value = room.id;
        document.getElementById('editRoomNumber').value = room.room_number;
        document.getElementById('editRoomTenant').value = room.tenant_id || '';
        document.getElementById('editRentAmount').value = room.rent_amount;
        document.getElementById('editRentDay').value = room.rent_day;
        document.getElementById('editStartDate').value = room.start_date || '';
        document.getElementById('editEndDate').value = room.end_date || '';
        
        new bootstrap.Modal(document.getElementById('editRoomModal')).show();
    }
    </script>
</body>
</html>
