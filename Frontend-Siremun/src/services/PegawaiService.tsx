import axios from "axios";

const API_URL = import.meta.env.VITE_API_BASE_URL;

export interface AkunPegawai {
  id_akun: number;
  id_pegawai: string;
  nik: string;
  nip: string;
  role: string;
  email: string;
  nomor_whatsapp: string;
  created_at: string;
  updated_at: string;
}

export interface PegawaiItem {
  id_pegawai: string;
  nip: string;
  nik: string;
  nama_pegawai: string;
  profesi: string;
  jabatan: string;
  unit_kerja: string;
  created_at: string | null;
  updated_at: string | null;
  akun: AkunPegawai;
}

export interface PaginatedPegawai {
  current_page: number;
  data: PegawaiItem[];
  last_page: number;
  per_page: number;
  total: number;
}

export const pegawaiService = {
  getPegawaiList: async (params?: { search?: string; profesi?: string; page?: number }): Promise<PaginatedPegawai> => {
    const token = localStorage.getItem('token');
    const response = await axios.get(`${API_URL}/api/pegawai`, {
      headers: { Authorization: `Bearer ${token}`, Accept: 'application/json' },
      params, 
    });
    return response.data.data;
  },
  getProfesiList: async (): Promise<string[]> => {
    const token = localStorage.getItem('token');
    const response = await axios.get(`${API_URL}/api/pegawai`, {
      headers: { Authorization: `Bearer ${token}`, Accept: 'application/json' },
      params: { per_page: 100 },
    });
    const dataPegawai = response.data.data.data;
    const uniqueProfesi = Array.from(new Set(dataPegawai.map((p: any) => p.profesi))).filter(Boolean);
    return uniqueProfesi as string[];
  }
};