import axios from "axios";

const API_URL = import.meta.env.VITE_API_BASE_URL;

export interface RingkasanLaporan {
  jumlah_tenaga_medis: number;
  total_data: number;
  total_bruto: number;
  total_bruto_format: string;
  total_pajak: number;
  total_pajak_format: string;
  total_diterima: number;
  total_diterima_format: string;
}

export interface FilterPeriodeOption {
  id_periode: number;
  nama_periode: string;
  tanggal_mulai: string;
  tanggal_selesai: string;
}

export interface FilterOptions {
  profesi: string[];
  periode: FilterPeriodeOption[];
  tahun: string[];
}

export interface RincianItem {
  id_pegawai?: string;
  nama_pegawai?: string;
  profesi?: string;
  total_bruto?: number;
  total_bruto_format?: string;
  total_pajak?: number;
  total_pajak_format?: string;
  total_diterima?: number;
  total_diterima_format?: string;
}

export interface LaporanResponse {
  status: string;
  is_empty: boolean;
  message: string;
  data: {
    ringkasan: RingkasanLaporan;
    filter_options: FilterOptions;
    list_profesi: string[];
    rincian: RincianItem[];
  };
}

export interface LaporanParams {
  id_periode?: number | string;
  tahun?: number | string;
  bulan?: string | number;
  rentang?: string;
  profesi?: string;
  search?: string;
}

export const LaporanService = {
  getLaporan: async (params?: LaporanParams): Promise<LaporanResponse> => {
    const token = localStorage.getItem('token');
    const response = await axios.get(`${API_URL}/api/laporan/remunerasi`, {
      headers: {
        Authorization: `Bearer ${token}`,
        Accept: 'application/json',
      },
      params,
    });
    return response.data;
  },

  exportPdf: async (params: LaporanParams & { password?: string }) => {
    const token = localStorage.getItem('token');
    const response = await axios.get(`${API_URL}/api/laporan/remunerasi/export-pdf`, {
      headers: {
        Authorization: `Bearer ${token}`,
        Accept: 'application/json',
      },
      params,
      responseType: 'blob',
    });

    const url = window.URL.createObjectURL(new Blob([response.data]));
    const link = document.createElement('a');
    link.href = url;
    link.setAttribute('download', `Laporan-Remunerasi.pdf`);
    document.body.appendChild(link);
    link.click();
    link.remove();
  }
};