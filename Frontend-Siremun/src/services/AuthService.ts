import axios from 'axios';

const API_URL = import.meta.env.VITE_API_BASE_URL; 

export const authService = {
  login: async (credentials: { nip: string; password: string }) => {
    const response = await axios.post(`${API_URL}/api/auth/login`, credentials);
    
    const result = response.data; 

    if (result.status === 'success' && result.data) {
      const { token, user } = result.data;

      localStorage.setItem('token', token);
      localStorage.setItem('user', JSON.stringify(user));
    }

    return response.data;
  },

  logout: () => {
    localStorage.removeItem('token');
    localStorage.removeItem('user');
  }
};