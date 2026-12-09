import axios from "axios";

const API_URL = import.meta.env.VITE_API_BASE_URL;

const getAuthToken = () =>
  localStorage.getItem("token") || localStorage.getItem("access_token");

const getAuthHeaders = (extraHeaders: Record<string, string> = {}) => {
  const token = getAuthToken();
  return {
    ...(token ? { Authorization: `Bearer ${token}` } : {}),
    Accept: "application/json",
    ...extraHeaders,
  };
};

export interface PeriodeRemunerasi {
  id_periode?: number;
  nama_periode?: string;
  [key: string]: any;
}

export interface RingkasanStatusRemunerasi {
  belum_diajukan?: number;
  menunggu_verifikasi?: number;
  terverifikasi?: number;
  perubahan_pengajuan?: number;
  [key: string]: any;
}

export interface ItemStatusRemunerasi {
  id_pegawai?: number | string;
  id?: number | string;
  nama_pegawai?: string;
  nama?: string;
  nik?: string;
  profesi?: string;
  status_verifikasi?: string;
  catatan_penyesuaian?: string;
  [key: string]: any;
}

export interface ResponseStatusRemunerasi {
  periode?: PeriodeRemunerasi;
  ringkasan_status?: RingkasanStatusRemunerasi;
  daftar_status?: ItemStatusRemunerasi[];
  [key: string]: any;
}

export interface RiwayatPerubahanItem {
  id_riwayat?: number | string;
  id_pegawai?: number | string;
  id_periode?: number | string;
  nilai_sebelum?: number;
  nilai_sebelum_format?: string;
  nilai_sesudah?: number;
  nilai_sesudah_format?: string;
  selisih?: number;
  selisih_format?: string;
  alasan_perubahan?: string;
  diubah_oleh?: string;
  waktu_perubahan?: string;
  [key: string]: any;
}

axios.interceptors.response.use(
  (response) => response,
  (error) => {
    if (error.response && error.response.status === 401) {
      console.warn(
        "Sesi Anda telah berakhir (401 Unauthorized). Silakan login kembali."
      );
      localStorage.removeItem("token");
      localStorage.removeItem("access_token");
      window.location.href = "/login";
    }
    return Promise.reject(error);
  }
);

export const remunerasiService = {
  getRiwayatPeriode: async (params?: { id_pegawai?: string; nik?: string }) => {
    const response = await axios.get(
      `${API_URL}/api/remunerasi/riwayat-periode`,
      {
        headers: getAuthHeaders(),
        params,
      }
    );
    return response.data?.data ?? response.data;
  },

  getRincianRiwayat: async (
    id_periode: number | string,
    params?: { id_pegawai?: string; nik?: string }
  ) => {
    const response = await axios.get(
      `${API_URL}/api/remunerasi/riwayat-periode/${id_periode}`,
      {
        headers: getAuthHeaders(),
        params,
      }
    );
    return response.data?.data ?? response.data;
  },

  getRiwayatSayaKhususUser: async () => {
    const response = await axios.get(`${API_URL}/api/remunerasi/riwayat-saya`, {
      headers: getAuthHeaders(),
    });
    return response.data?.data ?? response.data;
  },

  getRincianRiwayatSayaKhususUser: async (id_periode: number | string) => {
    const response = await axios.get(
      `${API_URL}/api/remunerasi/riwayat-saya/${id_periode}`,
      {
        headers: getAuthHeaders(),
      }
    );
    return response.data?.data ?? response.data;
  },

  getRemunerasiById: async (
    id_pegawai: number | string,
    id_periode?: number | string
  ) => {
    if (id_periode) {
      const response = await axios.get(
        `${API_URL}/api/remunerasi/riwayat-periode/${id_periode}`,
        {
          headers: getAuthHeaders(),
          params: { id_pegawai },
        }
      );
      return response.data?.data ?? response.data;
    }

    const response = await axios.get(`${API_URL}/api/remunerasi`, {
      headers: getAuthHeaders(),
      params: { id_pegawai },
    });
    return response.data?.data ?? response.data;
  },
};

export const DataRemunerasi = {
  getAllRemunerasi: async (id_periode?: number) => {
    const response = await axios.get(
      `${API_URL}/api/remunerasi/status-verifikasi`,
      {
        headers: getAuthHeaders(),
        params: id_periode ? { id_periode } : undefined,
      }
    );
    return response.data?.data ?? response.data;
  },

  getRemunerasiIndex: async (params?: {
    id_periode?: number;
    status_verifikasi?: string;
  }) => {
    const response = await axios.get(`${API_URL}/api/remunerasi`, {
      headers: getAuthHeaders(),
      params,
    });
    return response.data?.data ?? response.data;
  },

  importExcel: async (file: File, id_periode?: number) => {
    const formData = new FormData();
    formData.append("files[]", file);
    if (id_periode) {
      formData.append("id_periode", String(id_periode));
    }
    const response = await axios.post(
      `${API_URL}/api/remunerasi/import`,
      formData,
      {
        headers: getAuthHeaders({
          "Content-Type": "multipart/form-data",
        }),
      }
    );
    return response.data;
  },

  getPreviewImport: async () => {
    const response = await axios.get(`${API_URL}/api/remunerasi/import/preview`, {
      headers: getAuthHeaders(),
    });
    return response.data?.data ?? response.data;
  },

  simpanPerhitungan: async (payload: any) => {
    const response = await axios.post(
      `${API_URL}/api/remunerasi/simpan-perhitungan`,
      payload,
      {
        headers: getAuthHeaders({
          "Content-Type": "application/json",
        }),
      }
    );
    return response.data;
  },

  hitungRemunerasi: async (id_periode: number) => {
    const response = await axios.post(
      `${API_URL}/api/remunerasi/hitung`,
      { id_periode },
      {
        headers: getAuthHeaders({
          "Content-Type": "application/json",
        }),
      }
    );
    return response.data;
  },

  ajukanVerifikasi: async (id_pegawai: string, id_periode: number) => {
    const response = await axios.post(
      `${API_URL}/api/remunerasi/${id_pegawai}/ajukan`,
      { id_periode },
      {
        headers: getAuthHeaders({
          "Content-Type": "application/json",
        }),
      }
    );
    return response.data;
  },

  kirimSemuaVerifikasi: async (id_periode: number) => {
    const response = await axios.post(
      `${API_URL}/api/remunerasi/kirim-semua`,
      { id_periode },
      {
        headers: getAuthHeaders({
          "Content-Type": "application/json",
        }),
      }
    );
    return response.data;
  },

  resetPerhitungan: async (id_pegawai: string | number, payload: any) => {
    const response = await axios.put(
      `${API_URL}/api/remunerasi/${id_pegawai}/reset`,
      payload,
      {
        headers: getAuthHeaders({
          "Content-Type": "application/json",
        }),
      }
    );
    return response.data;
  },

  penyesuaian: async (id_pegawai: string, payload: any) => {
    const response = await axios.put(
      `${API_URL}/api/remunerasi/${id_pegawai}/penyesuaian`,
      payload,
      {
        headers: getAuthHeaders({
          "Content-Type": "application/json",
        }),
      }
    );
    return response.data;
  },

  verifikasi: async (id_pegawai: string, payload?: any) => {
    const response = await axios.post(
      `${API_URL}/api/remunerasi/${id_pegawai}/verifikasi`,
      payload || {},
      {
        headers: getAuthHeaders({
          "Content-Type": "application/json",
        }),
      }
    );
    return response.data;
  },

  tolakVerifikasi: async (id_pegawai: string, payload: any) => {
    const response = await axios.post(
      `${API_URL}/api/remunerasi/${id_pegawai}/tolak`,
      payload,
      {
        headers: getAuthHeaders({
          "Content-Type": "application/json",
        }),
      }
    );
    return response.data;
  },

  verifikasiSemua: async (payload: { id_periode: number; catatan?: string }) => {
    const response = await axios.post(
      `${API_URL}/api/remunerasi/verifikasi-semua`,
      payload,
      {
        headers: getAuthHeaders({
          "Content-Type": "application/json",
        }),
      }
    );
    return response.data;
  },

  getRiwayatPerubahan: async (id_pegawai?: string, id_periode?: number) => {
    const url = id_pegawai
      ? `${API_URL}/api/remunerasi/${id_pegawai}/riwayat-perubahan`
      : `${API_URL}/api/remunerasi/riwayat-perubahan`;

    const response = await axios.get(url, {
      headers: getAuthHeaders(),
      params: id_periode ? { id_periode } : undefined,
    });
    return response.data?.data ?? response.data;
  },
};