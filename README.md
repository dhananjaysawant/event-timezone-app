Event Timezone App
A Laravel + Vue.js application for managing events across different timezones and regions.

🚀 Quick Setup
1. Clone & Install
bash
git clone <repo-url>
cd event-timezone-app

# Backend
composer install
cp .env.example .env
php artisan key:generate

# Frontend
npm install
2. Database Setup
bash
# Update .env with your DB credentials
DB_DATABASE=event_timezone
DB_USERNAME=root
DB_PASSWORD=

# Run migrations
php artisan migrate
3. Run Development Servers
bash
# Terminal 1: Laravel Backend
php artisan serve

# Terminal 2: Vue Frontend
npm run dev
4. Access Application
Frontend: http://localhost:5173 (or your Vite port)

Backend API: http://localhost:8000

📁 Project Structure
text
app/Http/Controllers/Api/
├── AuthController.php    # Auth APIs
└── EventController.php   # Event APIs

app/Models/
├── User.php              # User model
└── Event.php            # Event model

resources/js/
├── app.js               # Vue entry point
├── components/Auth/     # Login/Register
└── components/Events/   # Event components
🔧 API Endpoints
Authentication
POST /api/register - Register user

POST /api/login - Login user

POST /api/logout - Logout user

Events
GET /api/events - Get events

POST /api/events - Create event

GET /api/regions - Get all regions

GET /api/categories - Get categories

🎯 Features
✅ User registration/login

✅ Auto timezone detection

✅ Region-based event filtering

✅ Event creation with timezone support

✅ Responsive Vue.js frontend

📦 Dependencies
Backend (Laravel)
PHP 8.1+

Laravel 10

MySQL 5.7+

Laravel Sanctum (API auth)

Frontend (Vue.js)
Vue 3

Axios (API calls)

Vite (Build tool)