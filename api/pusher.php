<?php
// api/pusher.php
// Pusher REST trigger helper (no SDK required)
// Configure your Pusher credentials here (replace placeholders)

$pusher_config = [
    'app_id' => 'YOUR_PUSHER_APP_ID',
    'key'    => 'YOUR_PUSHER_KEY',
    'secret' => 'YOUR_PUSHER_SECRET',
    'cluster' => 'YOUR_PUSHER_CLUSTER', // e.g. mt1, eu, us2
    'useTLS' => true
];

// Trigger an event on a channel using Pusher HTTP API
function trigger_pusher_event($channels, $event, $data) {
    global $pusher_config;
    
    // If Pusher is not configured, return silently (for development)
    if ($pusher_config['app_id'] === 'YOUR_PUSHER_APP_ID') {
        error_log('Pusher not configured. Event: ' . $event);
        return ['ok' => false, 'error' => 'Pusher not configured'];
    }
    
    $app_id = $pusher_config['app_id'];
    $key = $pusher_config['key'];
    $secret = $pusher_config['secret'];
    $cluster = $pusher_config['cluster'];

    $body = json_encode([
        "name" => $event,
        "data" => json_encode($data),
        "channels" => (array)$channels
    ]);

    $path = "/apps/{$app_id}/events";
    $auth_version = '1.0';
    $auth_timestamp = time();
    $body_md5 = md5($body);
    
    $query_string = http_build_query([
        'auth_key' => $key,
        'auth_timestamp' => $auth_timestamp,
        'auth_version' => $auth_version,
        'body_md5' => $body_md5
    ]);

    // Build string to sign
    $string_to_sign = "POST\n" . $path . "\n" . $query_string;
    $signature = hash_hmac('sha256', $string_to_sign, $secret);

    $url = "https://api-{$cluster}.pusher.com{$path}?{$query_string}&auth_signature={$signature}";

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $body,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'Content-Length: ' . strlen($body)
        ],
        CURLOPT_TIMEOUT => 10,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2
    ]);

    $response = curl_exec($ch);
    $error = curl_error($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($error || $http_code >= 400) {
        error_log("Pusher API error: {$error}, HTTP code: {$http_code}, Response: {$response}");
        return [
            'ok' => false, 
            'http_code' => $http_code, 
            'error' => $error,
            'response' => $response
        ];
    }
    
    return [
        'ok' => true, 
        'http_code' => $http_code, 
        'response' => $response
    ];
}

// Function to get presence channel authentication
function pusher_auth_presence_channel($channel_name, $socket_id, $user_data) {
    global $pusher_config;
    
    if ($pusher_config['app_id'] === 'YOUR_PUSHER_APP_ID') {
        return ['ok' => false, 'error' => 'Pusher not configured'];
    }
    
    $key = $pusher_config['key'];
    $secret = $pusher_config['secret'];
    
    // Prepare user data
    $user_data_json = json_encode($user_data);
    
    // Create signature
    $signature = hash_hmac('sha256', $socket_id . ':' . $channel_name . ':' . $user_data_json, $secret);
    
    return [
        'auth' => $key . ':' . $signature,
        'channel_data' => $user_data_json
    ];
}

// Function to get private channel authentication
function pusher_auth_private_channel($channel_name, $socket_id) {
    global $pusher_config;
    
    if ($pusher_config['app_id'] === 'YOUR_PUSHER_APP_ID') {
        return ['ok' => false, 'error' => 'Pusher not configured'];
    }
    
    $key = $pusher_config['key'];
    $secret = $pusher_config['secret'];
    
    // Create signature
    $signature = hash_hmac('sha256', $socket_id . ':' . $channel_name, $secret);
    
    return [
        'auth' => $key . ':' . $signature
    ];
}

// Function to validate webhook signature
function validate_pusher_webhook($headers, $body) {
    global $pusher_config;
    
    $secret = $pusher_config['secret'];
    $expected_signature = $headers['X-Pusher-Signature'] ?? '';
    
    $computed_signature = hash_hmac('sha256', $body, $secret);
    
    return hash_equals($expected_signature, $computed_signature);
}

// Helper function to get user-specific channel name
function get_user_channel($user_id) {
    return 'private-user-' . $user_id;
}

// Helper function to get admin channel name
function get_admin_channel() {
    return 'private-admin-channel';
}

// Helper function to get notifications channel name
function get_notifications_channel($user_id = null) {
    if ($user_id) {
        return 'private-notifications-' . $user_id;
    }
    return 'public-notifications';
}