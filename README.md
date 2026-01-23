# ApiClient - PHP HTTP Client for API Requests

A lightweight, flexible, and easy-to-use PHP class for making HTTP requests to REST APIs with support for multiple authentication methods.

## Features

✅ **All HTTP Methods**: GET, POST, PUT, PATCH, DELETE, HEAD, OPTIONS  
✅ **Multiple Authentication Types**: Basic, Bearer Token (including OAuth2), API Key  
✅ **Automatic Response Parsing**: JSON, XML  
✅ **File Upload Support**: Multipart form data  
✅ **Flexible Configuration**: Timeout, SSL verification, proxy support  
✅ **Configurable Return Format**: Array (default) or Object  
✅ **Case-Insensitive Headers**: Normalized header handling  
✅ **Fluent Interface**: Method chaining for clean code  
✅ **Error Handling**: Comprehensive error responses  
✅ **Zero Dependencies**: Standalone class, no external packages required  

## Philosophy

ApiClient is designed to be **simple, lightweight, and easy to understand**. Unlike larger frameworks, it focuses on doing one thing well: making HTTP requests. The entire implementation fits in a single file (~400 lines), making it perfect for:

- Small to medium projects
- Learning how HTTP clients work
- Projects that need full control over the code
- Avoiding external dependencies
- Quick prototyping and testing

If you need advanced features like parallel requests (MultiCurl), automatic retry with complex strategies, or extensive callback systems, consider using [php-curl-class](https://github.com/php-curl-class/php-curl-class) instead.  

## Requirements

- PHP 7.4 or higher
- cURL extension enabled
- No external dependencies required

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

All configuration can be set in the constructor or via setter methods.

```php
$api = new ApiClient('https://api.example.com', [
    'timeout' => 60,                    // Request timeout in seconds (default: 30)
    'verify_ssl' => true,               // SSL certificate verification (default: true)
    'proxy' => 'http://proxy:8080',    // Proxy server (optional)
    'return_as_object' => false,        // Return format: false = array (default), true = object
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

**Important**: Do NOT set a default `Content-Type` header (like `application/json`). The class automatically manages Content-Type based on the request context:
- For POST/PUT/PATCH with array data → automatically sets to `application/json`
- For file uploads → uses `multipart/form-data`
- For XML or other formats → you can override per request

Setting a default Content-Type can cause issues with file uploads and non-JSON requests.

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

By default, all methods return an **associative array**. You can optionally configure the client to return **objects** instead.

### Array Format (Default)

```php
$api = new ApiClient('https://api.example.com');
$response = $api->get('/users');

// Access as array
if ($response['success']) {
    echo $response['http_code'];
    print_r($response['data']);
}
```

Response structure:
```php
[
    'success' => true,              // Boolean: true if HTTP 2xx, false otherwise
    'http_code' => 200,             // Integer: HTTP status code
    'headers' => [...],             // Array: Response headers
    'data' => [...],                // Mixed: Parsed response (array for JSON, object for XML, string otherwise)
    'raw' => '...'                  // String: Raw response body
]
```

### Object Format

```php
// Configure in constructor
$api = new ApiClient('https://api.example.com', [
    'return_as_object' => true
]);

// Or set after instantiation
$api = new ApiClient('https://api.example.com');
$api->setReturnAsObject(true);

$response = $api->get('/users');

// Access as object
if ($response->success) {
    echo $response->http_code;
    print_r($response->data);
}
```

You can switch between formats at any time:

```php
$api->setReturnAsObject(true);   // Switch to object format
$response = $api->get('/users'); // Returns object

$api->setReturnAsObject(false);  // Switch to array format
$response = $api->get('/users'); // Returns array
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

Headers are **case-insensitive** - the class automatically normalizes them for consistent handling.

```php
// All of these are equivalent and work correctly
$response = $api->get('/users', [], ['Content-Type' => 'application/xml']);
$response = $api->get('/users', [], ['content-type' => 'application/xml']);
$response = $api->get('/users', [], ['CONTENT-TYPE' => 'application/xml']);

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

// Works with both array and object formats
$success = is_array($response) ? $response['success'] : $response->success;
$httpCode = is_array($response) ? $response['http_code'] : $response->http_code;

if (!$success) {
    // Handle HTTP errors (4xx, 5xx)
    if ($httpCode > 0) {
        switch ($httpCode) {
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
                echo "HTTP Error: " . $httpCode;
        }
    } else {
        // Handle connection errors
        $error = is_array($response) ? $response['error'] : $response->error;
        echo "Connection Error: " . $error;
    }
} else {
    // Success - process data
    $users = is_array($response) ? $response['data'] : $response->data;
}
```

## Best Practices

1. **Always check success status** before using the data (works with both formats)
2. **Use environment variables** for API keys and tokens - never hardcode credentials
3. **Enable SSL verification** in production (`verify_ssl => true`) - only disable for local development
4. **Set appropriate timeouts** based on expected response times to avoid hanging requests
5. **Handle rate limits** - check for 429 status codes and implement exponential backoff
6. **Log errors** for debugging in production environments
7. **Use Bearer tokens** for OAuth2 - this class handles token usage, not acquisition
8. **Choose your return format** - use objects if you prefer `$response->data` over `$response['data']`
9. **Don't set default Content-Type** - let the class manage it automatically based on context
10. **Normalize your header expectations** - all headers are case-insensitive in both requests and responses

## When to Use ApiClient vs Alternatives

### Use ApiClient when:
- ✅ You have simple to medium complexity API integration needs
- ✅ You want full control and understanding of your HTTP client code
- ✅ You prefer zero external dependencies
- ✅ You're building a prototype or learning project
- ✅ Sequential requests are sufficient for your use case
- ✅ You need a lightweight solution (~400 lines of code)

### Consider alternatives like [php-curl-class](https://github.com/php-curl-class/php-curl-class) when:
- ❌ You need parallel requests (MultiCurl) for performance
- ❌ Automatic retry with complex strategies is required
- ❌ You need extensive callback systems (progress, beforeSend, afterSend)
- ❌ Fast multi-connection downloads are essential
- ❌ You want community support and regular updates
- ❌ Your application has enterprise-level HTTP requirements

ApiClient is perfect for 80% of common use cases. Start simple and migrate to more complex solutions only when needed.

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