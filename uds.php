<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Если OPTIONS запрос (CORS preflight)
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

$code = trim($_GET['code'] ?? $_POST['code'] ?? '');
$phone = trim($_GET['phone'] ?? $_POST['phone'] ?? '');
$firstTotal = (float)($_GET['firstTotal'] ?? $_POST['firstTotal'] ?? 0);

// ВАШИ ДАННЫЕ UDS — ОСТОРОЖНО! В продакшене храните в .env или БД
$uds_api_url = 'https://api.uds.app/api/v1/clients/search';  // ← замените на ваш URL
$uds_api_key = 'MWNlMjRmM2YtNTkzOS00ZGMzLWJmYjEtNDNlY2JmMzRmNDFi';                           // ← замените на ваш ключ

// 1 рубль = 1 балл (адаптируйте под ваш курс)
$points_per_ruble = 1;

try {
    // Формируем запрос к UDS только если есть code ИЛИ phone
    if (empty($code) && empty($phone)) {
        throw new Exception('Введите код UDS или телефон');
    }

    $client_data = null;
    
    if (!empty($code)) {
        // Запрос по коду (6 цифр)
        $curl = curl_init();
        curl_setopt_array($curl, [
            CURLOPT_URL => $uds_api_url . '?code=' . urlencode($code),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . $uds_api_key,
                'Content-Type: application/json'
            ],
            CURLOPT_TIMEOUT => 10
        ]);
        $response = curl_exec($curl);
        $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);
        
        if ($httpCode === 200) {
            $data = json_decode($response, true);
            if (isset($data['client'])) {
                $client_data = $data['client'];
            }
        }
    }
    
    if (!$client_data && !empty($phone)) {
        // Запрос по телефону (нормализуем +7XXXXXXXXXX)
        $phone_norm = preg_replace('/[^0-9]/', '', $phone);
        if (strlen($phone_norm) === 11 && substr($phone_norm, 0, 1) === '7') {
            $phone_norm = '8' . substr($phone_norm, 1);
        }
        
        $curl = curl_init();
        curl_setopt_array($curl, [
            CURLOPT_URL => $uds_api_url . '?phone=' . urlencode($phone_norm),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . $uds_api_key,
                'Content-Type: application/json'
            ],
            CURLOPT_TIMEOUT => 10
        ]);
        $response = curl_exec($curl);
        $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);
        
        if ($httpCode === 200) {
            $data = json_decode($response, true);
            if (isset($data['client'])) {
                $client_data = $data['client'];
            }
        }
    }
    
    if (!$client_data) {
        echo json_encode([
            'found' => false,
            'error' => 'Клиент не найден'
        ]);
        exit;
    }
    
    // Рассчитываем списание
    $balance = (int)$client_data['points'] ?? 0;
    $max_points = (int)$client_data['max_spend'] ?? $balance;
    $order_rubles = $firstTotal;
    $max_order_points = (int)($order_rubles * $points_per_ruble); // не больше 100% заказа
    
    $can_spend = min($balance, $max_points, $max_order_points);
    $new_total = $order_rubles - $can_spend / $points_per_ruble;
    
    // Создаем транзакцию (замените на реальный эндпоинт UDS)
    $tx_id = 'tx_' . time() . '_' . substr(md5($client_data['id']), 0, 8);
    
    echo json_encode([
        'found' => true,
        'name' => $client_data['name'] ?? 'Клиент',
        'clientId' => $client_data['id'],
        'points' => $balance,
        'maxpoints' => $max_points,
        'can_spend' => $can_spend,
        'new_total' => round($new_total, 2) * 100, // копейки для Tilda
        'tx_id' => $tx_id,
        'cashbackRate' => 5
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'found' => false,
        'error' => $e->getMessage()
    ]);
}
?>
