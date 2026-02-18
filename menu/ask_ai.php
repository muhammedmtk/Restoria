<?php
// تفعيل عرض الأخطاء للتشخيص (احذف هذا في الإنتاج!)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type");

// دالة لتسجيل الأخطاء
function logError($message) {
    $timestamp = date('[Y-m-d H:i:s]');
    file_put_contents('debug.log', "$timestamp $message\n", FILE_APPEND | LOCK_EX);
}

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(["error" => "Method not allowed"]);
    exit;
}

try {
    logError("بدء معالجة الطلب");

    // 🛡️ فحص مفتاح API
    $apiKey = "sk-proj-your-new-api-key-here"; // ⚠️ غير هذا فوراً!
    
    if (empty($apiKey)) {
        throw new Exception("API key not configured");
    }
    
    if (strpos($apiKey, 'sk-proj-') !== 0) {
        throw new Exception("Invalid API key format");
    }
    
    logError("مفتاح API صحيح");

    // فحص الاتصال بقاعدة البيانات
    logError("محاولة الاتصال بقاعدة البيانات");
    
    $conn = new mysqli("localhost", "root", "", "restaurant_db");
    
    if ($conn->connect_error) {
        logError("فشل الاتصال بقاعدة البيانات: " . $conn->connect_error);
        throw new Exception("Database connection failed: " . $conn->connect_error);
    }
    
    logError("تم الاتصال بقاعدة البيانات بنجاح");

    // Set charset
    $conn->set_charset("utf8mb4");

    // فحص وجود الجدول
    $tableCheck = $conn->query("SHOW TABLES LIKE 'menu_items'");
    if ($tableCheck->num_rows == 0) {
        logError("الجدول menu_items غير موجود");
        throw new Exception("Table menu_items does not exist");
    }
    
    logError("الجدول menu_items موجود");

    // Fetch menu data
    $menuData = [];
    $stmt = $conn->prepare("SELECT name, price, catagory, description FROM menu_items WHERE is_available = 1 ORDER BY catagory, name LIMIT 10");
    
    if (!$stmt) {
        logError("فشل في إعداد الاستعلام: " . $conn->error);
        throw new Exception("Database query preparation failed: " . $conn->error);
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    
    $rowCount = 0;
    while ($row = $result->fetch_assoc()) {
        $menuData[] = $row;
        $rowCount++;
    }
    
    logError("تم جلب $rowCount عنصر من القائمة");
    
    $stmt->close();
    $conn->close();

    // إنشاء قائمة بسيطة للاختبار
    if (empty($menuData)) {
        $menuData = [
            ['name' => 'برجر كلاسيك', 'price' => '15', 'catagory' => 'main', 'description' => 'برجر لحم مع خضار طازجة'],
            ['name' => 'سلطة خضراء', 'price' => '8', 'catagory' => 'salads', 'description' => 'سلطة طازجة متنوعة']
        ];
        logError("استخدام قائمة تجريبية");
    }

    // Convert menu data to text
    $menuText = "قائمة الطعام المتاحة في مطعم Restoria:\n\n";
    
    $categories = [];
    foreach ($menuData as $item) {
        $categories[$item['catagory']][] = $item;
    }
    
    foreach ($categories as $category => $items) {
        $categoryName = ucfirst(str_replace('_', ' ', $category));
        $menuText .= "=== $categoryName ===\n";
        foreach ($items as $item) {
            $menuText .= "• {$item['name']}: {$item['description']} - السعر: {$item['price']} دولار\n";
        }
        $menuText .= "\n";
    }
    
    logError("تم إنشاء نص القائمة");

    // Get user message
    $input = json_decode(file_get_contents("php://input"), true);
    
    if (json_last_error() !== JSON_ERROR_NONE) {
        logError("خطأ في JSON: " . json_last_error_msg());
        throw new Exception("Invalid JSON input: " . json_last_error_msg());
    }
    
    $userMessage = trim($input["message"] ?? "");

    if (empty($userMessage)) {
        throw new Exception("لم يتم إرسال أي رسالة");
    }
    
    logError("رسالة المستخدم: " . substr($userMessage, 0, 50) . "...");

    // Validate message length
    if (strlen($userMessage) > 500) {
        throw new Exception("الرسالة طويلة جداً. يرجى تقصيرها.");
    }

    // System prompt مبسط للاختبار
    $systemPrompt = "أنت مساعد لمطعم Restoria. اجب باللغة العربية بأسلوب مهذب عن أسئلة الطعام فقط. 

القائمة المتاحة:
$menuText

كن مفيداً ومرحباً.";

    $requestData = [
        "model" => "gpt-4o-mini",
        "messages" => [
            ["role" => "system", "content" => $systemPrompt],
            ["role" => "user", "content" => $userMessage]
        ],
        "max_tokens" => 300,
        "temperature" => 0.7
    ];

    logError("إرسال طلب إلى OpenAI API");

    // فحص الاتصال بالإنترنت أولاً
    $testUrl = "https://httpbin.org/status/200";
    $testCh = curl_init($testUrl);
    curl_setopt($testCh, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($testCh, CURLOPT_TIMEOUT, 10);
    curl_setopt($testCh, CURLOPT_NOBODY, true);
    
    $testResult = curl_exec($testCh);
    $testHttpCode = curl_getinfo($testCh, CURLINFO_HTTP_CODE);
    curl_close($testCh);
    
    if ($testHttpCode !== 200) {
        logError("مشكلة في الاتصال بالإنترنت");
        throw new Exception("مشكلة في الاتصال بالإنترنت");
    }
    
    logError("الاتصال بالإنترنت سليم");

    // Initialize cURL for OpenAI
    $ch = curl_init("https://api.openai.com/v1/chat/completions");
    
    if (!$ch) {
        logError("فشل في إنشاء cURL");
        throw new Exception("Failed to initialize cURL");
    }

    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_HTTPHEADER => [
            "Content-Type: application/json",
            "Authorization: Bearer $apiKey"
        ],
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($requestData),
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_USERAGENT => "Restoria-Restaurant/1.0",
        CURLOPT_VERBOSE => false // غير إلى true للمزيد من التفاصيل
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    $curlInfo = curl_getinfo($ch);
    
    curl_close($ch);

    logError("HTTP Code: $httpCode");
    logError("cURL Info: " . json_encode($curlInfo));

    if ($response === false) {
        logError("cURL Error: $curlError");
        throw new Exception("cURL Error: " . $curlError);
    }

    if ($httpCode !== 200) {
        logError("OpenAI Response: " . substr($response, 0, 200));
        
        $errorData = json_decode($response, true);
        if ($errorData && isset($errorData['error']['message'])) {
            $errorMessage = $errorData['error']['message'];
            logError("OpenAI Error: $errorMessage");
            
            // أخطاء شائعة ورسائلها بالعربية
            if (strpos($errorMessage, 'invalid_api_key') !== false) {
                throw new Exception("مفتاح API غير صحيح");
            } elseif (strpos($errorMessage, 'insufficient_quota') !== false) {
                throw new Exception("تم استنفاد الرصيد");
            } elseif (strpos($errorMessage, 'rate_limit_exceeded') !== false) {
                throw new Exception("تم تجاوز حد الطلبات");
            }
        }
        
        throw new Exception("OpenAI API Error (HTTP $httpCode)");
    }

    $decodedResponse = json_decode($response, true);
    
    if (json_last_error() !== JSON_ERROR_NONE) {
        logError("خطأ في فك تشفير JSON من OpenAI: " . json_last_error_msg());
        throw new Exception("Invalid JSON response from OpenAI");
    }

    if (!isset($decodedResponse['choices'][0]['message']['content'])) {
        logError("استجابة غير صحيحة من OpenAI: " . json_encode($decodedResponse));
        throw new Exception("Invalid response format from OpenAI");
    }

    logError("نجحت العملية");

    // Return the response
    echo json_encode($decodedResponse);

} catch (Exception $e) {
    logError("خطأ: " . $e->getMessage());
    
    http_response_code(500);
    echo json_encode([
        "error" => $e->getMessage(),
        "debug_info" => [
            "timestamp" => date('Y-m-d H:i:s'),
            "php_version" => PHP_VERSION,
            "curl_version" => curl_version()['version'] ?? 'unknown'
        ],
        "choices" => [
            [
                "message" => [
                    "content" => "عذراً، حدث خطأ في النظام. تفاصيل الخطأ: " . $e->getMessage()
                ]
            ]
        ]
    ]);
}
?>