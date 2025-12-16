<template>
    <div class="container mx-auto p-6">
        <!-- Timezone Selector -->
        <div class="mb-6 p-4 bg-white rounded-lg shadow">
            <div class="flex flex-wrap items-center gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">
                        Select Your Timezone
                    </label>
                    <select 
                        v-model="selectedTimezone"
                        @change="fetchEvents"
                        class="w-64 px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500"
                    >
                        <option value="">Auto-detect</option>
                        <option 
                            v-for="tz in timezones" 
                            :key="tz" 
                            :value="tz"
                        >
                            {{ tz }}
                        </option>
                    </select>
                </div>
                
                <div class="text-sm text-gray-600">
                    <p v-if="detectedTimezone">
                        Detected: {{ detectedTimezone }}
                    </p>
                    <p>Current time: {{ currentTime }}</p>
                </div>
                
                <button 
                    @click="detectTimezone"
                    class="px-4 py-2 bg-blue-100 text-blue-700 rounded-md hover:bg-blue-200"
                >
                    Auto-detect Timezone
                </button>
            </div>
        </div>

        <!-- Events List -->
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-200">
                <h2 class="text-xl font-semibold text-gray-800">Events List</h2>
                <p class="text-sm text-gray-600 mt-1">
                    Showing times in: <span class="font-medium">{{ userTimezone }}</span>
                </p>
            </div>
            
            <!-- Loading State -->
            <div v-if="loading" class="p-8 text-center">
                <div class="inline-block animate-spin rounded-full h-8 w-8 border-b-2 border-blue-600"></div>
                <p class="mt-2 text-gray-600">Loading events...</p>
            </div>

            <!-- Events Table -->
            <div v-else>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Title
                                </th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Description
                                </th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Start Time
                                </th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    End Time
                                </th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Original Timezone
                                </th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <tr 
                                v-for="event in events" 
                                :key="event.id"
                                class="hover:bg-gray-50"
                            >
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="font-medium text-gray-900">
                                        {{ event.title }}
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="text-sm text-gray-600 max-w-xs truncate">
                                        {{ event.description || 'No description' }}
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm font-medium text-gray-900">
                                        {{ formatDateTime(event.formatted_start) }}
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm font-medium text-gray-900">
                                        {{ formatDateTime(event.formatted_end) }}
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-blue-100 text-blue-800">
                                        {{ event.timezone }}
                                    </span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- No Events -->
                <div v-if="events.length === 0" class="text-center py-8">
                    <p class="text-gray-500">No events found.</p>
                </div>
            </div>
        </div>

        <!-- Create Event Form -->
        <div class="mt-8 bg-white rounded-lg shadow p-6">
            <h3 class="text-lg font-medium text-gray-900 mb-4">Create New Event</h3>
            <form @submit.prevent="createEvent" class="space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Title</label>
                        <input 
                            v-model="newEvent.title"
                            type="text" 
                            required
                            class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500"
                        />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Timezone</label>
                        <select 
                            v-model="newEvent.timezone"
                            required
                            class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500"
                        >
                            <option value="">Select Timezone</option>
                            <option 
                                v-for="tz in timezones" 
                                :key="tz" 
                                :value="tz"
                            >
                                {{ tz }}
                            </option>
                        </select>
                    </div>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700">Description</label>
                    <textarea 
                        v-model="newEvent.description"
                        rows="3"
                        class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500"
                    ></textarea>
                </div>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Start Time</label>
                        <input 
                            v-model="newEvent.start_time"
                            type="datetime-local" 
                            required
                            class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500"
                        />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">End Time</label>
                        <input 
                            v-model="newEvent.end_time"
                            type="datetime-local" 
                            required
                            class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500"
                        />
                    </div>
                </div>
                
                <div class="flex justify-end">
                    <button 
                        type="submit"
                        :disabled="creating"
                        class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 disabled:opacity-50"
                    >
                        <span v-if="creating">Creating...</span>
                        <span v-else>Create Event</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</template>

<script>
import { ref, onMounted } from 'vue';

export default {
    setup() {
        const events = ref([]);
        const loading = ref(true);
        const creating = ref(false);
        const selectedTimezone = ref('');
        const detectedTimezone = ref('');
        const userTimezone = ref('UTC');
        const currentTime = ref('');
        const timezones = ref([]);
        
        const newEvent = ref({
            title: '',
            description: '',
            start_time: '',
            end_time: '',
            timezone: Intl.DateTimeFormat().resolvedOptions().timeZone || 'UTC',
        });

        // Get timezone list
        const getTimezones = () => {
            timezones.value = Intl.supportedValuesOf('timeZone').sort();
        };

        // Detect user's timezone
        const detectTimezone = () => {
            const tz = Intl.DateTimeFormat().resolvedOptions().timeZone;
            if (tz) {
                detectedTimezone.value = tz;
                selectedTimezone.value = tz;
                fetchEvents();
            }
        };

        // Fetch events from API
        const fetchEvents = async () => {
            loading.value = true;
            try {
                const params = new URLSearchParams();
                if (selectedTimezone.value) {
                    params.append('timezone', selectedTimezone.value);
                    userTimezone.value = selectedTimezone.value;
                } else if (detectedTimezone.value) {
                    params.append('timezone', detectedTimezone.value);
                    userTimezone.value = detectedTimezone.value;
                }
                
                const response = await axios.get(`/api/events?${params}`);
                events.value = response.data.events;
                userTimezone.value = response.data.user_timezone;
                
                // Update current time display
                updateCurrentTime();
            } catch (error) {
                console.error('Error fetching events:', error);
            } finally {
                loading.value = false;
            }
        };

        // Create new event
        const createEvent = async () => {
            creating.value = true;
            try {
                const response = await axios.post('/api/events', newEvent.value);
                alert('Event created successfully!');
                
                // Reset form
                newEvent.value = {
                    title: '',
                    description: '',
                    start_time: '',
                    end_time: '',
                    timezone: Intl.DateTimeFormat().resolvedOptions().timeZone || 'UTC',
                };
                
                // Refresh events list
                fetchEvents();
            } catch (error) {
                console.error('Error creating event:', error);
                alert('Error creating event. Please check the form.');
            } finally {
                creating.value = false;
            }
        };

        // Format date for display
        const formatDateTime = (dateString) => {
            const date = new Date(dateString);
            return date.toLocaleString('en-US', {
                year: 'numeric',
                month: 'short',
                day: 'numeric',
                hour: '2-digit',
                minute: '2-digit',
                timeZoneName: 'short',
            });
        };

        // Update current time display
        const updateCurrentTime = () => {
            const formatter = new Intl.DateTimeFormat('en-US', {
                timeZone: userTimezone.value,
                year: 'numeric',
                month: 'short',
                day: 'numeric',
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit',
                timeZoneName: 'short',
            });
            currentTime.value = formatter.format(new Date());
        };

        // Initialize
        onMounted(() => {
            getTimezones();
            detectTimezone();
            fetchEvents();
            
            // Update current time every second
            setInterval(updateCurrentTime, 1000);
        });

        return {
            events,
            loading,
            creating,
            selectedTimezone,
            detectedTimezone,
            userTimezone,
            currentTime,
            timezones,
            newEvent,
            fetchEvents,
            detectTimezone,
            createEvent,
            formatDateTime,
        };
    },
};
</script>

<style scoped>
/* Add any custom styles here */
</style>