<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\File;

class ApiDocController extends Controller
{
    /**
     * Display API documentation page
     */
    public function index()
    {
        $routes = $this->getApiRoutes();

        // Use request URL to avoid CORS issues
        $baseUrl = request()->getSchemeAndHttpHost() . '/api/v1';

        return view('api-doc.index', [
            'routes' => $routes,
            'baseUrl' => $baseUrl,
        ]);
    }

    /**
     * Get API routes data as JSON
     */
    public function getRoutes()
    {
        $routes = $this->getApiRoutes();

        // Use request URL to avoid CORS issues
        $baseUrl = request()->getSchemeAndHttpHost() . '/api/v1';

        return response()->json([
            'success' => true,
            'data' => $routes,
            'baseUrl' => $baseUrl,
        ])->header('Access-Control-Allow-Origin', '*');
    }

    /**
     * Scan and organize API routes
     */
    protected function getApiRoutes()
    {
        $routes = [];

        try {
            $routeCollection = Route::getRoutes();
        } catch (\Exception $e) {
            // If routes can't be loaded (controllers missing), scan route files directly
            return $this->scanRouteFiles();
        }

        // Group routes by prefix/group
        $groups = [
            'Authentication' => [],
            'Products' => [],
            'Categories' => [],
            'Brands' => [],
            'Collections' => [],
            'Cart' => [],
            'Checkout' => [],
            'Orders' => [],
            'Account' => [],
            'Addresses' => [],
            'Payment Methods' => [],
            'Reviews' => [],
            'Wishlist' => [],
            'Compare' => [],
            'Blog' => [],
            'Search' => [],
            'Pages' => [],
            'Config' => [],
            'Notifications' => [],
            'Upload' => [],
            'Dashboard' => [],
            'Analytics' => [],
            'Route Resolution' => [],
        ];

        foreach ($routeCollection as $route) {
            try {
                $uri = $route->uri();
                $methods = $route->methods();
                $action = $route->getAction();

                // Only process API v1 routes
                if (!str_starts_with($uri, 'api/v1/')) {
                    continue;
                }

                // Skip OPTIONS method
                if (in_array('OPTIONS', $methods)) {
                    continue;
                }

                // Extract route info
                $path = str_replace('api/v1/', '', $uri);
                $method = array_diff($methods, ['HEAD', 'OPTIONS'])[0] ?? 'GET';
                $middleware = $route->middleware();
                $isPublic = !in_array('jwt.auth', $middleware);
                $controller = $action['controller'] ?? null;

                // Determine group
                $group = $this->determineGroup($path);

                // Extract parameters (route params + query params from FormRequest)
                $parameters = $this->extractParameters($path, $controller, $method);

                // Get route description from docblock if available
                $description = $this->getRouteDescription($controller);

                // Get example from docblock if available
                $exampleFromDocblock = $this->getExampleFromDocblock($controller);

                $routeData = [
                    'uri' => $uri,
                    'path' => $path,
                    'method' => $method,
                    'middleware' => $middleware,
                    'isPublic' => $isPublic,
                    'controller' => $controller,
                    'parameters' => $parameters,
                    'description' => $description,
                    'example' => $this->generateExample($method, $path, $parameters, $controller, $exampleFromDocblock),
                ];

                if (!isset($groups[$group])) {
                    $groups[$group] = [];
                }

                $groups[$group][] = $routeData;
            } catch (\Exception $e) {
                // Skip routes that cause errors (e.g., missing controllers)
                continue;
            }
        }

        // Remove empty groups
        $groups = array_filter($groups, fn($routes) => !empty($routes));

        return $groups;
    }

    /**
     * Scan route files directly if Route::getRoutes() fails
     */
    protected function scanRouteFiles()
    {
        $groups = [
            'Authentication' => [],
            'Products' => [],
            'Categories' => [],
            'Brands' => [],
            'Collections' => [],
            'Cart' => [],
            'Checkout' => [],
            'Orders' => [],
            'Account' => [],
            'Addresses' => [],
            'Payment Methods' => [],
            'Reviews' => [],
            'Wishlist' => [],
            'Compare' => [],
            'Blog' => [],
            'Search' => [],
            'Pages' => [],
            'Config' => [],
            'Notifications' => [],
            'Upload' => [],
            'Dashboard' => [],
            'Analytics' => [],
            'Route Resolution' => [],
        ];

        $routeFiles = [
            base_path('routes/app/public_endpoints.php'),
            base_path('routes/app/private_endpoints.php'),
        ];

        foreach ($routeFiles as $file) {
            if (!file_exists($file)) {
                continue;
            }

            $content = file_get_contents($file);

            // Extract routes using regex
            preg_match_all('/Route::(get|post|put|patch|delete)\s*\(\s*[\'"]([^\'"]+)[\'"]\s*,\s*[\'"]([^\'"]+)[\'"]/', $content, $matches, PREG_SET_ORDER);

            foreach ($matches as $match) {
                $method = strtoupper($match[1]);
                $path = $match[2];
                $controller = $match[3];

                // Determine if public or private based on file
                $isPublic = str_contains($file, 'public_endpoints');

                // Determine group
                $group = $this->determineGroup($path);

                // Extract parameters (route params + query params from FormRequest)
                $parameters = $this->extractParameters($path, $controller, $method);

                // Get example from docblock if available
                $exampleFromDocblock = $this->getExampleFromDocblock($controller);

                $routeData = [
                    'uri' => 'api/v1/' . $path,
                    'path' => $path,
                    'method' => $method,
                    'middleware' => $isPublic ? ['public.api'] : ['jwt.auth'],
                    'isPublic' => $isPublic,
                    'controller' => $controller,
                    'parameters' => $parameters,
                    'description' => '',
                    'example' => $this->generateExample($method, $path, $parameters, $controller, $exampleFromDocblock),
                ];

                if (!isset($groups[$group])) {
                    $groups[$group] = [];
                }

                $groups[$group][] = $routeData;
            }
        }

        // Remove empty groups
        $groups = array_filter($groups, fn($routes) => !empty($routes));

        return $groups;
    }

    /**
     * Determine route group from path
     */
    protected function determineGroup(string $path): string
    {
        $segments = explode('/', $path);
        $firstSegment = $segments[0] ?? '';

        $groupMap = [
            'auth' => 'Authentication',
            'products' => 'Products',
            'categories' => 'Categories',
            'brands' => 'Brands',
            'collections' => 'Collections',
            'cart' => 'Cart',
            'checkout' => 'Checkout',
            'orders' => 'Orders',
            'account' => 'Account',
            'addresses' => 'Addresses',
            'payment-methods' => 'Payment Methods',
            'reviews' => 'Reviews',
            'wishlist' => 'Wishlist',
            'compare' => 'Compare',
            'blog' => 'Blog',
            'search' => 'Search',
            'pages' => 'Pages',
            'config' => 'Config',
            'notifications' => 'Notifications',
            'upload' => 'Upload',
            'dashboard' => 'Dashboard',
            'analytics' => 'Analytics',
            'route' => 'Route Resolution',
        ];

        return $groupMap[$firstSegment] ?? 'Other';
    }

    /**
     * Extract parameters from route path and FormRequest validation rules
     */
    protected function extractParameters(string $path, ?string $controller = null, string $method = 'GET'): array
    {
        $parameters = [];

        // Extract route path parameters (e.g., {id}, {slug})
        preg_match_all('/\{(\w+)\}/', $path, $matches);
        foreach ($matches[1] as $param) {
            // Try to get description from docblock first
            $docblockInfo = $this->getPathParamFromDocblock($controller, $param);

            $parameters[] = [
                'name' => $param,
                'type' => $docblockInfo['type'] ?? $this->guessParameterType($param),
                'required' => true,
                'description' => $docblockInfo['description'] ?? $this->getParameterDescription($param),
                'in' => 'path',
            ];
        }

        // Extract query parameters from FormRequest validation rules (for GET requests)
        if ($method === 'GET' && $controller) {
            $queryParams = $this->extractQueryParametersFromFormRequest($controller);
            $parameters = array_merge($parameters, $queryParams);
        }

        return $parameters;
    }

    /**
     * Extract path parameter info from docblock (@param annotations)
     */
    protected function getPathParamFromDocblock(?string $controller, string $paramName): array
    {
        if (!$controller || !str_contains($controller, '@')) {
            return [];
        }

        try {
            [$class, $method] = explode('@', $controller);

            // Handle namespace
            if (!str_starts_with($class, 'App\\')) {
                $class = 'App\\Http\\Controllers\\' . $class;
            }

            if (!class_exists($class)) {
                return [];
            }

            $reflection = new \ReflectionClass($class);

            if (!$reflection->hasMethod($method)) {
                return [];
            }

            $methodReflection = $reflection->getMethod($method);
            $docComment = $methodReflection->getDocComment();

            if (!$docComment) {
                return [];
            }

            // Extract @param annotations
            // Format: @param string $slug Product slug
            preg_match_all('/@param\s+(\S+)\s+\$(\w+)\s+(.*)/', $docComment, $matches, PREG_SET_ORDER);

            foreach ($matches as $match) {
                if ($match[2] === $paramName) {
                    return [
                        'type' => $this->normalizeType($match[1]),
                        'description' => trim($match[3]) ?: ucfirst($paramName),
                    ];
                }
            }
        } catch (\Exception $e) {
            // Ignore errors
        }

        return [];
    }

    /**
     * Normalize PHP type to API type
     */
    protected function normalizeType(string $phpType): string
    {
        $typeMap = [
            'int' => 'integer',
            'integer' => 'integer',
            'float' => 'number',
            'double' => 'number',
            'bool' => 'boolean',
            'boolean' => 'boolean',
            'string' => 'string',
            'array' => 'array',
        ];

        // Remove nullable prefix (e.g., ?string -> string)
        $phpType = ltrim($phpType, '?');

        return $typeMap[$phpType] ?? 'string';
    }

    /**
     * Extract query parameters from FormRequest validation rules
     */
    protected function extractQueryParametersFromFormRequest(?string $controller): array
    {
        if (!$controller || !str_contains($controller, '@')) {
            return [];
        }

        try {
            [$class, $method] = explode('@', $controller);

            // Handle namespace
            if (!str_starts_with($class, 'App\\')) {
                $class = 'App\\Http\\Controllers\\' . $class;
            }

            if (!class_exists($class)) {
                return [];
            }

            $reflection = new \ReflectionClass($class);

            if (!$reflection->hasMethod($method)) {
                return [];
            }

            $methodReflection = $reflection->getMethod($method);
            $parameters = $methodReflection->getParameters();

            foreach ($parameters as $param) {
                $type = $param->getType();

                // Check if it's a FormRequest
                if ($type && $type instanceof \ReflectionNamedType) {
                    $typeName = $type->getName();

                    // Check if it extends FormRequest
                    if (is_subclass_of($typeName, \Illuminate\Foundation\Http\FormRequest::class)) {
                        return $this->getQueryParamsFromFormRequest($typeName);
                    }
                }
            }
        } catch (\Exception $e) {
            // Ignore errors
        }

        return [];
    }

    /**
     * Get query parameters from FormRequest rules
     */
    protected function getQueryParamsFromFormRequest(string $formRequestClass): array
    {
        try {
            if (!class_exists($formRequestClass)) {
                return [];
            }

            $reflection = new \ReflectionClass($formRequestClass);

            if (!$reflection->hasMethod('rules')) {
                return [];
            }

            // Create instance to get rules
            $formRequest = app($formRequestClass);
            $rules = $formRequest->rules();

            $queryParams = [];

            foreach ($rules as $field => $rule) {
                // Parse validation rules
                $ruleArray = is_string($rule) ? explode('|', $rule) : $rule;

                $isRequired = false;
                $type = 'string';
                $description = ucfirst(str_replace('_', ' ', $field));

                foreach ($ruleArray as $r) {
                    if ($r === 'required') {
                        $isRequired = true;
                    } elseif (str_starts_with($r, 'integer') || str_starts_with($r, 'numeric')) {
                        $type = 'integer';
                    } elseif (str_starts_with($r, 'boolean')) {
                        $type = 'boolean';
                    } elseif (str_starts_with($r, 'string')) {
                        $type = 'string';
                    }
                }

                // Check if it's optional (sometimes|nullable)
                if (in_array('sometimes', $ruleArray) || in_array('nullable', $ruleArray)) {
                    $isRequired = false;
                }

                $queryParams[] = [
                    'name' => $field,
                    'type' => $type,
                    'required' => $isRequired,
                    'description' => $this->getQueryParamDescription($field),
                    'in' => 'query',
                ];
            }

            return $queryParams;
        } catch (\Exception $e) {
            return [];
        }
    }

    /**
     * Get query parameter description
     */
    protected function getQueryParamDescription(string $param): string
    {
        $descriptions = [
            'page' => 'Page number',
            'per_page' => 'Items per page',
            'search' => 'Search term',
            'category_id' => 'Filter by category ID',
            'subcategory_id' => 'Filter by subcategory ID',
            'childcategory_id' => 'Filter by child category ID',
            'brand_id' => 'Filter by brand ID',
            'min_price' => 'Minimum price',
            'max_price' => 'Maximum price',
            'sort_by' => 'Sort field (created_at, price, name, popularity)',
            'sort_order' => 'Sort direction (asc, desc)',
            'has_variant' => 'Filter by variant (true/false)',
            'in_stock' => 'Filter in stock only (true/false)',
            'special_offer' => 'Filter special offers (true/false)',
        ];

        return $descriptions[$param] ?? ucfirst(str_replace('_', ' ', $param));
    }

    /**
     * Guess parameter type from name
     */
    protected function guessParameterType(string $param): string
    {
        if (str_contains($param, 'id') || str_contains($param, 'Id')) {
            return 'integer';
        }
        if (str_contains($param, 'slug')) {
            return 'string';
        }
        return 'string';
    }

    /**
     * Get parameter description
     */
    protected function getParameterDescription(string $param): string
    {
        $descriptions = [
            'id' => 'Resource ID',
            'slug' => 'Resource slug',
            'productId' => 'Product ID',
            'orderId' => 'Order ID',
            'addressId' => 'Address ID',
            'reviewId' => 'Review ID',
            'categorySlug' => 'Category slug',
            'brandSlug' => 'Brand slug',
        ];

        return $descriptions[$param] ?? ucfirst(str_replace('_', ' ', $param));
    }

    /**
     * Get route description from controller docblock
     */
    protected function getRouteDescription(?string $controller): string
    {
        if (!$controller || !str_contains($controller, '@')) {
            return '';
        }

        try {
            [$class, $method] = explode('@', $controller);

            // Handle namespace
            if (!str_starts_with($class, 'App\\')) {
                $class = 'App\\Http\\Controllers\\' . $class;
            }

            if (!class_exists($class)) {
                return '';
            }

            $reflection = new \ReflectionClass($class);

            if ($reflection->hasMethod($method)) {
                $methodReflection = $reflection->getMethod($method);
                $docComment = $methodReflection->getDocComment();

                if ($docComment) {
                    preg_match('/\*\s*(.+)/', $docComment, $matches);
                    return $matches[1] ?? '';
                }
            }
        } catch (\Exception $e) {
            // Ignore errors - controller might not exist yet
        }

        return '';
    }

    /**
     * Get example request body from controller docblock
     *
     * Looks for @requestExample annotation in method docblock
     *
     * @param string|null $controller Controller string (e.g., "Api\AuthController@register")
     * @return array|null Example body array or null if not found
     */
    protected function getExampleFromDocblock(?string $controller): ?array
    {
        if (!$controller || !str_contains($controller, '@')) {
            return null;
        }

        try {
            [$class, $method] = explode('@', $controller);

            // Handle namespace
            if (!str_starts_with($class, 'App\\')) {
                $class = 'App\\Http\\Controllers\\' . $class;
            }

            if (!class_exists($class)) {
                return null;
            }

            $reflection = new \ReflectionClass($class);

            if ($reflection->hasMethod($method)) {
                $methodReflection = $reflection->getMethod($method);
                $docComment = $methodReflection->getDocComment();

                if ($docComment) {
                    // Extract @requestExample annotation with JSON
                    // Supports both single-line and multi-line JSON
                    if (preg_match('/@requestExample\s+(\{.*?\})/s', $docComment, $matches)) {
                        $json = trim($matches[1]);

                        // Clean up JSON - remove comments and normalize whitespace
                        $json = preg_replace('/\/\*.*?\*\//s', '', $json); // Remove block comments
                        $json = preg_replace('/\/\/.*$/m', '', $json); // Remove line comments
                        $json = preg_replace('/\s+/', ' ', $json); // Normalize whitespace
                        $json = trim($json);

                        // Try to decode JSON
                        $decoded = json_decode($json, true);
                        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                            return $decoded;
                        }
                    }
                }
            }
        } catch (\Exception $e) {
            // Ignore errors - controller might not exist yet or reflection fails
        }

        return null;
    }

    /**
     * Generate example request
     *
     * Priority:
     * 1. @requestExample annotation from controller docblock
     * 2. Hardcoded examples based on path patterns
     * 3. Generated from route parameters
     */
    protected function generateExample(string $method, string $path, array $parameters, ?string $controller = null, ?array $exampleFromDocblock = null): array
    {
        $example = [
            'method' => $method,
            'url' => '/api/v1/' . $path,
            'headers' => [],
            'body' => null,
        ];

        // Add auth header for private routes
        $example['headers']['Content-Type'] = 'application/json';
        $example['headers']['Accept'] = 'application/json';

        // Generate example body for POST/PUT/PATCH
        if (in_array($method, ['POST', 'PUT', 'PATCH'])) {
            $body = null;

            // Priority 1: Use example from docblock if available
            if ($exampleFromDocblock !== null) {
                $body = $exampleFromDocblock;
            }
            // Priority 2: Hardcoded examples for common routes
            elseif (str_contains($path, 'auth/register')) {
                $body = [
                    'name' => 'Test User ' . now()->timestamp,
                    'email' => 'test' . now()->timestamp . '@example.com',
                    'password' => 'password123',
                    'password_confirmation' => 'password123',
                ];
            } elseif (str_contains($path, 'auth/login')) {
                $body = [
                    'email' => 'test@example.com',
                    'password' => 'password123',
                ];
            }
            // Priority 3: Generate from route parameters
            else {
                $body = [];
                foreach ($parameters as $param) {
                    if ($param['type'] === 'integer') {
                        $body[$param['name']] = 1;
                    } else {
                        $body[$param['name']] = 'example-' . $param['name'];
                    }
                }
            }

            $example['body'] = $body;
        }

        return $example;
    }
}

