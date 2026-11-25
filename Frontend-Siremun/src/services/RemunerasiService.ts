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

export const remunerasiService = {
  getRiwayatPeriode: async (params?: { id_pegawai?: string; nik?: string }) => {
    const token = localStorage.getItem('token') || localStorage.getItem('access_token');
    const response = await axios.get(`${API_URL}/api/remunerasi/riwayat-periode`, {
      headers: {
        Authorization: `Bearer ${token}`,
        Accept: 'application/json',
      },
      params: params,
    });
    return response.data.data;
  },

  getRincianRiwayat: async (id_periode: number | string, params?: { id_pegawai?: string; nik?: string }) => {
    const token = localStorage.getItem('token') || localStorage.getItem('access_token');
    const response = await axios.get(`${API_URL}/api/remunerasi/riwayat-periode/${id_periode}`, {
      headers: {
        Authorization: `Bearer ${token}`,
        Accept: 'application/json',
      },
      params: params,
    });
    return response.data.data;
  },

  getRiwayatSayaKhususUser: async () => {
    const token = localStorage.getItem('token') || localStorage.getItem('access_token');
    const response = await axios.get(`${API_URL}/api/remunerasi/riwayat-saya`, {
      headers: {
        Authorization: `Bearer ${token}`,
        Accept: 'application/json',
      }
    });
    return response.data.data;
  },

  getRincianRiwayatSayaKhususUser: async (id_periode: number | string) => {
    const token = localStorage.getItem('token') || localStorage.getItem('access_token');
    const response = await axios.get(`${API_URL}/api/remunerasi/riwayat-saya/${id_periode}`, {
      headers: {
        Authorization: `Bearer ${token}`,
        Accept: 'application/json',
      }
    });
    return response.data.data;
  }
}

export const DataRemunerasi = {
  getAllRemunerasi: async (id_periode?: number) => {
    const token = localStorage.getItem('token');
    const response = await axios.get(`${API_URL}/api/remunerasi/status-verifikasi`, {
      headers: {
        Authorization: `Bearer ${token}`,
        Accept: 'application/json',
      },
      params: id_periode ? { id_periode } : undefined,
    });
    return response.data.data;
  },

  getRemunerasiIndex: async (params?: { id_periode?: number; status_verifikasi?: string }) => {
    const token = localStorage.getItem('token');
    const response = await axios.get(`${API_URL}/api/remunerasi`, {
      headers: {
        Authorization: `Bearer ${token}`,
        Accept: 'application/json',
      },
      params,
    });
    return response.data.data;
  },

  importExcel: async (file: File, id_periode?: number) => {
    const token = localStorage.getItem('token');
    const formData = new FormData();
    formData.append('files[]', file);
    if (id_periode) {
      formData.append('id_periode', String(id_periode));
    }
    const response = await axios.post(`${API_URL}/api/remunerasi/import`, formData, {
      headers: {
        Authorization: `Bearer ${token}`,
        'Content-Type': 'multipart/form-data',
        Accept: 'application/json',
      },
    });
    return response.data;
  },

  getPreviewImport: async () => {
    const token = localStorage.getItem('token');
    const response = await axios.get(`${API_URL}/api/remunerasi/import/preview`, {
      headers: {
        Authorization: `Bearer ${token}`,
        Accept: 'application/json',
      },
    });
    return response.data.data || response.data;
  },

  simpanPerhitungan: async (payload: any) => {
    const token = localStorage.getItem('token');
    const response = await axios.post(`${API_URL}/api/remunerasi/simpan-perhitungan`, payload, {
      headers: {
        Authorization: `Bearer ${token}`,
        Accept: 'application/json',
        'Content-Type': 'application/json'
      },
    });
    return response.data;
  },

  hitungRemunerasi: async (id_periode: number) => {
    const token = localStorage.getItem('token');
    const response = await axios.post(`${API_URL}/api/remunerasi/hitung`, { id_periode }, {
      headers: {
        Authorization: `Bearer ${token}`,
        Accept: 'application/json',
        'Content-Type': 'application/json'
      },
    });
    return response.data;
  },

  ajukanVerifikasi: async (id_pegawai: string, id_periode: number) => {
    const token = localStorage.getItem('token');
    const response = await axios.post(`${API_URL}/api/remunerasi/${id_pegawai}/ajukan`, { id_periode }, {
      headers: {
        Authorization: `Bearer ${token}`,
        Accept: 'application/json',
        'Content-Type': 'application/json'
      },
    });
    return response.data;
  },

  kirimSemuaVerifikasi: async (id_periode: number) => {
    const token = localStorage.getItem('token');
    const response = await axios.post(`${API_URL}/api/remunerasi/kirim-semua`, { id_periode }, {
      headers: {
        Authorization: `Bearer ${token}`,
        Accept: 'application/json',
        'Content-Type': 'application/json'
      },
    });
    return response.data;
  },

  resetPerhitungan: async (id_pegawai: string, payload: any) => {
    const token = localStorage.getItem('token');
    const response = await axios.put(`${API_URL}/api/remunerasi/${id_pegawai}/reset`, payload, {
      headers: {
        Authorization: `Bearer ${token}`,
        Accept: 'application/json',
        'Content-Type': 'application/json'
      },
    });
    return response.data;
  },

  penyesuaian: async (id_pegawai: string, payload: any) => {
    const token = localStorage.getItem('token');
    const response = await axios.put(`${API_URL}/api/remunerasi/${id_pegawai}/penyesuaian`, payload, {
      headers: {
        Authorization: `Bearer ${token}`,
        Accept: 'application/json',
        'Content-Type': 'application/json'
      },
    });
    return response.data;
  },

  verifikasi: async (id_pegawai: string, payload?: any) => {
    const token = localStorage.getItem('token');
    const response = await axios.post(`${API_URL}/api/remunerasi/${id_pegawai}/verifikasi`, payload || {}, {
      headers: {
        Authorization: `Bearer ${token}`,
        Accept: 'application/json',
        'Content-Type': 'application/json'
      },
    });
    return response.data;
  },

  tolakVerifikasi: async (id_pegawai: string, payload: any) => {
    const token = localStorage.getItem('token');
    const response = await axios.post(`${API_URL}/api/remunerasi/${id_pegawai}/tolak`, payload, {
      headers: {
        Authorization: `Bearer ${token}`,
        Accept: 'application/json',
        'Content-Type': 'application/json'
      },
    });
    return response.data;
  },

  verifikasiSemua: async (payload: { id_periode: number; catatan?: string }) => {
    const token = localStorage.getItem('token');
    const response = await axios.post(`${API_URL}/api/remunerasi/verifikasi-semua`, payload, {
      headers: {
        Authorization: `Bearer ${token}`,
        Accept: 'application/json',
        'Content-Type': 'application/json'
      },
    });
    return response.data;
  },

  getRiwayatPerubahan: async (id_pegawai?: string, id_periode?: number) => {
    const token = localStorage.getItem('token');
    const url = id_pegawai 
      ? `${API_URL}/api/remunerasi/${id_pegawai}/riwayat-perubahan`
      : `${API_URL}/api/remunerasi/riwayat-perubahan`;

    const response = await axios.get(url, {
      headers: {
        Authorization: `Bearer ${token}`,
        Accept: 'application/json',
      },
      params: id_periode ? { id_periode } : undefined,
    });
    return response.data.data;
  }
};