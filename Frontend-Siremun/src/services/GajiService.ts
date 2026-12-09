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

export interface SlipGajiItem {
  id_perhitungan: number;
  periode: {
    id_periode: number;
    nama_periode: string;
    tanggal_mulai: string;
    tanggal_selesai: string;
  };
  pegawai: {
    id_pegawai: string;
    nama_pegawai: string;
    nik: string;
    nip: string;
    profesi: string;
    jabatan: string;
    unit_kerja: string;
  };
  komponen_pendapatan: {
    jasa_rajal: number;
    jasa_ranap: number;
    jasa_operasi: number;
    jasa_anestesi: number;
    insentif_eracs: number;
    jasa_igd: number;
    jasa_radiologi_xray: number;
    jasa_radiologi_usg: number;
    jasa_patologi_klinik: number;
    jasa_ekokardiografi: number;
    jasa_operasi_mata: number;
    jasa_penunjang: number;
    penyesuaian_kepantasan: number;
  };
  ringkasan: {
    total_pelayanan: number;
    total_pasien: number;
    total_bruto: number;
    total_bruto_format: string;
    total_pajak: number;
    total_pajak_format: string;
    total_diterima: number;
    total_diterima_format: string;
    status_perhitungan: string;
    catatan_penyesuaian: string | null;
    tanggal_perhitungan: string;
  };
}

export interface SlipGajiResponse {
  status: string;
  message: string;
  data: SlipGajiItem;
}

export const GajiService = {
  // 1. Menampilkan rincian slip gaji (JSON)
  getSlipGaji: async (id_periode: number | string): Promise<SlipGajiItem> => {
    const token = localStorage.getItem('token');
    const response = await axios.get<SlipGajiResponse>(`${API_URL}/api/remunerasi/slip-gaji/${id_periode}`, {
      headers: {
        Authorization: `Bearer ${token}`,
        Accept: 'application/json',
      },
    });
    return response.data.data;
  },

  // 2. Mengunduh slip gaji dalam bentuk PDF
  downloadSlipGaji: async (id_periode: number | string) => {
    const token = localStorage.getItem('token');
    const response = await axios.get(`${API_URL}/api/remunerasi/slip-gaji/${id_periode}/download`, {
      headers: {
        Authorization: `Bearer ${token}`,
        Accept: 'application/pdf', // Memberitahu backend bahwa kita mengharapkan PDF
      },
      responseType: 'blob', // Wajib untuk mengunduh file
    });

    // Logika untuk memicu unduhan file di browser
    const url = window.URL.createObjectURL(new Blob([response.data]));
    const link = document.createElement('a');
    link.href = url;
    link.setAttribute('download', `Slip_Gaji_${id_periode}.pdf`);
    document.body.appendChild(link);
    link.click();
    link.parentNode?.removeChild(link);
    window.URL.revokeObjectURL(url);
  }
};