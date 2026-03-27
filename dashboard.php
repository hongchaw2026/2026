<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header('Location: index.php');
    exit;
}

$db = getDb();

// 统计数据
$stats = [];

// 房间总数
$stats['total_rooms'] = $db->query("SELECT COUNT(*) FROM rooms")->fetchColumn();
// 已出租
$stats['occupied_rooms'] = $db->query("SELECT COUNT(*) FROM rooms WHERE status = 'occupied'")->fetchColumn();
// 空置
$stats['vacant_rooms'] = $stats['total_rooms'] - $stats['occupied_rooms'];
// 租客总数
$stats['total_tenants'] = $db->query("SELECT COUNT(*) FROM tenants")->fetchColumn();
// 本月收款
$stats['month_income'] = $db->query("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE strftime('%Y-%m', payment_date) = strftime('%Y-%m', 'now')")->fetchColumn();

// 待收房租（超过 7 天未交）
$stats['overdue'] = $db->query("
    SELECT COUNT(*) FROM rooms r
    WHERE r.status = 'occupied'
    AND NOT EXISTS (
        SELECT 1 FROM payments p 
        WHERE p.room_id = r.id 
        AND strftime('%Y-%m', p.payment_date) = strftime('%Y-%m', 'now')
    )
")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>仪表盘 - <?php echo $CONFIG['app_name']; ?></title>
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
        .stat-card {
            background: white;
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
        }
        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
        }
        .main-content { padding: 30px; }
        @media (max-width: 768px) {
            .sidebar { min-height: auto; }
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- 侧边栏 -->
            <div class="col-md-2 sidebar py-3">
                <h4 class="text-center mb-4">🏠 租房管理</h4>
                <nav>
                    <a href="dashboard.php" class="active"><i class="fas fa-home me-2"></i> 仪表盘</a>
                    <a href="rooms.php"><i class="fas fa-door-open me-2"></i> 房间管理</a>
                    <a href="tenants.php"><i class="fas fa-users me-2"></i> 租客管理</a>
                    <a href="meter-reading.php"><i class="fas fa-tachometer-alt me-2"></i> 抄表录入</a>
                    <a href="payments.php"><i class="fas fa-yen-sign me-2"></i> 收款记录</a>
                    <a href="reports.php"><i class="fas fa-chart-line me-2"></i> 统计报表</a>
                    <a href="logout.php" class="mt-4"><i class="fas fa-sign-out-alt me-2"></i> 退出登录</a>
                </nav>
            </div>
            
            <!-- 主内容 -->
            <div class="col-md-10 main-content">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2>📊 仪表盘</h2>
                    <span class="text-muted"><?php echo date('Y 年 m 月 d 日'); ?></span>
                </div>
                
                <!-- 统计卡片 -->
                <div class="row g-3 mb-4">
                    <div class="col-md-2 col-6">
                        <div class="stat-card">
                            <div class="d-flex align-items-center">
                                <div class="stat-icon bg-primary bg-opacity-10 text-primary me-3">
                                    <i class="fas fa-home"></i>
                                </div>
                                <div>
                                    <div class="text-muted small">总房间</div>
                                    <div class="fs-4 fw-bold"><?php echo $stats['total_rooms']; ?></div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2 col-6">
                        <div class="stat-card">
                            <div class="d-flex align-items-center">
                                <div class="stat-icon bg-success bg-opacity-10 text-success me-3">
                                    <i class="fas fa-check-circle"></i>
                                </div>
                                <div>
                                    <div class="text-muted small">已出租</div>
                                    <div class="fs-4 fw-bold"><?php echo $stats['occupied_rooms']; ?></div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2 col-6">
                        <div class="stat-card">
                            <div class="d-flex align-items-center">
                                <div class="stat-icon bg-warning bg-opacity-10 text-warning me-3">
                                    <i class="fas fa-door-open"></i>
                                </div>
                                <div>
                                    <div class="text-muted small">空置</div>
                                    <div class="fs-4 fw-bold"><?php echo $stats['vacant_rooms']; ?></div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2 col-6">
                        <div class="stat-card">
                            <div class="d-flex align-items-center">
                                <div class="stat-icon bg-info bg-opacity-10 text-info me-3">
                                    <i class="fas fa-users"></i>
                                </div>
                                <div>
                                    <div class="text-muted small">租客数</div>
                                    <div class="fs-4 fw-bold"><?php echo $stats['total_tenants']; ?></div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2 col-6">
                        <div class="stat-card">
                            <div class="d-flex align-items-center">
                                <div class="stat-icon bg-success bg-opacity-10 text-success me-3">
                                    <i class="fas fa-yen-sign"></i>
                                </div>
                                <div>
                                    <div class="text-muted small">本月收入</div>
                                    <div class="fs-5 fw-bold">¥<?php echo number_format($stats['month_income'], 0); ?></div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2 col-6">
                        <div class="stat-card">
                            <div class="d-flex align-items-center">
                                <div class="stat-icon bg-danger bg-opacity-10 text-danger me-3">
                                    <i class="fas fa-exclamation-triangle"></i>
                                </div>
                                <div>
                                    <div class="text-muted small">待收租</div>
                                    <div class="fs-4 fw-bold"><?php echo $stats['overdue']; ?></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- 快捷操作 -->
                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="card shadow-sm">
                            <div class="card-header bg-white">
                                <h5 class="mb-0">📝 快捷操作</h5>
                            </div>
                            <div class="card-body">
                                <div class="d-grid gap-2">
                                    <a href="tenants.php?action=add" class="btn btn-outline-primary">
                                        <i class="fas fa-user-plus me-2"></i> 新增租客
                                    </a>
                                    <a href="rooms.php?action=add" class="btn btn-outline-success">
                                        <i class="fas fa-plus me-2"></i> 新增房间
                                    </a>
                                    <a href="meter-reading.php" class="btn btn-outline-info">
                                        <i class="fas fa-tachometer-alt me-2"></i> 录入抄表
                                    </a>
                                    <a href="payments.php?action=add" class="btn btn-outline-warning">
                                        <i class="fas fa-money-bill me-2"></i> 登记收款
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-6">
                        <div class="card shadow-sm">
                            <div class="card-header bg-white">
                                <h5 class="mb-0">🔔 最近动态</h5>
                            </div>
                            <div class="card-body">
                                <?php
                                $recent = $db->query("
                                    SELECT 'payment' as type, amount, payment_date, note 
                                    FROM payments ORDER BY payment_date DESC LIMIT 5
                                ")->fetchAll(PDO::FETCH_ASSOC);
                                
                                if (empty($recent)) {
                                    echo '<p class="text-muted mb-0">暂无记录</p>';
                                } else {
                                    foreach ($recent as $r) {
                                        echo '<div class="d-flex justify-content-between py-2 border-bottom">';
                                        echo '<span>💰 收款 ' . htmlspecialchars($r['note'] ?? '') . '</span>';
                                        echo '<span class="text-success">+¥' . number_format($r['amount'], 2) . '</span>';
                                        echo '</div>';
                                    }
                                }
                                ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.bootcdn.net/ajax/libs/twitter-bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
</body>
</html>
