<template>
    <div class="events-region-container">
        <!-- Header with User Info -->
        <header class="header">
            <div class="header-content">
                <h1>🌍 Regional Events Manager</h1>
                <div class="user-info" v-if="user">
                    <div class="user-badge">
                        <span class="user-avatar">👤</span>
                        <div class="user-details">
                            <strong>{{ user.name }}</strong>
                            <span class="user-region">Region: {{ user.region }}</span>
                            <span class="user-timezone">{{ user.timezone }}</span>
                        </div>
                    </div>
                    <button @click="logout" class="btn btn-secondary btn-sm">Logout</button>
                </div>
                <div class="user-info" v-else>
                    <button @click="showAuth = true" class="btn btn-primary">Login/Register</button>
                </div>
            </div>
        </header>

        <!-- Auth Modal -->
        <div v-if="showAuth" class="auth-modal">
            <div class="auth-modal-content">
                <div class="auth-modal-header">
                    <h3>Authentication</h3>
                    <button @click="showAuth = false" class="btn-icon">✕</button>
                </div>
                <div class="auth-tabs">
                    <button 
                        @click="authMode = 'login'" 
                        :class="{ active: authMode === 'login' }"
                        class="auth-tab"
                    >
                        Login
                    </button>
                    <button 
                        @click="authMode = 'register'" 
                        :class="{ active: authMode === 'register' }"
                        class="auth-tab"
                    >
                        Register
                    </button>
                </div>
                <Login v-if="authMode === 'login'" @switch="authMode = $event" @logged-in="handleLogin" />
                <Register v-else @switch="authMode = $event" @registered="handleLogin" />
            </div>
        </div>

        <!-- Region Selector -->
        <div class="region-selector">
            <div class="region-cards">
                <div class="region-card all-region" 
                     @click="selectRegion('all')"
                     :class="{ 'active': selectedRegion === 'all' }">
                    <div class="region-icon">🌐</div>
                    <div class="region-info">
                        <h4>All Regions</h4>
                        <p>{{ totalEvents }} events</p>
                    </div>
                </div>
                
                <div 
                    v-for="region in allRegions" 
                    :key="region.name"
                    @click="selectRegion(region.name)"
                    :class="{
                        'region-card': true,
                        'active': selectedRegion === region.name,
                        'user-region': user && region.name === user.region
                    }"
                >
                    <div class="region-icon">
                        {{ getRegionIcon(region.name) }}
                    </div>
                    <div class="region-info">
                        <h4>{{ region.name }}</h4>
                        <p>{{ region.count }} events</p>
                        <span v-if="user && region.name === user.region" class="your-region-badge">
                            Your Region
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <!-- Filters -->
            <div class="filters-card">
                <div class="filters-header">
                    <h3>🔍 Filters</h3>
                    <button @click="resetFilters" class="btn btn-secondary btn-sm">Reset</button>
                </div>
                <div class="filters-body">
                    <div class="filter-group">
                        <label>Category</label>
                        <select v-model="filters.category" @change="fetchEvents" class="filter-select">
                            <option value="">All Categories</option>
                            <option v-for="cat in categories" :key="cat" :value="cat">{{ cat }}</option>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label>Search</label>
                        <input 
                            v-model="filters.search" 
                            @input="debounceFetch"
                            type="text" 
                            placeholder="Search events..."
                            class="filter-input"
                        />
                    </div>
                    <div class="filter-group">
                        <label>Date Range</label>
                        <div class="date-range">
                            <input 
                                v-model="filters.date_from" 
                                type="date" 
                                class="filter-input"
                                @change="fetchEvents"
                            />
                            <span>to</span>
                            <input 
                                v-model="filters.date_to" 
                                type="date" 
                                class="filter-input"
                                @change="fetchEvents"
                            />
                        </div>
                    </div>
                </div>
            </div>

            <!-- Events List -->
            <div class="events-list-container">
                <div class="events-header">
                    <h2>
                        {{ selectedRegion === 'all' ? 'All Events' : selectedRegion + ' Events' }}
                        <span class="events-count">({{ events.length }} events)</span>
                    </h2>
                    <div class="view-controls">
                        <button 
                            @click="viewMode = 'grid'" 
                            :class="{ active: viewMode === 'grid' }"
                            class="view-btn"
                        >
                            ▦ Grid
                        </button>
                        <button 
                            @click="viewMode = 'list'" 
                            :class="{ active: viewMode === 'list' }"
                            class="view-btn"
                        >
                            ☰ List
                        </button>
                    </div>
                </div>

                <!-- Loading State -->
                <div v-if="loading" class="loading-state">
                    <div class="spinner"></div>
                    <p>Loading events...</p>
                </div>

                <!-- Error State -->
                <div v-else-if="error" class="error-state">
                    <div class="error-icon">⚠️</div>
                    <h3>Error Loading Events</h3>
                    <p>{{ error }}</p>
                    <button @click="fetchEvents" class="btn btn-secondary">Try Again</button>
                </div>

                <!-- No Events -->
                <div v-else-if="events.length === 0" class="empty-state">
                    <div class="empty-icon">📅</div>
                    <h3>No Events Found</h3>
                    <p>No events found for the selected filters.</p>
                    <button @click="resetFilters" class="btn btn-primary">Clear Filters</button>
                </div>

                <!-- Events Grid/List -->
                <div v-else class="events-display" :class="viewMode">
                    <div 
                        v-for="event in events" 
                        :key="event.id"
                        class="event-item"
                        :class="event.visibility"
                    >
                        <div class="event-header">
                            <span class="event-category">{{ event.category }}</span>
                            <span class="event-visibility" :title="event.visibility + ' event'">
                                {{ event.visibility === 'public' ? '🌍' : 
                                   event.visibility === 'regional' ? '📍' : '🔒' }}
                            </span>
                        </div>
                        
                        <div class="event-body">
                            <h4 class="event-title">{{ event.title }}</h4>
                            <p class="event-description">{{ event.description }}</p>
                            
                            <div class="event-details">
                                <div class="detail-item">
                                    <span class="detail-label">📅 Start:</span>
                                    <span class="detail-value">{{ formatEventTime(event.formatted.start) }}</span>
                                </div>
                                <div class="detail-item">
                                    <span class="detail-label">⏰ End:</span>
                                    <span class="detail-value">{{ formatEventTime(event.formatted.end) }}</span>
                                </div>
                                <div class="detail-item">
                                    <span class="detail-label">⏱️ Duration:</span>
                                    <span class="detail-value">{{ event.formatted.duration }}</span>
                                </div>
                            </div>
                        </div>
                        
                        <div class="event-footer">
                            <div class="event-meta">
                                <span class="event-region" :title="event.region">
                                    {{ getRegionIcon(event.region) }} {{ event.region || 'Global' }}
                                </span>
                                <span class="event-timezone">{{ event.timezone }}</span>
                            </div>
                            <div class="event-organizer" v-if="event.user">
                                <span class="organizer-avatar">👤</span>
                                <span class="organizer-name">{{ event.user.name }}</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Stats -->
                <div class="stats-card">
                    <h4>📊 Event Statistics</h4>
                    <div class="stats-grid">
                        <div class="stat-item">
                            <span class="stat-label">Total Events</span>
                            <span class="stat-value">{{ stats.total }}</span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-label">Your Region Events</span>
                            <span class="stat-value">{{ userRegionCount }}</span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-label">Upcoming</span>
                            <span class="stat-value">{{ stats.upcoming }}</span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-label">Categories</span>
                            <span class="stat-value">{{ categories.length }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Create Event Modal -->
        <div v-if="showCreateModal" class="modal-overlay">
            <div class="modal-content">
                <div class="modal-header">
                    <h3>➕ Create New Event</h3>
                    <button @click="showCreateModal = false" class="btn-icon">✕</button>
                </div>
                <div class="modal-body">
                    <form @submit.prevent="createEvent" class="event-form">
                        <div class="form-group">
                            <label>Event Title *</label>
                            <input v-model="newEvent.title" type="text" required class="form-input" />
                        </div>
                        
                        <div class="form-group">
                            <label>Description</label>
                            <textarea v-model="newEvent.description" rows="3" class="form-input"></textarea>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label>Category</label>
                                <select v-model="newEvent.category" class="form-input">
                                    <option value="">Select Category</option>
                                    <option v-for="cat in categories" :key="cat" :value="cat">{{ cat }}</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Visibility</label>
                                <select v-model="newEvent.visibility" class="form-input">
                                    <option value="public">🌍 Public</option>
                                    <option value="regional">📍 Regional</option>
                                    <option value="private">🔒 Private</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label>Start Time *</label>
                                <input v-model="newEvent.start_time" type="datetime-local" required class="form-input" />
                            </div>
                            <div class="form-group">
                                <label>End Time *</label>
                                <input v-model="newEvent.end_time" type="datetime-local" required class="form-input" />
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label>Timezone *</label>
                                <select v-model="newEvent.timezone" required class="form-input">
                                    <option value="">Select Timezone</option>
                                    <option v-for="tz in timezones" :key="tz" :value="tz">
                                        {{ formatTimezone(tz) }}
                                    </option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Region</label>
                                <select v-model="newEvent.region" class="form-input">
                                    <option value="">Auto (Your Region)</option>
                                    <option v-for="region in allRegions" :key="region.name" :value="region.name">
                                        {{ region.name }}
                                    </option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="form-actions">
                            <button type="button" @click="showCreateModal = false" class="btn btn-secondary">
                                Cancel
                            </button>
                            <button type="submit" :disabled="creating" class="btn btn-primary">
                                {{ creating ? 'Creating...' : 'Create Event' }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Create Event Button -->
        <button 
            v-if="user"
            @click="showCreateModal = true"
            class="create-event-btn"
            title="Create New Event"
        >
            ➕
        </button>
    </div>
</template>

<script>
import { ref, computed, onMounted, onUnmounted } from 'vue';
import Login from '../Auth/Login.vue'; 
import Register from '../Auth/Register.vue'; 


export default {
    name: 'EventsByRegion',
    
    components: {
        Login,
        Register
    },
    
    setup() {
        // State
        const user = ref(JSON.parse(localStorage.getItem('user')) || null);
        const events = ref([]);
        const loading = ref(false);
        const creating = ref(false);
        const error = ref('');
        
        // UI State
        const showAuth = ref(false);
        const showCreateModal = ref(false);
        const authMode = ref('login');
        const selectedRegion = ref('all');
        const viewMode = ref('grid');
        
        // Data
        const allRegions = ref([]);
        const categories = ref([]);
        const timezones = ref([]);
        const stats = ref({
            total: 0,
            by_region: {},
            by_category: {},
            upcoming: 0
        });
        
        // Filters
        const filters = ref({
            category: '',
            search: '',
            date_from: '',
            date_to: ''
        });
        
        // New Event Form
        const newEvent = ref({
            title: '',
            description: '',
            start_time: '',
            end_time: '',
            timezone: user.value?.timezone || 'UTC',
            region: user.value?.region || '',
            category: '',
            visibility: 'public'
        });
        
        // Computed Properties
        const totalEvents = computed(() => {
            return Object.values(stats.value.by_region).reduce((sum, count) => sum + count, 0);
        });
        
        const userRegionCount = computed(() => {
            if (!user.value?.region) return 0;
            return stats.value.by_region[user.value.region] || 0;
        });
        
        // Methods
        const getRegionIcon = (region) => {
            const icons = {
                'North America': '🇺🇸',
                'Europe': '🇪🇺',
                'Asia': '🌏',
                'Australia': '🇦🇺',
                'Africa': '🌍',
                'South America': '🇧🇷',
                'Middle East': '🕌',
                'Global': '🌐'
            };
            return icons[region] || '📍';
        };
        
        const formatTimezone = (tz) => {
            return tz.replace(/_/g, ' ').replace(/\//g, ' - ');
        };
        
        const formatEventTime = (date) => {
            if (!date) return 'N/A';
            const d = new Date(date);
            return d.toLocaleString('en-US', {
                weekday: 'short',
                month: 'short',
                day: 'numeric',
                hour: '2-digit',
                minute: '2-digit'
            });
        };
        
        const fetchRegions = async () => {
            try {
                const response = await axios.get('/regions');
                if (response.data.success) {
                    allRegions.value = Object.entries(response.data.stats).map(([name, count]) => ({
                        name,
                        count
                    }));
                    stats.value.by_region = response.data.stats;
                }
            } catch (err) {
                console.error('Error fetching regions:', err);
            }
        };
        
        const fetchCategories = async () => {
            try {
                const response = await axios.get('/categories');
                if (response.data.success) {
                    categories.value = response.data.categories;
                }
            } catch (err) {
                console.error('Error fetching categories:', err);
            }
        };
        
        const fetchEvents = async () => {
            loading.value = true;
            error.value = '';
            
            try {
                const params = {
                    ...filters.value,
                    region: selectedRegion.value === 'all' ? '' : selectedRegion.value
                };
                
                // Remove empty filters
                Object.keys(params).forEach(key => {
                    if (!params[key]) delete params[key];
                });
                
                const response = await axios.get('/events', { params });
                
                if (response.data.success) {
                    events.value = response.data.events;
                    stats.value = response.data.stats;
                } else {
                    error.value = response.data.message || 'Failed to load events';
                }
            } catch (err) {
                console.error('Error fetching events:', err);
                error.value = err.response?.data?.message || 'Network error. Please try again.';
            } finally {
                loading.value = false;
            }
        };
        
        const debounceFetch = (() => {
            let timeout;
            return () => {
                clearTimeout(timeout);
                timeout = setTimeout(fetchEvents, 500);
            };
        })();
        
        const selectRegion = (region) => {
            selectedRegion.value = region;
            fetchEvents();
        };
        
        const resetFilters = () => {
            filters.value = {
                category: '',
                search: '',
                date_from: '',
                date_to: ''
            };
            fetchEvents();
        };
        
        const loadTimezones = () => {
            timezones.value = Intl.supportedValuesOf('timeZone').sort();
        };
        
        const createEvent = async () => {
            if (!newEvent.value.title || !newEvent.value.start_time || !newEvent.value.end_time) {
                alert('Please fill all required fields');
                return;
            }
            
            creating.value = true;
            
            try {
                // Set default region to user's region if not specified
                if (!newEvent.value.region && user.value) {
                    newEvent.value.region = user.value.region;
                }
                
                const response = await axios.post('/events', newEvent.value);
                
                if (response.data.success) {
                    alert('Event created successfully!');
                    showCreateModal.value = false;
                    
                    // Reset form
                    newEvent.value = {
                        title: '',
                        description: '',
                        start_time: '',
                        end_time: '',
                        timezone: user.value?.timezone || 'UTC',
                        region: user.value?.region || '',
                        category: '',
                        visibility: 'public'
                    };
                    
                    // Refresh data
                    fetchEvents();
                    fetchRegions();
                } else {
                    alert(response.data.message || 'Failed to create event');
                }
            } catch (err) {
                console.error('Error creating event:', err);
                const errorMsg = err.response?.data?.message || 'Failed to create event. Please try again.';
                alert(errorMsg);
            } finally {
                creating.value = false;
            }
        };
        
        const handleLogin = (loggedInUser) => {
            user.value = loggedInUser;
            showAuth.value = false;
            
            // Update new event defaults
            newEvent.value.timezone = loggedInUser.timezone;
            newEvent.value.region = loggedInUser.region;
            
            // Refresh events
            fetchEvents();
            fetchRegions();
        };
        
        const logout = async () => {
            try {
                await axios.post('/logout');
                localStorage.removeItem('token');
                localStorage.removeItem('user');
                user.value = null;
                
                // Reset filters
                selectedRegion.value = 'all';
                resetFilters();
                
                // Refresh data
                fetchEvents();
                fetchRegions();
            } catch (err) {
                console.error('Error logging out:', err);
            }
        };
        
        // Initialize axios with token
        const initAxios = () => {
            const token = localStorage.getItem('token');
            if (token) {
                axios.defaults.headers.common['Authorization'] = `Bearer ${token}`;
            }
        };
        
        // Lifecycle
        onMounted(() => {
            initAxios();
            loadTimezones();
            fetchRegions();
            fetchCategories();
            fetchEvents();
            
            // Auto-detect user region if not logged in
            if (!user.value) {
                axios.get('/detect-region').then(response => {
                    if (response.data.success) {
                        newEvent.value.timezone = response.data.detected_info.timezone;
                        newEvent.value.region = response.data.detected_info.region;
                    }
                });
            }
        });
        
        return {
            // State
            user,
            events,
            loading,
            creating,
            error,
            showAuth,
            showCreateModal,
            authMode,
            selectedRegion,
            viewMode,
            allRegions,
            categories,
            timezones,
            stats,
            filters,
            newEvent,
            
            // Computed
            totalEvents,
            userRegionCount,
            
            // Methods
            getRegionIcon,
            formatTimezone,
            formatEventTime,
            fetchEvents,
            debounceFetch,
            selectRegion,
            resetFilters,
            createEvent,
            handleLogin,
            logout
        };
    }
};
</script>

<style scoped>
/* Container */
.events-region-container {
    min-height: 100vh;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    padding: 20px;
}

/* Header */
.header {
    background: rgba(255, 255, 255, 0.95);
    backdrop-filter: blur(10px);
    border-radius: 15px;
    padding: 20px 30px;
    margin-bottom: 30px;
    box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
}

.header-content {
    display: flex;
    justify-content: space-between;
    align-items: center;
    max-width: 1400px;
    margin: 0 auto;
}

.header h1 {
    font-size: 2rem;
    color: #2d3748;
    margin: 0;
    background: linear-gradient(45deg, #667eea, #764ba2);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
}

/* User Info */
.user-info {
    display: flex;
    align-items: center;
    gap: 20px;
}

.user-badge {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 10px 16px;
    background: #f7fafc;
    border-radius: 12px;
    border: 1px solid #e2e8f0;
}

.user-avatar {
    font-size: 24px;
}

.user-details {
    display: flex;
    flex-direction: column;
}

.user-details strong {
    color: #2d3748;
    font-size: 14px;
}

.user-region, .user-timezone {
    font-size: 12px;
    color: #718096;
}

/* Auth Modal */
.auth-modal {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(0, 0, 0, 0.5);
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 1000;
    backdrop-filter: blur(4px);
}

.auth-modal-content {
    background: white;
    border-radius: 20px;
    width: 90%;
    max-width: 400px;
    max-height: 90vh;
    overflow-y: auto;
    box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
}

.auth-modal-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 20px 24px;
    border-bottom: 1px solid #e2e8f0;
}

.auth-modal-header h3 {
    margin: 0;
    color: #2d3748;
}

.btn-icon {
    background: none;
    border: none;
    font-size: 20px;
    cursor: pointer;
    color: #718096;
    padding: 4px;
    border-radius: 4px;
}

.btn-icon:hover {
    background: #f7fafc;
    color: #4a5568;
}

.auth-tabs {
    display: flex;
    border-bottom: 1px solid #e2e8f0;
}

.auth-tab {
    flex: 1;
    padding: 16px;
    background: none;
    border: none;
    cursor: pointer;
    font-size: 14px;
    font-weight: 500;
    color: #718096;
    transition: all 0.3s;
}

.auth-tab.active {
    color: #667eea;
    border-bottom: 2px solid #667eea;
}

.auth-tab:hover:not(.active) {
    background: #f7fafc;
}

/* Region Selector */
.region-selector {
    max-width: 1400px;
    margin: 0 auto 30px;
}

.region-cards {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 20px;
}

.region-card {
    background: rgba(255, 255, 255, 0.95);
    border-radius: 15px;
    padding: 20px;
    cursor: pointer;
    transition: all 0.3s ease;
    border: 2px solid transparent;
    backdrop-filter: blur(10px);
    display: flex;
    align-items: center;
    gap: 15px;
}

.region-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 15px 30px rgba(0, 0, 0, 0.15);
    border-color: #667eea;
}

.region-card.active {
    border-color: #667eea;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
}

.region-card.user-region {
    border-color: #48bb78;
}

.region-icon {
    font-size: 32px;
}

.region-info h4 {
    margin: 0 0 8px 0;
    font-size: 16px;
}

.region-info p {
    margin: 0;
    font-size: 14px;
    color: #718096;
}

.region-card.active .region-info p {
    color: rgba(255, 255, 255, 0.9);
}

.your-region-badge {
    display: inline-block;
    background: #48bb78;
    color: white;
    padding: 4px 8px;
    border-radius: 12px;
    font-size: 11px;
    margin-top: 8px;
}

.all-region .region-icon {
    font-size: 36px;
}

/* Main Content */
.main-content {
    display: grid;
    grid-template-columns: 300px 1fr;
    gap: 30px;
    max-width: 1400px;
    margin: 0 auto;
}

/* Filters Card */
.filters-card {
    background: rgba(255, 255, 255, 0.95);
    border-radius: 15px;
    padding: 24px;
    backdrop-filter: blur(10px);
    align-self: start;
}

.filters-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
}

.filters-header h3 {
    margin: 0;
    color: #2d3748;
    font-size: 18px;
}

.filter-group {
    margin-bottom: 20px;
}

.filter-group label {
    display: block;
    margin-bottom: 8px;
    font-size: 14px;
    color: #4a5568;
    font-weight: 500;
}

.filter-select, .filter-input {
    width: 100%;
    padding: 10px 14px;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    font-size: 14px;
    background: white;
    transition: border-color 0.3s;
}

.filter-select:focus, .filter-input:focus {
    outline: none;
    border-color: #667eea;
    box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
}

.date-range {
    display: flex;
    align-items: center;
    gap: 10px;
}

.date-range span {
    color: #718096;
    font-size: 14px;
}

/* Events List Container */
.events-list-container {
    background: rgba(255, 255, 255, 0.95);
    border-radius: 15px;
    padding: 24px;
    backdrop-filter: blur(10px);
}

.events-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 24px;
    padding-bottom: 16px;
    border-bottom: 1px solid #e2e8f0;
}

.events-header h2 {
    margin: 0;
    color: #2d3748;
    font-size: 24px;
}

.events-count {
    font-size: 16px;
    color: #718096;
    font-weight: normal;
    margin-left: 8px;
}

.view-controls {
    display: flex;
    gap: 8px;
    background: #f7fafc;
    padding: 4px;
    border-radius: 8px;
}

.view-btn {
    padding: 8px 16px;
    border: none;
    background: none;
    cursor: pointer;
    border-radius: 6px;
    font-size: 14px;
    color: #718096;
    transition: all 0.3s;
}

.view-btn.active {
    background: white;
    color: #667eea;
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
}

/* Events Display */
.events-display.grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
    gap: 24px;
}

.events-display.list {
    display: flex;
    flex-direction: column;
    gap: 16px;
}

.events-display.list .event-item {
    display: flex;
    align-items: center;
    padding: 20px;
}

.events-display.list .event-body {
    flex: 1;
}

.events-display.list .event-header,
.events-display.list .event-footer {
    width: auto;
}

.event-item {
    background: white;
    border-radius: 12px;
    padding: 20px;
    box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
    transition: all 0.3s;
    border: 1px solid #e2e8f0;
}

.event-item:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 16px rgba(0, 0, 0, 0.1);
    border-color: #667eea;
}

.event-item.public {
    border-left: 4px solid #48bb78;
}

.event-item.regional {
    border-left: 4px solid #ed8936;
}

.event-item.private {
    border-left: 4px solid #e53e3e;
}

.event-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 15px;
}

.event-category {
    background: #f7fafc;
    color: #4a5568;
    padding: 4px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 500;
}

.event-visibility {
    font-size: 18px;
}

.event-body {
    margin-bottom: 20px;
}

.event-title {
    margin: 0 0 12px 0;
    color: #2d3748;
    font-size: 18px;
    line-height: 1.4;
}

.event-description {
    margin: 0 0 16px 0;
    color: #718096;
    font-size: 14px;
    line-height: 1.5;
}

.event-details {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 12px;
}

.detail-item {
    display: flex;
    flex-direction: column;
    gap: 4px;
}

.detail-label {
    font-size: 12px;
    color: #a0aec0;
    font-weight: 500;
}

.detail-value {
    font-size: 14px;
    color: #4a5568;
    font-weight: 500;
}

.event-footer {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding-top: 16px;
    border-top: 1px solid #e2e8f0;
}

.event-meta {
    display: flex;
    align-items: center;
    gap: 16px;
}

.event-region {
    display: flex;
    align-items: center;
    gap: 6px;
    font-size: 13px;
    color: #4a5568;
    background: #f7fafc;
    padding: 4px 12px;
    border-radius: 20px;
}

.event-timezone {
    font-size: 12px;
    color: #a0aec0;
    background: #f7fafc;
    padding: 4px 12px;
    border-radius: 20px;
}

.event-organizer {
    display: flex;
    align-items: center;
    gap: 8px;
}

.organizer-avatar {
    font-size: 16px;
}

.organizer-name {
    font-size: 13px;
    color: #4a5568;
}

/* Stats Card */
.stats-card {
    background: white;
    border-radius: 12px;
    padding: 20px;
    margin-top: 30px;
    border: 1px solid #e2e8f0;
}

.stats-card h4 {
    margin: 0 0 20px 0;
    color: #2d3748;
    font-size: 18px;
}

.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
    gap: 20px;
}

.stat-item {
    display: flex;
    flex-direction: column;
    align-items: center;
    padding: 16px;
    background: #f7fafc;
    border-radius: 10px;
    transition: all 0.3s;
}

.stat-item:hover {
    background: #edf2f7;
    transform: translateY(-2px);
}

.stat-label {
    font-size: 12px;
    color: #718096;
    margin-bottom: 8px;
    text-align: center;
}

.stat-value {
    font-size: 24px;
    font-weight: 700;
    color: #667eea;
}

/* Loading, Error, Empty States */
.loading-state, .error-state, .empty-state {
    text-align: center;
    padding: 60px 20px;
}

.spinner {
    width: 60px;
    height: 60px;
    border: 4px solid #e2e8f0;
    border-top: 4px solid #667eea;
    border-radius: 50%;
    animation: spin 1s linear infinite;
    margin: 0 auto 20px;
}

@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}

.error-icon, .empty-icon {
    font-size: 48px;
    margin-bottom: 20px;
}

.error-state h3, .empty-state h3 {
    color: #e53e3e;
    margin-bottom: 10px;
}

.empty-state h3 {
    color: #4a5568;
}

.error-state p, .empty-state p {
    color: #718096;
    margin-bottom: 20px;
}

/* Create Event Button */
.create-event-btn {
    position: fixed;
    bottom: 30px;
    right: 30px;
    width: 60px;
    height: 60px;
    border-radius: 50%;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    border: none;
    color: white;
    font-size: 24px;
    cursor: pointer;
    box-shadow: 0 8px 25px rgba(102, 126, 234, 0.5);
    transition: all 0.3s;
    z-index: 100;
}

.create-event-btn:hover {
    transform: scale(1.1);
    box-shadow: 0 12px 30px rgba(102, 126, 234, 0.6);
}

/* Modal */
.modal-overlay {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(0, 0, 0, 0.5);
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 1000;
    backdrop-filter: blur(4px);
}

.modal-content {
    background: white;
    border-radius: 20px;
    width: 90%;
    max-width: 600px;
    max-height: 90vh;
    overflow-y: auto;
    box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
}

.modal-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 20px 24px;
    border-bottom: 1px solid #e2e8f0;
}

.modal-header h3 {
    margin: 0;
    color: #2d3748;
}

.modal-body {
    padding: 24px;
}

.event-form {
    display: flex;
    flex-direction: column;
    gap: 20px;
}

.form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
}

.form-group {
    display: flex;
    flex-direction: column;
}

.form-group label {
    margin-bottom: 8px;
    font-size: 14px;
    color: #4a5568;
    font-weight: 500;
}

.form-input {
    padding: 10px 14px;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    font-size: 14px;
    transition: border-color 0.3s;
}

.form-input:focus {
    outline: none;
    border-color: #667eea;
    box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
}

.form-actions {
    display: flex;
    justify-content: flex-end;
    gap: 12px;
    margin-top: 20px;
    padding-top: 20px;
    border-top: 1px solid #e2e8f0;
}

/* Buttons */
.btn {
    padding: 10px 20px;
    border: none;
    border-radius: 8px;
    font-size: 14px;
    font-weight: 500;
    cursor: pointer;
    transition: all 0.3s;
}

.btn-sm {
    padding: 6px 12px;
    font-size: 13px;
}

.btn-primary {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
}

.btn-primary:hover:not(:disabled) {
    transform: translateY(-2px);
    box-shadow: 0 6px 12px rgba(102, 126, 234, 0.3);
}

.btn-secondary {
    background: #e2e8f0;
    color: #4a5568;
}

.btn-secondary:hover:not(:disabled) {
    background: #cbd5e0;
}

.btn-danger {
    background: #fc8181;
    color: white;
}

.btn-danger:hover:not(:disabled) {
    background: #f56565;
}

.btn-block {
    width: 100%;
}

.btn:disabled {
    opacity: 0.5;
    cursor: not-allowed;
}

/* Responsive */
@media (max-width: 1024px) {
    .main-content {
        grid-template-columns: 1fr;
    }
    
    .events-display.grid {
        grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
    }
}

@media (max-width: 768px) {
    .header-content {
        flex-direction: column;
        gap: 20px;
        text-align: center;
    }
    
    .user-info {
        flex-direction: column;
        gap: 15px;
    }
    
    .region-cards {
        grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
    }
    
    .form-row {
        grid-template-columns: 1fr;
    }
    
    .event-details {
        grid-template-columns: 1fr;
    }
    
    .stats-grid {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media (max-width: 480px) {
    .header h1 {
        font-size: 1.5rem;
    }
    
    .region-cards {
        grid-template-columns: 1fr;
    }
    
    .events-display.grid {
        grid-template-columns: 1fr;
    }
    
    .stats-grid {
        grid-template-columns: 1fr;
    }
    
    .event-footer {
        flex-direction: column;
        gap: 12px;
        align-items: flex-start;
    }
}
</style>