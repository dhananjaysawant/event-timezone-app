// Import bootstrap first to set up axios
import './bootstrap';

import { createApp } from 'vue';
import EventsByRegion from './components/Events/EventsByRegion.vue';
import Login from './components/Auth/Login.vue';
import Register from './components/Auth/Register.vue';

// ✅ ADD THIS: Configure axios base URL WITHOUT /api
axios.defaults.baseURL = 'http://localhost:8000/api';
axios.defaults.headers.common['Accept'] = 'application/json';
axios.defaults.headers.common['Content-Type'] = 'application/json';
axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';

// Configure axios interceptors for better error handling
axios.interceptors.response.use(
    response => response,
    error => {
        if (error.response?.status === 401) {
            // Token expired or invalid
            localStorage.removeItem('token');
            delete axios.defaults.headers.common['Authorization'];
            console.log('Session expired, please login again');
        }
        return Promise.reject(error);
    }
);

// Configure auth token from localStorage
const token = localStorage.getItem('token');
if (token) {
    axios.defaults.headers.common['Authorization'] = `Bearer ${token}`;
}

// Create Vue app WITH a template and state management
const app = createApp({
    data() {
        return {
            currentView: 'events', // 'events', 'login', or 'register'
            isAuthenticated: !!localStorage.getItem('token'),
            user: null
        };
    },
    computed: {
        currentComponent() {
            switch (this.currentView) {
                case 'login': return 'Login';
                case 'register': return 'Register';
                default: return 'EventsByRegion';
            }
        }
    },
    methods: {
        setView(view) {
            this.currentView = view;
        },
        handleLoginSuccess(userData) {
            this.isAuthenticated = true;
            this.user = userData;
            this.currentView = 'events';
            
            // Update axios headers
            const token = localStorage.getItem('token');
            if (token) {
                axios.defaults.headers.common['Authorization'] = `Bearer ${token}`;
            }
        },
        handleRegisterSuccess(userData) {
            // After registration, redirect to login
            this.currentView = 'login';
        },
        logout() {
            // Call logout API if available
            if (this.isAuthenticated) {
                axios.post('/api/logout').catch(() => {});
            }
            
            localStorage.removeItem('token');
            delete axios.defaults.headers.common['Authorization'];
            this.isAuthenticated = false;
            this.user = null;
            this.currentView = 'events';
        }
    },
    mounted() {
        // If user has token but we're on login/register page, redirect to events
        if (this.isAuthenticated && (this.currentView === 'login' || this.currentView === 'register')) {
            this.currentView = 'events';
        }
        
        // Optional: Fetch user data if authenticated
        if (this.isAuthenticated) {
            axios.get('/api/user')
                .then(response => {
                    this.user = response.data;
                })
                .catch((error) => {
                    console.error('Failed to fetch user:', error);
                    // Token might be invalid, logout
                    if (error.response?.status === 401) {
                        this.logout();
                    }
                });
        }
    },
    template: `
        <div id="app-container">
            <!-- Navigation -->
            <nav style="padding: 15px; background: #f8f9fa; border-bottom: 1px solid #ddd; margin-bottom: 20px;">
                <div style="display: flex; justify-content: space-between; align-items: center; max-width: 1200px; margin: 0 auto;">
                    <div>
                        <button 
                            @click="setView('events')"
                            :style="{ fontWeight: currentView === 'events' ? 'bold' : 'normal' }"
                            style="margin-right: 10px; padding: 8px 16px; background: #007bff; color: white; border: none; border-radius: 4px; cursor: pointer;">
                            Events
                        </button>
                    </div>
                    
                    <div v-if="!isAuthenticated">
                        <button 
                            @click="setView('login')"
                            :style="{ fontWeight: currentView === 'login' ? 'bold' : 'normal' }"
                            style="margin-right: 10px; padding: 8px 16px; background: #28a745; color: white; border: none; border-radius: 4px; cursor: pointer;">
                            Login
                        </button>
                        <button 
                            @click="setView('register')"
                            :style="{ fontWeight: currentView === 'register' ? 'bold' : 'normal' }"
                            style="padding: 8px 16px; background: #17a2b8; color: white; border: none; border-radius: 4px; cursor: pointer;">
                            Register
                        </button>
                    </div>
                    
                    <div v-else>
                        <span style="margin-right: 15px;">
                            👋 Welcome, {{ user?.name || 'User' }}
                        </span>
                        <button 
                            @click="logout"
                            style="padding: 8px 16px; background: #dc3545; color: white; border: none; border-radius: 4px; cursor: pointer;">
                            Logout
                        </button>
                    </div>
                </div>
            </nav>
            
            <!-- Main Content Area -->
            <main style="max-width: 1200px; margin: 0 auto; padding: 0 20px;">
                <component 
                    :is="currentComponent" 
                    @login-success="handleLoginSuccess"
                    @register-success="handleRegisterSuccess"
                    @switch-to-login="setView('login')"
                />
            </main>
        </div>
    `
});

// Register all components
app.component('EventsByRegion', EventsByRegion);
app.component('Login', Login);
app.component('Register', Register);

// Mount the app
app.mount('#app');

// Show app container
document.getElementById('app').style.display = 'block';

// Hide loading overlay
const loadingEl = document.getElementById('loading-overlay');
if (loadingEl) {
    loadingEl.style.display = 'none';
}