/**
 * We'll load the axios HTTP library which allows us to easily issue requests
 * to our Laravel back-end.
 */

import axios from 'axios';

// Set default axios instance
window.axios = axios;

// Set default headers
window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';
window.axios.defaults.headers.common['Accept'] = 'application/json';
window.axios.defaults.headers.common['Content-Type'] = 'application/json';

// Set base URL for API requests
// window.axios.defaults.baseURL = '/api';

// Add a request interceptor to include token and timezone
window.axios.interceptors.request.use(
    function (config) {
        // Get token from localStorage
        const token = localStorage.getItem('token');
        if (token) {
            config.headers['Authorization'] = `Bearer ${token}`;
        }
        
        // Get user's timezone from browser
        const userTimezone = Intl.DateTimeFormat().resolvedOptions().timeZone;
        
        // Add timezone to all API requests
        if (userTimezone) {
            config.headers['X-Timezone'] = userTimezone;
            
            // If it's a GET request, add timezone as a query parameter
            if (config.method === 'get' && !config.params?.timezone) {
                config.params = {
                    ...config.params,
                    timezone: userTimezone
                };
            }
        }
        
        // Add CSRF token if it exists
        const csrfToken = document.querySelector('meta[name="csrf-token"]');
        if (csrfToken) {
            config.headers['X-CSRF-TOKEN'] = csrfToken.getAttribute('content');
        }
        
        return config;
    },
    function (error) {
        return Promise.reject(error);
    }
);

// Add a response interceptor for error handling
window.axios.interceptors.response.use(
    function (response) {
        return response;
    },
    function (error) {
        // Handle 401 Unauthorized (token expired)
        if (error.response && error.response.status === 401) {
            localStorage.removeItem('token');
            localStorage.removeItem('user');
            window.location.reload();
        }
        
        return Promise.reject(error);
    }
);

// Export for ES modules if needed
export { axios };