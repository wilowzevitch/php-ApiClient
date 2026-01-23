<?php

/**
 * ApiClient Class - Complete HTTP Client for API Requests
 * 
 * @author David Tisserand <david@tisserand.xyz>
 * 
 * Supports: GET, POST, PUT, PATCH, DELETE, HEAD, OPTIONS
 * Authentication: Basic, Bearer, API Key, Custom Headers
 * Formats: JSON, XML, Form Data, Multipart
 */

class ApiClient
{
    private string $baseUrl;
    private array $defaultHeaders = [];
    private int $timeout = 30;
    private bool $verifySsl = true;
    private ?string $proxy = null;
    private array $lastResponse = [];
    private bool $returnAsObject = false;
    
    // Authentication types
    const AUTH_NONE = 'none';
    const AUTH_BASIC = 'basic';
    const AUTH_BEARER = 'bearer';
    const AUTH_API_KEY = 'apikey';
    
    /**
     * Constructor
     * 
     * @param string $baseUrl Base URL for the API
     * @param array $config Configuration [
     *   'timeout' => int,
     *   'verify_ssl' => bool,
     *   'proxy' => string,
     *   'headers' => array,
     *   'return_as_object' => bool,  // true for object, false for array (default)
     *   'auth' => [
     *     'type' => 'basic|bearer|apikey|none',
     *     'username' => string,     // for basic
     *     'password' => string,     // for basic
     *     'token' => string,        // for bearer/oauth2
     *     'key' => string,          // for apikey
     *     'header' => string        // for apikey (default: X-API-Key)
     *   ]
     * ]
     */
    public function __construct(string $baseUrl = '', array $config = [])
    {
        $this->baseUrl = rtrim($baseUrl, '/');
        
        // General configuration
        if (isset($config['timeout'])) $this->timeout = $config['timeout'];
        if (isset($config['verify_ssl'])) $this->verifySsl = $config['verify_ssl'];
        if (isset($config['proxy'])) $this->proxy = $config['proxy'];
        if (isset($config['headers'])) $this->defaultHeaders = $config['headers'];
        if (isset($config['return_as_object'])) $this->returnAsObject = $config['return_as_object'];
        
        // Authentication configuration
        if (isset($config['auth'])) {
            $this->configureAuth($config['auth']);
        }
    }
    
    /**
     * Configure authentication based on type
     */
    private function configureAuth(array $authConfig): void
    {
        $type = $authConfig['type'] ?? self::AUTH_NONE;
        
        switch ($type) {
            case self::AUTH_BASIC:
                if (isset($authConfig['username']) && isset($authConfig['password'])) {
                    $this->setBasicAuth($authConfig['username'], $authConfig['password']);
                }
                break;
                
            case self::AUTH_BEARER:
                if (isset($authConfig['token'])) {
                    $this->setBearerToken($authConfig['token']);
                }
                break;
                
            case self::AUTH_API_KEY:
                if (isset($authConfig['key'])) {
                    $headerName = $authConfig['header'] ?? 'X-API-Key';
                    $this->setApiKey($authConfig['key'], $headerName);
                }
                break;
        }
    }
    
    /**
     * GET request
     */
    public function get(string $endpoint, array $params = [], array $headers = []): array|object
    {
        $url = $this->buildUrl($endpoint, $params);
        return $this->request('GET', $url, null, $headers);
    }
    
    /**
     * POST request
     */
    public function post(string $endpoint, $data = null, array $headers = []): array|object
    {
        $url = $this->buildUrl($endpoint);
        return $this->request('POST', $url, $data, $headers);
    }
    
    /**
     * PUT request
     */
    public function put(string $endpoint, $data = null, array $headers = []): array|object
    {
        $url = $this->buildUrl($endpoint);
        return $this->request('PUT', $url, $data, $headers);
    }
    
    /**
     * PATCH request
     */
    public function patch(string $endpoint, $data = null, array $headers = []): array|object
    {
        $url = $this->buildUrl($endpoint);
        return $this->request('PATCH', $url, $data, $headers);
    }
    
    /**
     * DELETE request
     */
    public function delete(string $endpoint, array $params = [], array $headers = []): array|object
    {
        $url = $this->buildUrl($endpoint, $params);
        return $this->request('DELETE', $url, null, $headers);
    }
    
    /**
     * HEAD request
     */
    public function head(string $endpoint, array $params = [], array $headers = []): array|object
    {
        $url = $this->buildUrl($endpoint, $params);
        return $this->request('HEAD', $url, null, $headers);
    }
    
    /**
     * OPTIONS request
     */
    public function options(string $endpoint, array $headers = []): array|object
    {
        $url = $this->buildUrl($endpoint);
        return $this->request('OPTIONS', $url, null, $headers);
    }
    
    /**
     * Set Basic Authentication
     */
    public function setBasicAuth(string $username, string $password): self
    {
        $credentials = base64_encode("$username:$password");
        $this->defaultHeaders['Authorization'] = "Basic $credentials";
        return $this;
    }
    
    /**
     * Set Bearer Token (works for both regular Bearer tokens and OAuth2 tokens)
     */
    public function setBearerToken(string $token): self
    {
        $this->defaultHeaders['Authorization'] = "Bearer $token";
        return $this;
    }
    
    /**
     * Set API Key Authentication
     */
    public function setApiKey(string $key, string $headerName = 'X-API-Key'): self
    {
        $this->defaultHeaders[$headerName] = $key;
        return $this;
    }
    
    /**
     * Set custom headers
     */
    public function setHeaders(array $headers): self
    {
        $this->defaultHeaders = array_merge($this->defaultHeaders, $headers);
        return $this;
    }
    
    /**
     * Set timeout
     */
    public function setTimeout(int $seconds): self
    {
        $this->timeout = $seconds;
        return $this;
    }
    
    /**
     * Enable/disable SSL verification
     */
    public function setVerifySsl(bool $verify): self
    {
        $this->verifySsl = $verify;
        return $this;
    }
    
    /**
     * Configure proxy
     */
    public function setProxy(string $proxy): self
    {
        $this->proxy = $proxy;
        return $this;
    }
    
    /**
     * Set return format (array or object)
     */
    public function setReturnAsObject(bool $asObject = true): self
    {
        $this->returnAsObject = $asObject;
        return $this;
    }
    
    /**
     * Get last complete response
     */
    public function getLastResponse(): array
    {
        return $this->lastResponse;
    }
    
    /**
     * Main HTTP request method
     */
    private function request(string $method, string $url, $data = null, array $headers = []): array|object
    {
        $ch = curl_init();
        
        // Basic configuration
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, $this->timeout);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, $this->verifySsl);
        curl_setopt($ch, CURLOPT_HEADER, true);
        
        // HTTP method
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
        
        // Headers
        $allHeaders = array_merge($this->defaultHeaders, $headers);
        $normalizedHeaders = $this->normalizeHeaders($allHeaders);
        
        $headersList = [];
        foreach ($allHeaders as $key => $value) {
            $headersList[] = "$key: $value";
        }
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headersList);
        
        // Data
        if ($data !== null && in_array($method, ['POST', 'PUT', 'PATCH'])) {
            if (is_array($data)) {
                $contentType = $this->getHeader($normalizedHeaders, 'content-type');
                
                // JSON encoding if no Content-Type set OR if explicitly set to JSON
                if (!$contentType || strpos($contentType, 'application/json') !== false) {
                    if (!$contentType) {
                        $headersList[] = 'Content-Type: application/json';
                        curl_setopt($ch, CURLOPT_HTTPHEADER, $headersList);
                    }
                    $data = json_encode($data);
                }
            }
            curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
        }
        
        // Proxy
        if ($this->proxy) {
            curl_setopt($ch, CURLOPT_PROXY, $this->proxy);
        }
        
        // Execute
        $response = curl_exec($ch);
        $error = curl_error($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
        
        // No longer using curl_close() - handle will be automatically closed
        unset($ch);
        
        // Process response
        if ($error) {
            return [
                'success' => false,
                'error' => $error,
                'http_code' => $httpCode
            ];
        }
        
        $responseHeaders = substr($response, 0, $headerSize);
        $responseBody = substr($response, $headerSize);
        
        // Store last response
        $this->lastResponse = [
            'http_code' => $httpCode,
            'headers' => $this->parseHeaders($responseHeaders),
            'body' => $responseBody,
            'raw' => $response
        ];
        
        // Parse body
        $parsedBody = $this->parseBody($responseBody, $this->lastResponse['headers']);
        
        $result = [
            'success' => $httpCode >= 200 && $httpCode < 300,
            'http_code' => $httpCode,
            'headers' => $this->lastResponse['headers'],
            'data' => $parsedBody,
            'raw' => $responseBody
        ];
        
        return $this->returnAsObject ? (object) $result : $result;
    }
    
    /**
     * Build complete URL
     */
    private function buildUrl(string $endpoint, array $params = []): string
    {
        $url = $this->baseUrl ? $this->baseUrl . '/' . ltrim($endpoint, '/') : $endpoint;
        
        if (!empty($params)) {
            $url .= '?' . http_build_query($params);
        }
        
        return $url;
    }
    
    /**
     * Parse response headers (case-insensitive keys)
     */
    private function parseHeaders(string $headerString): array
    {
        $headers = [];
        $lines = explode("\r\n", $headerString);
        
        foreach ($lines as $line) {
            if (strpos($line, ':') !== false) {
                list($key, $value) = explode(':', $line, 2);
                $headers[$key] = $value;
            }
        }
        
        return $this->normalizeHeaders($headers);
    }
    
    /**
     * Normalize headers to lowercase keys for case-insensitive access
     */
    private function normalizeHeaders(array $headers): array
    {
        $normalized = [];
        foreach ($headers as $key => $value) {
            $normalized[strtolower(trim($key))] = trim($value);
        }
        return $normalized;
    }
    
    /**
     * Get header value (case-insensitive)
     */
    private function getHeader(array $normalizedHeaders, string $name): string
    {
        $name = strtolower($name);
        return $normalizedHeaders[$name] ?? '';
    }
    
    /**
     * Parse body according to Content-Type
     */
    private function parseBody(string $body, array $headers)
    {
        $contentType = $this->getHeader($headers, 'content-type');
        
        if (strpos($contentType, 'application/json') !== false) {
            return json_decode($body, !$this->returnAsObject);
        }
        
        if (strpos($contentType, 'application/xml') !== false || 
            strpos($contentType, 'text/xml') !== false) {
            return simplexml_load_string($body);
        }
        
        return $body;
    }
    
    /**
     * Upload file
     */
    public function uploadFile(string $endpoint, string $filePath, string $fieldName = 'file', array $additionalData = []): array|object
    {
        if (!file_exists($filePath)) {
            return [
                'success' => false,
                'error' => 'File not found: ' . $filePath
            ];
        }
        
        $data = $additionalData;
        $data[$fieldName] = new CURLFile($filePath);
        
        $url = $this->buildUrl($endpoint);
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
        curl_setopt($ch, CURLOPT_TIMEOUT, $this->timeout);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        
        // No longer using curl_close() - handle will be automatically closed
        unset($ch);
        
        return [
            'success' => $httpCode >= 200 && $httpCode < 300,
            'http_code' => $httpCode,
            'data' => json_decode($response, !$this->returnAsObject),
            'raw' => $response
        ];
    }
}

?>