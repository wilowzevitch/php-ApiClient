<?php
// ========================================
// USAGE EXAMPLES
// ========================================

// Example 1: Simple REST API with Bearer token (in constructor)
$api = new ApiClient('https://api.example.com', [
    'auth' => [
        'type' => 'bearer',
        'token' => 'your-token-here'
    ]
]);

$response = $api->get('/users', ['page' => 1, 'limit' => 10]);
if ($response['success']) {
    print_r($response['data']);
}

// Example 2: Basic Authentication (in constructor)
$api = new ApiClient('https://api.example.com', [
    'auth' => [
        'type' => 'basic',
        'username' => 'username',
        'password' => 'password'
    ]
]);

$result = $api->post('/login', [
    'email' => 'user@example.com',
    'password' => 'secret'
]);

// Example 3: API Key with custom header (in constructor)
$api = new ApiClient('https://api.example.com', [
    'auth' => [
        'type' => 'apikey',
        'key' => 'your-api-key',
        'header' => 'X-Custom-API-Key'
    ]
]);

$data = $api->get('/data');

// Example 3b: Alternative method (still available)
$api = new ApiClient('https://api.example.com');
$api->setApiKey('your-api-key', 'X-Custom-API-Key');
$data = $api->get('/data');

// Example 4: File upload
$api = new ApiClient('https://api.example.com');
$api->setBearerToken('token');

$uploadResult = $api->uploadFile('/upload', '/path/to/file.pdf', 'document', [
    'title' => 'My Document',
    'category' => 'reports'
]);

// Example 5: Advanced configuration
$api = new ApiClient('https://api.example.com', [
    'timeout' => 60,
    'verify_ssl' => false,
    'headers' => [
        'User-Agent' => 'MyApp/1.0',
        'Accept-Language' => 'en-US'
    ]
]);

// Example 6: All HTTP methods
$api->get('/resource');
$api->post('/resource', ['name' => 'New Item']);
$api->put('/resource/1', ['name' => 'Updated Item']);
$api->patch('/resource/1', ['status' => 'active']);
$api->delete('/resource/1');
$api->head('/resource');
$api->options('/resource');

// Example 7: Return format as object
$api = new ApiClient('https://api.example.com', [
    'return_as_object' => true,  // Returns stdClass objects instead of arrays
    'auth' => ['type' => 'bearer', 'token' => 'token']
]);

$response = $api->get('/users');
if ($response->success) {
    echo $response->http_code;
    print_r($response->data);
}

// Or change format after instantiation
$api = new ApiClient('https://api.example.com');
$api->setReturnAsObject(true);  // Switch to object format
$response = $api->get('/users');

$api->setReturnAsObject(false); // Switch back to array format
$response = $api->get('/users');

?>