<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Event Timezone Manager</title>
    
    <!-- CSRF Token -->
    <meta name="csrf-token" content="{{ csrf_token() }}">
    
    <!-- Laravel Mix compiled CSS -->
    <link rel="stylesheet" href="{{ mix('css/app.css') }}">
    
    <style>
        /* Loading overlay */
        #loading-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            z-index: 9999;
            font-family: -apple-system, BlinkMacSystemFont, sans-serif;
        }
        
        .loading-spinner {
            width: 60px;
            height: 60px;
            border: 5px solid rgba(255, 255, 255, 0.3);
            border-top: 5px solid white;
            border-radius: 50%;
            animation: spin 1s linear infinite;
            margin-bottom: 20px;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
        .loading-text {
            color: white;
            font-size: 20px;
            font-weight: 500;
            margin-bottom: 10px;
        }
        
        .loading-subtext {
            color: rgba(255, 255, 255, 0.8);
            font-size: 14px;
        }
        
        /* App container */
        #app {
            display: none;
        }
    </style>
</head>
<body>
    <!-- Loading overlay -->
    <div id="loading-overlay">
        <div class="loading-spinner"></div>
        <div class="loading-text">Loading Event Manager</div>
        <div class="loading-subtext">Please wait...</div>
    </div>
    
    <!-- Main app container -->
    <div id="app">
        <EventsByRegion />
    </div>
    
    <!-- Laravel Mix compiled JavaScript -->
    <script src="{{ mix('js/app.js') }}"></script>
    
    <script>
        // Global error handler
        window.addEventListener('error', function(e) {
            console.error('Application error:', e.error);
            const loadingEl = document.getElementById('loading-overlay');
            if (loadingEl) {
                loadingEl.innerHTML = `
                    <div style="text-align: center; padding: 40px; max-width: 500px;">
                        <h2 style="color: white; margin-bottom: 20px;">❌ Application Error</h2>
                        <div style="background: rgba(255, 255, 255, 0.1); padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                            <p style="color: rgba(255, 255, 255, 0.9); margin-bottom: 10px;">${e.error.message || 'An error occurred'}</p>
                            <p style="color: rgba(255, 255, 255, 0.7); font-size: 14px;">Check browser console for details</p>
                        </div>
                        <button onclick="location.reload()" style="
                            background: white;
                            color: #667eea;
                            border: none;
                            padding: 12px 24px;
                            border-radius: 8px;
                            cursor: pointer;
                            font-size: 14px;
                            font-weight: 500;
                        ">Reload Application</button>
                    </div>
                `;
            }
        });
    </script>
</body>
</html>