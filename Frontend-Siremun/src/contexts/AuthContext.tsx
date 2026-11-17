import { createContext, useContext, useState, useEffect } from 'react';
import type { Dispatch, SetStateAction, ReactNode } from 'react';
import { authService } from '../services/AuthService';

interface User {
  nip?: string;
  nik?: string;
  nama?: string;
  name?: string;
  role?: string;
  email?: string;
  nomor_whatsapp?: string;
  [key: string]: any;
}

interface AuthContextType {
  user: User | null;
  token: string | null;
  isLoading: boolean;
  isAuthenticated: boolean;
  setUser: Dispatch<SetStateAction<User | null>>;
  login: (credentials: { nik: string; password: string }) => Promise<void>;
  logout: () => Promise<void>;
  refreshProfile: () => Promise<void>;
}

const AuthContext = createContext<AuthContextType | undefined>(undefined);

export const AuthProvider = ({ children }: { children: ReactNode }) => {
  const [token, setToken] = useState<string | null>(() => localStorage.getItem('token'));
  const [user, setUser] = useState<User | null>(() => {
    const storedUser = localStorage.getItem('user');
    if (storedUser) {
      try {
        return JSON.parse(storedUser);
      } catch (error) {
        console.error("Gagal parsing user dari localStorage:", error);
        localStorage.removeItem('user');
      }
    }
    return null;
  });
  const [isLoading, setIsLoading] = useState<boolean>(false); // used in provider value

  const refreshProfile = async () => {
    const currentToken = localStorage.getItem('token');
    if (!currentToken) return;

    try {
      const profile = await authService.getProfile();
      if (profile) {
        const updatedUser: User = {
          id_akun: profile.id_akun,
          nip: profile.nip,
          role: profile.role,
          email: profile.email,
          nomor_whatsapp: profile.nomor_whatsapp,
          nama: profile.pegawai?.nama_pegawai ?? user?.nama ?? 'Pegawai',
          nik: user?.nik,
          profesi: profile.pegawai?.profesi ?? user?.profesi,
          jabatan: profile.pegawai?.jabatan ?? user?.jabatan,
          unit_kerja: profile.pegawai?.unit_kerja ?? user?.unit_kerja,
        };
        setUser(updatedUser);
        localStorage.setItem('user', JSON.stringify(updatedUser));
      }
    } catch (error: any) {
      if (error?.response?.status === 401) {
        logout();
      }
    }
  };

  useEffect(() => {
    if (token) {
      refreshProfile();
    }
  }, [token]);

  const login = async (credentials: { nik: string; password: string }) => {
    const response = await authService.login(credentials);
    const result = response.data || response;

    if (result && result.token) {
      setToken(result.token);
      setUser(result.user);
      localStorage.setItem('token', result.token);
      localStorage.setItem('user', JSON.stringify(result.user));
    }
  };

  const logout = async () => {
    localStorage.removeItem('token');
    localStorage.removeItem('user');
    setToken(null);
    setUser(null);

    try {
      authService.logout();
    } catch (error) {
      console.error("Gagal logout dari server:", error);
    }
  };

  const isAuthenticated = !!token;

  return (
    <AuthContext.Provider
      value={{
        user,
        token,
        isLoading,
        isAuthenticated,
        login,
        setUser,
        logout,
        refreshProfile,
      }}
    >
      {children}
    </AuthContext.Provider>
  );
};

export const useAuth = () => {
  const context = useContext(AuthContext);
  if (!context) {
    throw new Error('useAuth harus digunakan di dalam AuthProvider!');
  }
  return context;
};