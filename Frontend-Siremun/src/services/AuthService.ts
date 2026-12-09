import axios from 'axios';

const API_URL = import.meta.env.VITE_API_BASE_URL;

export interface UpdateProfilePayload {
  email?: string;
  nomor_whatsapp?: string;
  password_lama?: string;
  password_baru?: string;
  password_baru_confirmation?: string;
}

export interface UpdateProfileResult {
  id_akun: number;
  nip: string;
  role: string;
  email: string;
  nomor_whatsapp: string;
}

export interface ForgotPasswordPayload {
  nomor_whatsapp: string;
}

export interface ForgotPasswordResult {
  nomor_whatsapp: string;
  expired_in: string;
  otp_testing: string;
}

export interface VerifyOtpPayload {
  nomor_whatsapp: string;
  otp_code: string;
}

export interface VerifyOtpResult {
  reset_token: string;
}

export interface ResetPasswordPayload {
  reset_token: string;
  password: string;
  password_confirmation: string;
}

export const authService = {
  login: async (credentials: { nik: string; password: string }) => {
    const response = await axios.post(`${API_URL}/api/auth/login`, credentials);
    
    const result = response.data; 

    if (result.status === 'success' && result.data) {
      const { token, user } = result.data;

      localStorage.setItem('token', token);
      localStorage.setItem('user', JSON.stringify(user));
    }

    return response.data;
  },

  getProfile: async () => {
    const token = localStorage.getItem('token');
    const response = await axios.get(`${API_URL}/api/auth/profile`, {
      headers: {
        Authorization: `Bearer ${token}`,
        Accept: 'application/json',
      },
    });
    return response.data.data;
  },

  updateProfile: async (payload: UpdateProfilePayload): Promise<UpdateProfileResult> => {
    const token = localStorage.getItem('token');

    const response = await axios.put(`${API_URL}/api/auth/profile`, payload, {
      headers: {
        Authorization: `Bearer ${token}`,
        Accept: 'application/json',
        'Content-Type': 'application/json',
      },
    });

    return response.data.data;
  },

  forgotPassword: async (payload: ForgotPasswordPayload): Promise<ForgotPasswordResult> => {
    const response = await axios.post(`${API_URL}/api/auth/forgot-password`, payload, {
      headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
    });
    return response.data.data;
  },

  verifyOtp: async (payload: VerifyOtpPayload): Promise<VerifyOtpResult> => {
    const response = await axios.post(`${API_URL}/api/auth/verify-otp`, payload, {
      headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
    });
    return response.data.data;
  },

  resetPassword: async (payload: ResetPasswordPayload): Promise<void> => {
    await axios.post(`${API_URL}/api/auth/reset-password`, payload, {
      headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
    });
  },

  logout: () => {
    localStorage.removeItem('token');
    localStorage.removeItem('user');
  }
};