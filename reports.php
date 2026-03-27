<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header('Location: index.php');
    exit;
}

$db = getDb();

// 获取当前年月
$year = $_GET['year'] ?? date('Y');
$month = $_GET['month'] ?? date('m');

// 月度收入统计
$monthIncome = $db->prepare("
    SELECT 
        SUM(CASE WHEN type = 'rent' THEN amount ELSE 0 END) as rent_total,
        SUM(CASE WHEN type = 'water' THEN amount ELSE 0 END) as water_total,
        SUM(CASE WHEN type = 'electricity' THEN amount ELSE 0 END) as electricity_total,
        SUM(amount) as grand_total
    FROM payments
    WHERE strftime('%Y-%m', payment_date) = ?
");
$monthIncome->execute(["{$year}-{$month}"]);
$income = $monthIncome->fetch(PDO::FETCH_ASSOC);

// 各房间收入明细
$roomIncome = $db->prepare("
    SELECT r.room_number, t.name as tenant_name,
           SUM(p.amount) as total,
           SUM(CASE WHEN p.type = 'rent' THEN p.amount ELSE 0 END) as rent,
           SUM(CASE WHEN p.type = 'water' THEN p.amount ELSE 0 END) as water,
           SUM(CASE WHEN p.type = 'electricity' THEN p.amount ELSE 0 END) as electricity
    FROM payments p
    JOIN rooms r ON p.room_id = r.id
    JOIN tenants t ON p.tenant_id = t.id
    WHERE strftime('%Y-%m', p.payment_date) = ?
    GROUP BY r.id
    ORDER BY r.room_number
");
$roomIncome->execute(["{$year}-{$month}"]);
$roomDetails = $roomIncome->fetchAll(PDO::FETCH_ASSOC);

// 年度收入趋势
$yearTrend = $db->prepare("
    SELECT strftime('%m', payment_date) as month,
           SUM(amount) as total
    FROM payments
    WHERE strftime('%Y', payment_date) = ?
    GROUP BY strftime('%m', payment_date)
    ORDER BY month
");
$yearTrend->execute([$year]);
$trend = $yearTrend->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>统计报表 - <?php echo $CONFIG['app_name']; ?></title>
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
        .stat-card {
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
                    <a href="meter-reading.php"><i class="fas fa-tachometer-alt me-2"></i> 抄表录入</a>
                    <a href="payments.php"><i class="fas fa-yen-sign me-2"></i> 收款记录</a>
                    <a href="reports.php" class="active"><i class="fas fa-chart-line me-2"></i> 统计报表</a>
                    <a href="logout.php" class="mt-4"><i class="fas fa-sign-out-alt me-2"></i> 退出登录</a>
                </nav>
            </div>
            
            <div class="col-md-10 main-content">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2>📊 统计报表</h2>
                    <div>
                        <select class="form-select d-inline-block w-auto" onchange="location.href='reports.php?year='+this.options[this.selectedIndex].value+'&month=<?php echo $month; ?>'">
                            <?php for ($y = date('Y'); $y >= date('Y') - 2; $y--): ?>
                                <option value="<?php echo $y; ?>" <?php echo $y == $year ? 'selected' : ''; ?>><?php echo $y; ?>年</option>
                            <?php endfor; ?>
                        </select>
                        <select class="form-select d-inline-block w-auto" onchange="location.href='reports.php?year=<?php echo $year; ?>&month='+this.options[this.selectedIndex].value">
                            <?php for ($m = 1; $m <= 12; $m++): ?>
                                <option value="<?php echo str_pad($m, 2, '0', STR_PAD_LEFT); ?>" <?php echo $m == $month ? 'selected' : ''; ?>><?php echo $m; ?>月</option>
                            <?php endfor; ?>
                        </select>
                    </div>
                </div>
                
                <!-- 月度收入概览 -->
                <div class="row g-3 mb-4">
                    <div class="col-md-3">
                        <div class="stat-card text-center">
                            <div class="text-muted small">房租收入</div>
                            <div class="fs-3 fw-bold text-success">¥<?php echo number_format($income['rent_total'] ?: 0, 0); ?></div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card text-center">
                            <div class="text-muted small">水费收入</div>
                            <div class="fs-3 fw-bold text-primary">¥<?php echo number_format($income['water_total'] ?: 0, 0); ?></div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card text-center">
                            <div class="text-muted small">电费收入</div>
                            <div class="fs-3 fw-bold text-warning">¥<?php echo number_format($income['electricity_total'] ?: 0, 0); ?></div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card text-center">
                            <div class="text-muted small">总收入</div>
                            <div class="fs-3 fw-bold text-danger">¥<?php echo number_format($income['grand_total'] ?: 0, 0); ?></div>
                        </div>
                    </div>
                </div>
                
                <!-- 房间收入明细 -->
                <div class="table-card p-3">
                    <h5 class="mb-3">📋 <?php echo $year; ?>年<?php echo $month; ?>月 房间收入明细</h5>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>房间</th>
                                    <th>租客</th>
                                    <th>房租</th>
                                    <th>水费</th>
                                    <th>电费</th>
                                    <th>合计</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $grandTotal = 0;
                                foreach ($roomDetails as $d): 
                                    $grandTotal += $d['total'];
                                ?>
                                <tr>
                                    <td class="fw-bold"><?php echo htmlspecialchars($d['room_number']); ?></td>
                                    <td><?php echo htmlspecialchars($d['tenant_name']); ?></td>
                                    <td class="text-success">¥<?php echo number_format($d['rent'] ?: 0, 0); ?></td>
                                    <td class="text-primary">¥<?php echo number_format($d['water'] ?: 0, 0); ?></td>
                                    <td class="text-warning">¥<?php echo number_format($d['electricity'] ?: 0, 0); ?></td>
                                    <td class="fw-bold">¥<?php echo number_format($d['total'] ?: 0, 0); ?></td>
                                </tr>
                                <?php endforeach; ?>
                                <?php if (empty($roomDetails)): ?>
                                <tr>
                                    <td colspan="6" class="text-center text-muted">本月暂无收款记录</td>
                                </tr>
                                <?php endif; ?>
                            </tbody>
                            <tfoot>
                                <tr class="table-primary">
                                    <td colspan="5" class="text-end fw-bold">总计：</td>
                                    <td class="fw-bold">¥<?php echo number_format($grandTotal, 0); ?></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
                
                <!-- 年度趋势 -->
                <div class="table-card p-3">
                    <h5 class="mb-3">📈 <?php echo $year; ?>年 收入趋势</h5>
                    <div class="table-responsive">
                        <table class="table table-bordered text-center">
                            <thead class="table-light">
                                <tr>
                                    <?php for ($m = 1; $m <= 12; $m++): ?>
                                        <th><?php echo $m; ?>月</th>
                                    <?php endfor; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <?php 
                                    $trendData = array_column($trend, 'total', 'month');
                                    for ($m = 1; $m <= 12; $m++): 
                                        $monthKey = str_pad($m, 2, '0', STR_PAD_LEFT);
                                        $value = $trendData[$monthKey] ?? 0;
                                        $barWidth = min(100, ($value / max(array_column($trend, 'total') ?: [1])) * 100);
                                    ?>
                                        <td>
                                            <div class="small"><?php echo number_format($value, 0); ?></div>
                                            <div class="progress" style="height: 4px;">
                                                <div class="progress-bar" style="width: <?php echo $barWidth; ?>%"></div>
                                            </div>
                                        </td>
                                    <?php endfor; ?>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.bootcdn.net/ajax/libs/twitter-bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
</body>
</html>
