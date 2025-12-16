import { createRouter, createWebHistory } from 'vue-router';
import Login from './components/Auth/Login.vue';
import Register from './components/Auth/Register.vue';
import EventsByRegion from './components/Events/EventsByRegion.vue';

const routes = [
    {
        path: '/',
        name: 'events',
        component: EventsByRegion
    },
    {
        path: '/login',
        name: 'login',
        component: Login
    },
    {
        path: '/register',
        name: 'register',
        component: Register
    }
];

const router = createRouter({
    history: createWebHistory(),
    routes
});

export default router;