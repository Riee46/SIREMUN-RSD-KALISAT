import axios from "axios";

const API_URL = import.meta.env.VITE_API_BASE_URL;

axios.interceptors.response.use(
  (response) => response,
  (error) => {
    if (error.response && error.response.status === 401) {
      console.warn("Sesi Anda telah berakhir (401 Unauthorized). Silakan login kembali.");
      localStorage.removeItem('token');
      window.location.href = '/login'; 
    }
    return Promise.reject(error);
  }
);

export interface PegawaiDetail {
  id_pegawai: string;
  nip: string;
  nik: string;
  nama_pegawai: string;
  profesi: string;
  jabatan: string;
  unit_kerja: string;
  created_at: string | null;
  updated_at: string | null;
}

export interface AkunItem {
  id_akun: number;
  nama: string;
  nik: string;
  email: string;
  role: string;
  no_wa: string;
  id_pegawai: string;
  pegawai: PegawaiDetail;
}

export interface AkunResponse {
  status: string;
  message: string;
  data: AkunItem[];
}

export interface AkunDetailResponse {
  status: string;
  message: string;
  data: AkunItem;
}

export interface CreateAkunPayload {
  nama: string;
  nik: string;
  email: string;
  profesi: string;
  password?: string;
  role: string;
  id_pegawai: string;
  no_wa: string;
  nip: string;
}

export interface UpdateAkunPayload {
  nama?: string;
  nik?: string;
  email?: string;
  role?: string;
  id_pegawai?: string;
  no_wa?: string;
  profesi?: string;
  password_lama?: string;
  password_baru?: string;
  konfirmasi_password?: string;
}

export const AkunService = {
  getAllAkun: async (): Promise<AkunResponse> => {
    const token = localStorage.getItem('token');
    const response = await axios.get(`${API_URL}/api/akun`, {
      headers: {
        Authorization: `Bearer ${token}`,
        Accept: 'application/json',
      },
    });
    return response.data;
  },

  getAkunById: async (id_akun: number | string): Promise<AkunDetailResponse> => {
    const token = localStorage.getItem('token');
    const response = await axios.get(`${API_URL}/api/akun/${id_akun}`, {
      headers: {
        Authorization: `Bearer ${token}`,
        Accept: 'application/json',
      },
    });
    return response.data;
  },

  createAkun: async (payload: CreateAkunPayload): Promise<AkunDetailResponse> => {
    const token = localStorage.getItem('token');
    const response = await axios.post(`${API_URL}/api/akun`, payload, {
      headers: {
        Authorization: `Bearer ${token}`,
        Accept: 'application/json',
        'Content-Type': 'application/json',
      },
    });
    return response.data;
  },

  updateAkun: async (id_akun: number | string, payload: UpdateAkunPayload): Promise<AkunDetailResponse> => {
    const token = localStorage.getItem('token');
    const response = await axios.put(`${API_URL}/api/akun/${id_akun}`, payload, {
      headers: {
        Authorization: `Bearer ${token}`,
        Accept: 'application/json',
        'Content-Type': 'application/json',
      },
    });
    return response.data;
  },

  deleteAkun: async (id_akun: number | string): Promise<{ status: string; message: string }> => {
    const token = localStorage.getItem('token');
    const response = await axios.delete(`${API_URL}/api/akun/${id_akun}`, {
      headers: {
        Authorization: `Bearer ${token}`,
        Accept: 'application/json',
      },
    });
    return response.data;
  }
};