# ApiClient - PHP HTTP Client for API Requests

A complete, flexible, and easy-to-use PHP class for making HTTP requests to REST APIs with support for multiple authentication methods.

## Features

✅ **All HTTP Methods**: GET, POST, PUT, PATCH, DELETE, HEAD, OPTIONS  
✅ **Multiple Authentication Types**: Basic, Bearer Token (including OAuth2), API Key  
✅ **Automatic Response Parsing**: JSON, XML  
✅ **File Upload Support**: Multipart form data  
✅ **Flexible Configuration**: Timeout, SSL verification, proxy support  
✅ **Fluent Interface**: Method chaining for clean code  
✅ **Error Handling**: Comprehensive error responses  

## Requirements

- PHP 7.4 or higher
- cURL extension enabled

## Installation

Simply include the `ApiClient.php` file in your project:

```php
require_once 'ApiClient.php';
```

## Quick Start

### Basic Usage

```php
// Create instance with base URL
$api = new ApiClient('https://api.example.com');

// Make a GET request
$response = $api->get('/users');

if ($response['success']) {
    print_r($response['data']);
} else {
    echo "Error: " . $response['error'];
}
```

### With Authentication

```php
// Bearer Token (most common for modern APIs and OAuth2)
$api = new ApiClient('https://api.example.com', [
    'auth' => [
        'type' => 'bearer',
        'token' => 'your-access-token-here'
    ]
]);

// Basic Authentication
$api = new ApiClient('https://api.example.com', [
    'auth' => [
        'type' => 'basic',
        'username' => 'your-username',
        'password' => 'your-password'
    ]
]);

// API Key
$api = new ApiClient('https://api.example.com', [
    'auth' => [
        'type' => 'apikey',
        'key' => 'your-api-key',
        'header' => 'X-API-Key'  // Optional, defaults to 'X-API-Key'
    ]
]);
```

## Configuration Options

```php
$api = new ApiClient('https://api.example.com', [
    'timeout' => 60,                    // Request timeout in seconds
    'verify_ssl' => true,               // SSL certificate verification
    'proxy' => 'http://proxy:8080',    // Proxy server (optional)
    'headers' => [                      // Default headers for all requests
        'User-Agent' => 'MyApp/1.0',
        'Accept-Language' => 'en-US'
    ],
    'auth' => [
        'type' => 'bearer',
        'token' => 'your-token'
    ]
]);
```

## HTTP Methods

### GET Request

```php
// Simple GET
$response = $api->get('/users');

// GET with query parameters
$response = $api->get('/users', ['page' => 1, 'limit' => 10]);

// GET with custom headers
$response = $api->get('/users', [], ['X-Custom-Header' => 'value']);
```

### POST Request

```php
// POST with JSON data (automatic)
$response = $api->post('/users', [
    'name' => 'John Doe',
    'email' => 'john@example.com'
]);

// POST with custom headers
$response = $api->post('/users', $data, ['Content-Type' => 'application/xml']);
```

### PUT Request

```php
$response = $api->put('/users/123', [
    'name' => 'Jane Doe',
    'email' => 'jane@example.com'
]);
```

### PATCH Request

```php
$response = $api->patch('/users/123', [
    'status' => 'active'
]);
```

### DELETE Request

```php
$response = $api->delete('/users/123');
```

### HEAD Request

```php
$response = $api->head('/users/123');
```

### OPTIONS Request

```php
$response = $api->options('/users');
```

## Response Format

All methods return an associative array with the following structure:

```php
[
    'success' => true,              // Boolean: true if HTTP 2xx, false otherwise
    'http_code' => 200,             // Integer: HTTP status code
    'headers' => [...],             // Array: Response headers
    'data' => [...],                // Mixed: Parsed response (array for JSON, object for XML, string otherwise)
    'raw' => '...'                  // String: Raw response body
]
```

### Error Response

```php
[
    'success' => false,
    'error' => 'Connection timeout',
    'http_code' => 0
]
```

## File Upload

```php
$api = new ApiClient('https://api.example.com');
$api->setBearerToken('your-token');

$result = $api->uploadFile(
    '/upload',                      // Endpoint
    '/path/to/file.pdf',           // File path
    'document',                     // Field name (default: 'file')
    [                               // Additional form fields
        'title' => 'My Document',
        'category' => 'reports'
    ]
);
```

## Authentication Methods

### 1. Bearer Token (Recommended for OAuth2)

Used by most modern APIs and all OAuth2 implementations. Once you have an access token from OAuth2, use it as a Bearer token:

```php
// In constructor
$api = new ApiClient('https://api.example.com', [
    'auth' => [
        'type' => 'bearer',
        'token' => 'your-oauth2-access-token'
    ]
]);

// Or after instantiation
$api = new ApiClient('https://api.example.com');
$api->setBearerToken('your-oauth2-access-token');
```

**Note**: This class handles the **usage** of OAuth2 tokens, not their acquisition. You need to obtain the access token through an OAuth2 flow before using this class.

### 2. Basic Authentication

```php
// In constructor
$api = new ApiClient('https://api.example.com', [
    'auth' => [
        'type' => 'basic',
        'username' => 'user',
        'password' => 'pass'
    ]
]);

// Or after instantiation
$api->setBasicAuth('user', 'pass');
```

### 3. API Key

```php
// In constructor with custom header
$api = new ApiClient('https://api.example.com', [
    'auth' => [
        'type' => 'apikey',
        'key' => 'your-api-key',
        'header' => 'X-Custom-API-Key'
    ]
]);

// Or after instantiation
$api->setApiKey('your-api-key', 'X-API-Key');
```

## Advanced Features

### Fluent Interface (Method Chaining)

```php
$response = $api
    ->setBearerToken('token')
    ->setTimeout(60)
    ->setHeaders(['X-Custom' => 'value'])
    ->get('/users');
```

### Getting Last Response Details

```php
$response = $api->get('/users');

// Get complete response information
$lastResponse = $api->getLastResponse();
echo $lastResponse['http_code'];
print_r($lastResponse['headers']);
echo $lastResponse['raw'];
```

### Custom Headers for Individual Requests

```php
// Override default headers for a single request
$response = $api->get('/users', [], [
    'X-Request-ID' => '12345',
    'Accept' => 'application/xml'
]);
```

### Disable SSL Verification (Development Only)

```php
$api = new ApiClient('https://api.example.com', [
    'verify_ssl' => false  // ⚠️ Only use in development!
]);
```

## Real-World Examples

### Example 1: GitHub API

```php
$github = new ApiClient('https://api.github.com', [
    'auth' => [
        'type' => 'bearer',
        'token' => 'ghp_your_github_token'
    ],
    'headers' => [
        'Accept' => 'application/vnd.github.v3+json'
    ]
]);

$repos = $github->get('/user/repos', ['sort' => 'updated']);
```

### Example 2: Stripe API

```php
$stripe = new ApiClient('https://api.stripe.com/v1', [
    'auth' => [
        'type' => 'basic',
        'username' => 'sk_test_your_stripe_key',
        'password' => ''
    ]
]);

$customer = $stripe->post('/customers', [
    'email' => 'customer@example.com',
    'name' => 'John Doe'
]);
```

### Example 3: Google APIs with OAuth2

```php
// After obtaining OAuth2 access token through proper OAuth2 flow
$google = new ApiClient('https://www.googleapis.com', [
    'auth' => [
        'type' => 'bearer',
        'token' => $oauthAccessToken  // From your OAuth2 flow
    ]
]);

$profile = $google->get('/oauth2/v1/userinfo');
```

### Example 4: SendGrid API

```php
$sendgrid = new ApiClient('https://api.sendgrid.com/v3', [
    'auth' => [
        'type' => 'bearer',
        'token' => 'SG.your_sendgrid_api_key'
    ]
]);

$result = $sendgrid->post('/mail/send', [
    'personalizations' => [[
        'to' => [['email' => 'recipient@example.com']]
    ]],
    'from' => ['email' => 'sender@example.com'],
    'subject' => 'Hello from ApiClient',
    'content' => [[
        'type' => 'text/plain',
        'value' => 'Email body content'
    ]]
]);
```

## Error Handling

```php
$response = $api->get('/users');

if (!$response['success']) {
    // Handle HTTP errors (4xx, 5xx)
    if (isset($response['http_code'])) {
        switch ($response['http_code']) {
            case 401:
                echo "Unauthorized - check your credentials";
                break;
            case 404:
                echo "Resource not found";
                break;
            case 429:
                echo "Rate limit exceeded";
                break;
            default:
                echo "HTTP Error: " . $response['http_code'];
        }
    } else {
        // Handle connection errors
        echo "Connection Error: " . $response['error'];
    }
} else {
    // Success - process data
    $users = $response['data'];
}
```

## Best Practices

1. **Always check `$response['success']`** before using the data
2. **Use environment variables** for API keys and tokens
3. **Enable SSL verification** in production (`verify_ssl => true`)
4. **Set appropriate timeouts** based on expected response times
5. **Handle rate limits** - check for 429 status codes
6. **Log errors** for debugging in production
7. **Use Bearer tokens** for OAuth2 - this class handles token usage, not acquisition

## OAuth2 Integration Note

This class is designed to **use** OAuth2 access tokens, not to obtain them. For a complete OAuth2 implementation:

1. Use an OAuth2 library to handle the authorization flow
2. Obtain and store the access token (and refresh token if applicable)
3. Pass the access token to ApiClient as a Bearer token
4. Implement token refresh logic in your application layer when needed

## License

This class is provided as-is for use in your projects. Feel free to modify and extend it according to your needs.

## Support

For issues, questions, or contributions, please refer to your project's support channels.