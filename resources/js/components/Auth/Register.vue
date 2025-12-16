<template>
  <div class="register-container">
    <h2>Register</h2>
    <form @submit.prevent="handleRegister">
      <div>
        <label>Name:</label>
        <input v-model="name" required />
      </div>
      <div>
        <label>Email:</label>
        <input v-model="email" type="email" required />
      </div>
      <div>
        <label>Password:</label>
        <input v-model="password" type="password" required />
      </div>
      <div>
        <label>Confirm Password:</label>
        <input v-model="password_confirmation" type="password" required />
      </div>
      
      <!-- User's detected timezone (auto-filled) -->
      <div v-if="detectedTimezone">
        <label>Timezone:</label>
        <input v-model="detectedTimezone" type="text" disabled />
        <small>Automatically detected from your browser</small>
      </div>
      
      <button type="submit" :disabled="loading">
        {{ loading ? 'Registering...' : 'Register' }}
      </button>
    </form>
    
    <div v-if="success" class="success-message">
      <p>✅ {{ success }}</p>
      <button @click="goToLogin" class="login-btn">
        Go to Login
      </button>
    </div>
    
    <div v-if="error" class="error-message">
      <p>❌ {{ error }}</p>
    </div>
    
    <div class="dev-info" v-if="isDevelopment">
      <h4>Development Info:</h4>
      <p>Timezone: {{ detectedTimezone }}</p>
      <p>API Endpoint: /register</p>
    </div>
  </div>
</template>

<script>
export default {
  data() {
    return {
      name: '',
      email: '',
      password: '',
      password_confirmation: '',
      detectedTimezone: '',
      error: '',
      success: '',
      loading: false,
      isDevelopment: process.env.NODE_ENV === 'development'
    };
  },
  mounted() {
    this.detectUserTimezone();
  },
  methods: {
    detectUserTimezone() {
      try {
        // Detect user's timezone from browser
        this.detectedTimezone = Intl.DateTimeFormat().resolvedOptions().timeZone;
        console.log('Detected timezone:', this.detectedTimezone);
      } catch (error) {
        console.log('Could not detect timezone, using UTC');
        this.detectedTimezone = 'UTC';
      }
    },
    
    async handleRegister() {
      if (this.password !== this.password_confirmation) {
        this.error = 'Passwords do not match';
        return;
      }
      
      if (!this.name || !this.email || !this.password) {
        this.error = 'Please fill in all required fields';
        return;
      }
      
      this.loading = true;
      this.error = '';
      this.success = '';
      
      try {
        // Use /register endpoint
        const response = await axios.post('/register', {
          name: this.name,
          email: this.email,
          password: this.password,
          password_confirmation: this.password_confirmation,
          timezone: this.detectedTimezone || 'UTC'
        });
        
        this.success = 'Registration successful!';
        
        // Emit success event to parent with user data
        this.$emit('register-success', response.data.user);
        
        // Clear form
        this.resetForm();
        
        // Auto-redirect to login after 2 seconds
        setTimeout(() => {
          this.$emit('switch-to-login');
        }, 2000);
        
      } catch (error) {
        console.error('Registration error:', error);
        
        // Handle validation errors
        if (error.response?.data?.errors) {
          const errors = error.response.data.errors;
          this.error = Object.values(errors).flat().join(', ');
        } else if (error.response?.data?.message) {
          this.error = error.response.data.message;
        } else {
          this.error = 'Registration failed. Please try again.';
        }
        
      } finally {
        this.loading = false;
      }
    },
    
    resetForm() {
      this.name = '';
      this.email = '';
      this.password = '';
      this.password_confirmation = '';
    },
    
    goToLogin() {
      this.$emit('switch-to-login');
    }
  }
}
</script>

<style scoped>
.register-container {
  max-width: 450px;
  margin: 0 auto;
  padding: 30px;
  border: 1px solid #e0e0e0;
  border-radius: 10px;
  background: white;
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
}

.register-container h2 {
  text-align: center;
  margin-bottom: 25px;
  color: #333;
}

.register-container div {
  margin-bottom: 20px;
}

.register-container label {
  display: block;
  margin-bottom: 8px;
  font-weight: 600;
  color: #555;
}

.register-container input {
  width: 100%;
  padding: 12px;
  border: 1px solid #ddd;
  border-radius: 6px;
  font-size: 16px;
  transition: border-color 0.3s;
}

.register-container input:focus {
  outline: none;
  border-color: #17a2b8;
  box-shadow: 0 0 0 3px rgba(23, 162, 184, 0.1);
}

.register-container input:disabled {
  background-color: #f5f5f5;
  cursor: not-allowed;
}

.register-container small {
  display: block;
  margin-top: 5px;
  color: #666;
  font-size: 12px;
}

.register-container button {
  width: 100%;
  padding: 14px;
  background: #17a2b8;
  color: white;
  border: none;
  border-radius: 6px;
  cursor: pointer;
  font-size: 16px;
  font-weight: 600;
  transition: background-color 0.3s;
}

.register-container button:hover {
  background: #138496;
}

.register-container button:disabled {
  background: #a0a0a0;
  cursor: not-allowed;
}

.success-message {
  margin-top: 20px;
  padding: 15px;
  background: #d4edda;
  border: 1px solid #c3e6cb;
  border-radius: 6px;
  color: #155724;
}

.success-message p {
  margin: 0 0 15px 0;
}

.login-btn {
  background: #28a745 !important;
}

.login-btn:hover {
  background: #218838 !important;
}

.error-message {
  margin-top: 20px;
  padding: 15px;
  background: #f8d7da;
  border: 1px solid #f5c6cb;
  border-radius: 6px;
  color: #721c24;
}

.dev-info {
  margin-top: 25px;
  padding: 15px;
  background: #f8f9fa;
  border: 1px dashed #6c757d;
  border-radius: 6px;
  font-size: 14px;
}

.dev-info h4 {
  margin-top: 0;
  color: #495057;
}

.dev-info p {
  margin: 5px 0;
  color: #6c757d;
}
</style>