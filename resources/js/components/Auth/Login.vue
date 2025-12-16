<template>
  <div class="login-container">
    <h2>Login</h2>
    <form @submit.prevent="handleLogin">
      <div>
        <label>Email:</label>
        <input v-model="email" type="email" required />
      </div>
      <div>
        <label>Password:</label>
        <input v-model="password" type="password" required />
      </div>
      <button type="submit">Login</button>
    </form>
    <p v-if="error" style="color: red;">{{ error }}</p>
    
    <!-- DEVELOPMENT BYPASS -->
    <div style="margin-top: 20px; padding: 15px; background: #f0f0f0; border-radius: 5px;">
      <h4>Development Bypass:</h4>
      <button @click="devLogin" style="background: #ffc107; color: black;">
        Auto Login (Dev Mode)
      </button>
    </div>
  </div>
</template>

<script>
export default {
  data() {
    return {
      email: '',
      password: '',
      error: '',
      // Development mode - set to true for testing
      developmentMode: true
    };
  },
  methods: {
    async handleLogin() {
      if (this.developmentMode) {
        this.devLogin();
        return;
      }
      
      try {
        const response = await axios.post('/login', {
          email: this.email,
          password: this.password
        });
        
        const { token, user } = response.data;
        localStorage.setItem('token', token);
        
        // Emit success event to parent
        this.$emit('login-success', user);
        
      } catch (error) {
        this.error = error.response?.data?.message || 'Login failed';
      }
    },
    devLogin() {
      // Create fake user data for development
      const fakeUser = {
        id: 1,
        name: 'Test User',
        email: 'test@example.com'
      };
      
      // Create fake token
      const fakeToken = 'dev-token-' + Date.now();
      localStorage.setItem('token', fakeToken);
      
      // Emit success event
      this.$emit('login-success', fakeUser);
      
      console.log('Development login successful!', fakeUser);
    }
  }
}
</script>

<style scoped>
.login-container {
  max-width: 400px;
  margin: 0 auto;
  padding: 20px;
  border: 1px solid #ddd;
  border-radius: 5px;
  background: white;
}

.login-container div {
  margin-bottom: 15px;
}

.login-container label {
  display: block;
  margin-bottom: 5px;
  font-weight: bold;
}

.login-container input {
  width: 100%;
  padding: 8px;
  border: 1px solid #ddd;
  border-radius: 4px;
}

.login-container button {
  width: 100%;
  padding: 10px;
  background: #28a745;
  color: white;
  border: none;
  border-radius: 4px;
  cursor: pointer;
  font-size: 16px;
}

.login-container button:hover {
  background: #218838;
}
</style>