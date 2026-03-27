<?php
/**
 * 房屋租赁管理系统 - 配置文件
 * 
 * 使用说明：
 * 1. 修改下面的数据库路径（如果需要）
 * 2. 修改管理员账号密码
 * 3. 如需使用身份证 OCR，申请百度 OCR 后填入 API Key
 */

$CONFIG = [
    // 数据库配置（SQLite，无需额外配置）
    'db_path' => __DIR__ . '/data/rental.db',
    
    // 管理员账号
    'admin_user' => 'admin',
    'admin_pass' => 'admin888',  // 登录后记得修改！
    
    // 百度 OCR API 配置（可选，用于身份证识别）
    // 申请地址：https://console.bce.baidu.com/ai/
    'ocr_api_key' => '122616159',      // 填入你的 API Key
    'ocr_secret_key' => 'dsp1rtKl4VzpjmbcO032lqC7z8drGMQW',   // 填入你的 Secret Key
    
    // 系统配置
    'app_name' => '房屋租赁管理系统',
    'currency' => '¥',
];

// 初始化数据库
function initDatabase() {
    global $CONFIG;
    
    // 确保数据目录存在
    $dataDir = dirname($CONFIG['db_path']);
    if (!file_exists($dataDir)) {
        mkdir($dataDir, 0755, true);
    }
    
    $db = new PDO('sqlite:' . $CONFIG['db_path']);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // 创建租客表
    $db->exec("
        CREATE TABLE IF NOT EXISTS tenants (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            id_card TEXT UNIQUE,
            phone TEXT,
            address TEXT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )
    ");
    
    // 创建房间表
    $db->exec("
        CREATE TABLE IF NOT EXISTS rooms (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            room_number TEXT UNIQUE NOT NULL,
            tenant_id INTEGER,
            rent_amount REAL DEFAULT 0,
            rent_day INTEGER DEFAULT 1,
            start_date DATE,
            end_date DATE,
            status TEXT DEFAULT 'vacant',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (tenant_id) REFERENCES tenants(id)
        )
    ");
    
    // 创建水表读数表
    $db->exec("
        CREATE TABLE IF NOT EXISTS water_meters (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            room_id INTEGER NOT NULL,
            previous_reading REAL DEFAULT 0,
            current_reading REAL DEFAULT 0,
            reading_date DATE DEFAULT CURRENT_DATE,
            price_per_unit REAL DEFAULT 3.5,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (room_id) REFERENCES rooms(id)
        )
    ");
    
    // 创建电表读数表
    $db->exec("
        CREATE TABLE IF NOT EXISTS electricity_meters (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            room_id INTEGER NOT NULL,
            previous_reading REAL DEFAULT 0,
            current_reading REAL DEFAULT 0,
            reading_date DATE DEFAULT CURRENT_DATE,
            price_per_unit REAL DEFAULT 1.0,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (room_id) REFERENCES rooms(id)
        )
    ");
    
    // 创建收款记录表
    $db->exec("
        CREATE TABLE IF NOT EXISTS payments (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            room_id INTEGER NOT NULL,
            tenant_id INTEGER NOT NULL,
            amount REAL NOT NULL,
            type TEXT NOT NULL,
            period TEXT,
            payment_date DATE DEFAULT CURRENT_DATE,
            note TEXT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (room_id) REFERENCES rooms(id),
            FOREIGN KEY (tenant_id) REFERENCES tenants(id)
        )
    ");
    
    return $db;
}

// 获取数据库连接
function getDb() {
    static $db = null;
    if ($db === null) {
        $db = initDatabase();
    }
    return $db;
}

// 获取百度 OCR Access Token
function getBaiduOcrToken() {
    global $CONFIG;
    
    if (empty($CONFIG['ocr_api_key']) || empty($CONFIG['ocr_secret_key'])) {
        return null;
    }
    
    $cacheFile = __DIR__ . '/data/ocr_token.cache';
    
    // 检查缓存
    if (file_exists($cacheFile)) {
        $cache = json_decode(file_get_contents($cacheFile), true);
        if ($cache && time() < $cache['expires_at']) {
            return $cache['access_token'];
        }
    }
    
    // 获取新 Token
    $url = "https://aip.baidubce.com/oauth/2.0/token?grant_type=client_credentials&client_id={$CONFIG['ocr_api_key']}&client_secret={$CONFIG['ocr_secret_key']}";
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    $response = curl_exec($ch);
    curl_close($ch);
    
    $data = json_decode($response, true);
    
    if (isset($data['access_token'])) {
        // 缓存 Token（过期时间设为 25 小时，留 1 小时余量）
        file_put_contents($cacheFile, json_encode([
            'access_token' => $data['access_token'],
            'expires_at' => time() + 90000
        ]));
        return $data['access_token'];
    }
    
    return null;
}

// 身份证 OCR 识别
function recognizeIdCard($imageBase64) {
    $token = getBaiduOcrToken();
    
    if (!$token) {
        return ['error' => 'OCR API 未配置，请手动输入信息'];
    }
    
    $url = "https://aip.baidubce.com/rest/2.0/ocr/v1/idcard?access_token={$token}";
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/x-www-form-urlencoded']);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
        'image' => $imageBase64,
        'id_card_side' => 'front'
    ]));
    
    $response = curl_exec($ch);
    curl_close($ch);
    
    $data = json_decode($response, true);
    
    if (isset($data['words_result'])) {
        return [
            'success' => true,
            'name' => $data['words_result']['姓名']['words'] ?? '',
            'id_card' => $data['words_result']['公民身份号码']['words'] ?? '',
            'address' => $data['words_result']['住址']['words'] ?? '',
            'gender' => $data['words_result']['性别']['words'] ?? '',
            'ethnicity' => $data['words_result']['民族']['words'] ?? '',
            'birth' => $data['words_result']['出生']['words'] ?? '',
        ];
    }
    
    return ['error' => $data['error_msg'] ?? '识别失败'];
}
?>
