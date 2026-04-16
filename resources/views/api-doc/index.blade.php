<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BME API Documentation</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            background: #f5f5f5;
            color: #333;
            line-height: 1.6;
        }

        .container {
            display: flex;
            height: 100vh;
            overflow: hidden;
        }

        /* Sidebar */
        .sidebar {
            width: 300px;
            background: #1a1a1a;
            color: #fff;
            overflow-y: auto;
            border-right: 1px solid #333;
        }

        .sidebar-header {
            padding: 20px;
            background: #0d0d0d;
            border-bottom: 1px solid #333;
        }

        .sidebar-header h1 {
            font-size: 20px;
            font-weight: 600;
            margin-bottom: 5px;
        }

        .sidebar-header p {
            font-size: 12px;
            color: #999;
        }

        .sidebar-group {
            margin-bottom: 10px;
        }

        .sidebar-group-title {
            padding: 12px 20px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            color: #999;
            letter-spacing: 0.5px;
        }

        .sidebar-route {
            padding: 10px 20px;
            cursor: pointer;
            border-left: 3px solid transparent;
            transition: all 0.2s;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .sidebar-route:hover {
            background: #2a2a2a;
            border-left-color: #4a9eff;
        }

        .sidebar-route.active {
            background: #2a2a2a;
            border-left-color: #4a9eff;
        }

        .route-method {
            font-size: 10px;
            font-weight: 600;
            padding: 3px 6px;
            border-radius: 3px;
            min-width: 50px;
            text-align: center;
        }

        .method-get { background: #61affe; color: #fff; }
        .method-post { background: #49cc90; color: #fff; }
        .method-put { background: #fca130; color: #fff; }
        .method-delete { background: #f93e3e; color: #fff; }
        .method-patch { background: #50e3c2; color: #fff; }

        .route-path {
            font-size: 13px;
            flex: 1;
            word-break: break-all;
        }

        .route-badge {
            font-size: 9px;
            padding: 2px 6px;
            border-radius: 10px;
            background: #333;
            color: #999;
        }

        .route-badge.public { background: #49cc90; color: #fff; }
        .route-badge.private { background: #f93e3e; color: #fff; }

        /* Main Content */
        .main-content {
            flex: 1;
            overflow-y: auto;
            background: #fff;
        }

        .content-header {
            padding: 30px 40px;
            background: #fff;
            border-bottom: 1px solid #e0e0e0;
            position: sticky;
            top: 0;
            z-index: 10;
            background: #fff;
        }

        .content-header h2 {
            font-size: 28px;
            font-weight: 600;
            margin-bottom: 10px;
        }

        .content-header p {
            color: #666;
            font-size: 14px;
        }

        .content-body {
            padding: 40px;
        }

        .route-section {
            margin-bottom: 40px;
        }

        .route-info {
            background: #f9f9f9;
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 20px;
        }

        .route-method-badge {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 4px;
            font-weight: 600;
            font-size: 14px;
            margin-right: 10px;
        }

        .route-url {
            font-family: 'Monaco', 'Courier New', monospace;
            font-size: 16px;
            color: #333;
            word-break: break-all;
        }

        .route-description {
            margin-top: 15px;
            color: #666;
            font-size: 14px;
        }

        .test-section {
            background: #fff;
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            padding: 25px;
            margin-top: 20px;
        }

        .test-section h3 {
            font-size: 18px;
            margin-bottom: 20px;
            color: #333;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: #333;
            font-size: 14px;
        }

        .form-group input,
        .form-group textarea,
        .form-group select {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 14px;
            font-family: 'Monaco', 'Courier New', monospace;
        }

        .form-group textarea {
            min-height: 150px;
            resize: vertical;
        }

        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 4px;
            font-size: 14px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.2s;
        }

        .btn-primary {
            background: #4a9eff;
            color: #fff;
        }

        .btn-primary:hover {
            background: #3a8eef;
        }

        .response-section {
            margin-top: 20px;
            padding: 20px;
            background: #1a1a1a;
            border-radius: 8px;
            color: #fff;
        }

        .response-section h4 {
            margin-bottom: 15px;
            color: #fff;
        }

        .response-code {
            font-family: 'Monaco', 'Courier New', monospace;
            font-size: 13px;
            white-space: pre-wrap;
            word-break: break-all;
            max-height: 400px;
            overflow-y: auto;
        }

        .response-success {
            border-left: 4px solid #49cc90;
        }

        .response-error {
            border-left: 4px solid #f93e3e;
        }

        .auth-section {
            background: #fff3cd;
            border: 1px solid #ffc107;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 20px;
        }

        .auth-section h4 {
            margin-bottom: 10px;
            color: #856404;
        }

        .auth-section input {
            width: 100%;
            padding: 8px 12px;
            border: 1px solid #ffc107;
            border-radius: 4px;
            font-size: 13px;
            font-family: 'Monaco', 'Courier New', monospace;
        }

        .token-success {
            background: #d4edda;
            border: 1px solid #c3e6cb;
            border-radius: 4px;
            padding: 10px 12px;
            margin-top: 10px;
            color: #155724;
            font-size: 13px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .token-success.hidden {
            display: none;
        }

        .token-copy-btn {
            margin-left: auto;
            padding: 4px 8px;
            background: #28a745;
            color: #fff;
            border: none;
            border-radius: 3px;
            cursor: pointer;
            font-size: 11px;
        }

        .token-copy-btn:hover {
            background: #218838;
        }

        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #999;
        }

        .empty-state h3 {
            font-size: 20px;
            margin-bottom: 10px;
        }

        .loading {
            text-align: center;
            padding: 40px;
            color: #999;
        }

        @media (max-width: 768px) {
            .container {
                flex-direction: column;
            }

            .sidebar {
                width: 100%;
                height: 200px;
            }

            .main-content {
                height: calc(100vh - 200px);
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Sidebar -->
        <div class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <h1>BME API</h1>
                <p>API Documentation & Testing</p>
            </div>
            <div id="sidebar-content">
                <div class="loading">Loading routes...</div>
            </div>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <div class="content-header">
                <h2>API Documentation</h2>
                <p>Select a route from the sidebar to view details and test</p>
            </div>
            <div class="content-body">
                <div class="empty-state" id="empty-state">
                    <h3>Select a Route</h3>
                    <p>Choose an API endpoint from the sidebar to view documentation and test it</p>
                </div>
                <div id="route-content" style="display: none;"></div>
            </div>
        </div>
    </div>

    <script>
        // Use relative URL to avoid CORS issues
        const baseUrl = window.location.origin + '/api/v1';
        let routes = {};
        let authToken = localStorage.getItem('api_token') || '';

        // Load routes on page load
        fetch('/api-doc/routes')
            .then(res => res.json())
            .then(data => {
                routes = data.data;
                renderSidebar();
            })
            .catch(err => {
                console.error('Error loading routes:', err);
                document.getElementById('sidebar-content').innerHTML = 
                    '<div class="empty-state"><h3>Error</h3><p>Failed to load routes</p></div>';
            });

        function renderSidebar() {
            const sidebar = document.getElementById('sidebar-content');
            let html = '';

            for (const [group, groupRoutes] of Object.entries(routes)) {
                html += `<div class="sidebar-group">
                    <div class="sidebar-group-title">${group}</div>`;
                
                groupRoutes.forEach(route => {
                    const methodClass = `method-${route.method.toLowerCase()}`;
                    const badgeClass = route.isPublic ? 'public' : 'private';
                    const badgeText = route.isPublic ? 'PUBLIC' : 'PRIVATE';
                    
                    html += `<div class="sidebar-route" onclick="selectRoute('${group}', ${groupRoutes.indexOf(route)})">
                        <span class="route-method ${methodClass}">${route.method}</span>
                        <span class="route-path">${route.path}</span>
                        <span class="route-badge ${badgeClass}">${badgeText}</span>
                    </div>`;
                });
                
                html += '</div>';
            }

            sidebar.innerHTML = html;
        }

        function selectRoute(group, index) {
            const route = routes[group][index];
            
            // Update active state
            document.querySelectorAll('.sidebar-route').forEach(el => el.classList.remove('active'));
            event.currentTarget.classList.add('active');
            
            // Hide empty state
            document.getElementById('empty-state').style.display = 'none';
            document.getElementById('route-content').style.display = 'block';
            
            // Render route content
            renderRouteContent(route);
        }

        function renderRouteContent(route) {
            // Update authToken from localStorage in case it was updated
            authToken = localStorage.getItem('api_token') || '';
            
            const methodClass = `method-${route.method.toLowerCase()}`;
            const badgeClass = route.isPublic ? 'public' : 'private';
            const badgeText = route.isPublic ? 'PUBLIC' : 'PRIVATE';
            
            let paramsHtml = '';
            let pathParamsHtml = '';
            let queryParamsHtml = '';
            if (route.parameters.length > 0) {
                // Separate path and query parameters
                const pathParams = route.parameters.filter(p => p.in === 'path' || !p.in);
                const queryParams = route.parameters.filter(p => p.in === 'query');
                
                if (pathParams.length > 0 || queryParams.length > 0) {
                    paramsHtml = '<h4 style="margin-top: 15px; margin-bottom: 10px;">Parameters:</h4>';
                    
                    if (pathParams.length > 0) {
                        paramsHtml += '<div style="margin-bottom: 15px;"><strong style="color: #333;">Path Parameters:</strong><ul style="list-style: none; padding-left: 0; margin-top: 8px;">';
                        pathParams.forEach(param => {
                            paramsHtml += `<li style="margin-bottom: 8px;">
                                <code style="background: #e3f2fd; padding: 2px 6px; border-radius: 3px; color: #1976d2;">${param.name}</code>
                                <span style="color: #666; margin-left: 10px;">(${param.type})</span>
                                <span style="color: #999; margin-left: 10px;">- ${param.description}</span>
                                ${param.required ? '<span style="color: #f44336; margin-left: 5px;">*required</span>' : ''}
                            </li>`;
                        });
                        paramsHtml += '</ul></div>';
                        
                        // Create input fields for path parameters
                        pathParamsHtml = '<div class="form-group" style="margin-top: 20px;"><label style="font-weight: 600; margin-bottom: 10px; display: block;">Path Parameters:</label><div style="display: grid; gap: 12px;">';
                        pathParams.forEach(param => {
                            const defaultValue = getDefaultValueForPathParam(param);
                            pathParamsHtml += `
                                <div style="display: flex; align-items: center; gap: 10px;">
                                    <label style="min-width: 150px; font-weight: 500; color: #333;">${param.name}:</label>
                                    <input 
                                        type="${param.type === 'boolean' ? 'checkbox' : param.type === 'integer' ? 'number' : 'text'}" 
                                        id="path-${param.name}" 
                                        data-param-name="${param.name}"
                                        data-param-type="${param.type}"
                                        data-param-in="path"
                                        ${param.type === 'boolean' ? (defaultValue ? 'checked' : '') : `value="${defaultValue}"`}
                                        placeholder="${param.description}"
                                        style="flex: 1; padding: 8px 12px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;"
                                        ${param.required ? 'required' : ''}
                                    />
                                    <span style="color: #999; font-size: 12px; min-width: 60px;">${param.type}</span>
                                </div>
                            `;
                        });
                        pathParamsHtml += '</div></div>';
                    }
                    
                    if (queryParams.length > 0) {
                        paramsHtml += '<div style="margin-bottom: 15px;"><strong style="color: #333;">Query Parameters:</strong><ul style="list-style: none; padding-left: 0; margin-top: 8px;">';
                        queryParams.forEach(param => {
                            paramsHtml += `<li style="margin-bottom: 8px;">
                                <code style="background: #f3e5f5; padding: 2px 6px; border-radius: 3px; color: #7b1fa2;">${param.name}</code>
                                <span style="color: #666; margin-left: 10px;">(${param.type})</span>
                                <span style="color: #999; margin-left: 10px;">- ${param.description}</span>
                                ${param.required ? '<span style="color: #f44336; margin-left: 5px;">*required</span>' : '<span style="color: #4caf50; margin-left: 5px;">optional</span>'}
                            </li>`;
                        });
                        paramsHtml += '</ul></div>';
                        
                        // Create input fields for query parameters
                        queryParamsHtml = '<div class="form-group" style="margin-top: 20px;"><label style="font-weight: 600; margin-bottom: 10px; display: block;">Query Parameters:</label><div style="display: grid; gap: 12px;">';
                        queryParams.forEach(param => {
                            const defaultValue = getDefaultValue(param);
                            queryParamsHtml += `
                                <div style="display: flex; align-items: center; gap: 10px;">
                                    <label style="min-width: 150px; font-weight: 500; color: #333;">${param.name}:</label>
                                    <input 
                                        type="${param.type === 'boolean' ? 'checkbox' : param.type === 'integer' ? 'number' : 'text'}" 
                                        id="query-${param.name}" 
                                        data-param-name="${param.name}"
                                        data-param-type="${param.type}"
                                        data-param-in="query"
                                        ${param.type === 'boolean' ? (defaultValue ? 'checked' : '') : `value="${defaultValue}"`}
                                        placeholder="${param.description}"
                                        style="flex: 1; padding: 8px 12px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;"
                                        ${param.required ? 'required' : ''}
                                    />
                                    <span style="color: #999; font-size: 12px; min-width: 60px;">${param.type}</span>
                                </div>
                            `;
                        });
                        queryParamsHtml += '</div></div>';
                    }
                }
            }
            
            function getDefaultValue(param) {
                if (param.type === 'boolean') {
                    return false;
                }
                if (param.type === 'integer') {
                    if (param.name === 'page') return '1';
                    if (param.name === 'per_page') return '20';
                    return '';
                }
                if (param.name === 'sort_by') return 'created_at';
                if (param.name === 'sort_order') return 'desc';
                return '';
            }
            
            function getDefaultValueForPathParam(param) {
                // Common defaults for path parameters
                if (param.name === 'slug' || param.name.includes('slug')) {
                    return 'example-slug';
                }
                if (param.name === 'id' || param.name.includes('id')) {
                    return '1';
                }
                if (param.type === 'integer') {
                    return '1';
                }
                return '';
            }

            let bodyHtml = '';
            if (route.example.body) {
                bodyHtml = `
                    <div class="form-group">
                        <label>Request Body (JSON)</label>
                        <textarea id="request-body" placeholder="Request body">${JSON.stringify(route.example.body, null, 2)}</textarea>
                    </div>
                `;
            }

            const html = `
                <div class="route-section">
                    <div class="route-info">
                        <span class="route-method-badge ${methodClass}">${route.method}</span>
                        <span class="route-url">${baseUrl}/${route.path}</span>
                        <span class="route-badge ${badgeClass}" style="margin-left: 10px;">${badgeText}</span>
                        ${route.description ? `<div class="route-description">${route.description}</div>` : ''}
                        ${paramsHtml}
                    </div>

                    ${!route.isPublic ? `
                    <div class="auth-section">
                        <h4>🔒 Authentication Required</h4>
                        <div class="form-group">
                            <label>JWT Token</label>
                            <input type="text" id="auth-token" value="${authToken}" placeholder="Enter JWT token or login/register to auto-fill">
                            <div id="token-success" class="token-success hidden">
                                <span>✅ Token saved! It will be used automatically for private routes.</span>
                                <button class="token-copy-btn" onclick="copyToken()">Copy Token</button>
                            </div>
                        </div>
                    </div>
                    ` : ''}

            <div class="test-section">
                <h3>Test API</h3>
                ${pathParamsHtml}
                ${queryParamsHtml}
                ${bodyHtml}
                        <div class="form-group">
                            <button class="btn btn-primary" onclick="testApi(${JSON.stringify(route).replace(/"/g, '&quot;')})">
                                Send Request
                            </button>
                        </div>
                        <div id="response-section"></div>
                    </div>
                </div>
            `;

            document.getElementById('route-content').innerHTML = html;
            
            // After rendering, ensure token input is populated if it exists
            setTimeout(() => {
                const tokenInput = document.getElementById('auth-token');
                if (tokenInput && authToken && !tokenInput.value) {
                    tokenInput.value = authToken;
                }
            }, 100);
        }

        /**
         * Extract token from API response
         * Supports multiple response structures:
         * - { success: true, data: { token: "..." } } (BME API format)
         * - { data: { token: "..." } }
         * - { data: { data: { token: "..." } } }
         * - { token: "..." }
         */
        function extractTokenFromResponse(response, path) {
            // Check if this is an auth endpoint that returns tokens
            const isAuthEndpoint = path.includes('auth/login') || 
                                  path.includes('auth/register') || 
                                  path.includes('auth/refresh');
            
            if (!isAuthEndpoint) {
                return null;
            }

            // Try different response structures
            // Structure: { success: true, data: { token: "..." } } (BME API format)
            if (response.data && response.data.token) {
                return response.data.token;
            }
            
            // Structure: { data: { data: { token: "..." } } }
            if (response.data && response.data.data && response.data.data.token) {
                return response.data.data.token;
            }
            
            // Structure: { token: "..." }
            if (response.token) {
                return response.token;
            }

            return null;
        }

        function copyToken() {
            const tokenInput = document.getElementById('auth-token');
            if (tokenInput && tokenInput.value) {
                tokenInput.select();
                document.execCommand('copy');
                
                // Show temporary feedback
                const btn = event.target;
                const originalText = btn.textContent;
                btn.textContent = 'Copied!';
                btn.style.background = '#218838';
                
                setTimeout(() => {
                    btn.textContent = originalText;
                    btn.style.background = '#28a745';
                }, 2000);
            }
        }

        async function testApi(route) {
            const responseSection = document.getElementById('response-section');
            responseSection.innerHTML = '<div class="loading">Sending request...</div>';

            // Build URL - replace path parameters first
            let url = baseUrl + '/' + route.path;
            
            // Replace path parameters in URL (e.g., {slug} -> actual value)
            if (route.parameters) {
                route.parameters.forEach(param => {
                    if (param.in === 'path' || !param.in) {
                        const input = document.getElementById(`path-${param.name}`);
                        if (input) {
                            let value = '';
                            
                            if (param.type === 'boolean') {
                                value = input.checked ? 'true' : 'false';
                            } else {
                                value = input.value.trim();
                            }
                            
                            // Replace {paramName} in URL with actual value
                            if (value) {
                                url = url.replace(`{${param.name}}`, encodeURIComponent(value));
                            }
                        }
                    }
                });
            }
            
            // Collect query parameters from input fields
            const queryParams = [];
            if (route.parameters) {
                route.parameters.forEach(param => {
                    if (param.in === 'query') {
                        const input = document.getElementById(`query-${param.name}`);
                        if (input) {
                            let value = null;
                            
                            if (param.type === 'boolean') {
                                value = input.checked;
                                // Only add if checked (true)
                                if (value) {
                                    queryParams.push(`${param.name}=true`);
                                }
                            } else {
                                value = input.value.trim();
                                // Only add non-empty values
                                if (value !== '' && value !== null) {
                                    queryParams.push(`${param.name}=${encodeURIComponent(value)}`);
                                }
                            }
                        }
                    }
                });
            }
            
            // Append query string if there are parameters
            if (queryParams.length > 0) {
                url += '?' + queryParams.join('&');
            }
            
            const method = route.method;
            const headers = {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
            };

            // Add auth token for private routes
            if (!route.isPublic) {
                const tokenInput = document.getElementById('auth-token');
                const token = tokenInput ? tokenInput.value : authToken;
                if (token) {
                    headers['Authorization'] = `Bearer ${token}`;
                    // Save to localStorage for persistence
                    localStorage.setItem('api_token', token);
                    // Update global authToken variable
                    authToken = token;
                }
            }

            let body = null;
            if (['POST', 'PUT', 'PATCH'].includes(method)) {
                const bodyInput = document.getElementById('request-body');
                if (bodyInput && bodyInput.value) {
                    try {
                        body = JSON.parse(bodyInput.value);
                    } catch (e) {
                        responseSection.innerHTML = `
                            <div class="response-section response-error">
                                <h4>Error</h4>
                                <div class="response-code">Invalid JSON: ${e.message}</div>
                            </div>
                        `;
                        return;
                    }
                }
            }

            try {
                const options = {
                    method: method,
                    headers: headers,
                };

                if (body) {
                    options.body = JSON.stringify(body);
                }

                const startTime = Date.now();
                const response = await fetch(url, options);
                const endTime = Date.now();
                const responseTime = endTime - startTime;

                const responseData = await response.text();
                let parsedResponse;
                let formattedResponse;
                try {
                    parsedResponse = JSON.parse(responseData);
                    formattedResponse = JSON.stringify(parsedResponse, null, 2);
                } catch {
                    formattedResponse = responseData;
                    parsedResponse = null;
                }

                // Auto-extract and save token from login/register/refresh responses
                if (response.ok && parsedResponse && parsedResponse.success) {
                    const token = extractTokenFromResponse(parsedResponse, route.path);
                    if (token) {
                        authToken = token;
                        localStorage.setItem('api_token', token);
                        
                        // Update token input field if it exists (even if not on current route)
                        const tokenInput = document.getElementById('auth-token');
                        if (tokenInput) {
                            tokenInput.value = token;
                            
                            // Show success message
                            const tokenSuccess = document.getElementById('token-success');
                            if (tokenSuccess) {
                                tokenSuccess.classList.remove('hidden');
                                // Hide after 5 seconds
                                setTimeout(() => {
                                    tokenSuccess.classList.add('hidden');
                                }, 5000);
                            }
                        } else {
                            // If token input doesn't exist (public route), show a notification
                            console.log('Token saved! It will be used automatically for private routes.');
                        }
                    }
                }

                const responseClass = response.ok ? 'response-success' : 'response-error';
                responseSection.innerHTML = `
                    <div class="response-section ${responseClass}">
                        <h4>Response (${response.status} ${response.statusText}) - ${responseTime}ms</h4>
                        <div class="response-code">${formattedResponse}</div>
                    </div>
                `;
            } catch (error) {
                responseSection.innerHTML = `
                    <div class="response-section response-error">
                        <h4>Error</h4>
                        <div class="response-code">${error.message}</div>
                    </div>
                `;
            }
        }
    </script>
</body>
</html>

