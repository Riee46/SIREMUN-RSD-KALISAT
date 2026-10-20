import axios from "axios";

const API_URL = import.meta.env.VITE_API_BASE_URL;

export interface DashboardUserData {
    pegawai: {
        nama: string;
        nip: string;
        nik: string;
        no_hp: string;
        email: string;
        profesi: string;
        jabatan: string;
        unit_kerja: string;
    };
    detail_tindakan: {
        periode: string; 
        total_tindakan?: number; 
        persentase_capaian: number;
        status_tindakan: {
            terverifikasi: number;
            menunggu_verifikasi: number;
        };
    };
    rincian_remunerasi: {
        id_periode: string;
        periode: string;
        total_remunerasi: number;
        total_remunerasi_format: string;
        total_bruto: number;
        total_pajak: number;
        status_perhitungan: string;
        komponen: {
            tunjangan_kinerja: number;
            tunjangan_kehadiran: number;
            tunjangan_jabatan: number;
            tunjangan_lainnya: number;
        };
    };
    grafik_kinerja: {
        labels: string[];
        series_target: number[];
        series_capaian: number[];
    };
}

export interface PelayananItem {
    jenis_tindakan: string;
    total_pelayanan: string;
    total_pasien?: string;
    kategori?: string;
}

export interface RingkasanDashboard {
  total_pelayanan: number;
  total_pasien: number;
  pelayanan_tertinggi: {
    jenis_tindakan: string;
    total: number;
  };
  pelayanan_terendah: {
    jenis_tindakan: string;
    total: number;
  };
}

export interface PeriodeDashboard {
  id_periode: number;
  nama_periode: string;
  tanggal_mulai: string;
  tanggal_selesai: string;
}

export interface DashboardKetuaData {
  periode_terpilih: PeriodeDashboard;
  ringkasan: RingkasanDashboard;
  statistik_pelayanan_tertinggi: PelayananItem[];
  statistik_pelayanan_terendah: PelayananItem[];
  grafik: GrafikPelayanan;
}

export interface GrafikPelayanan {
  labels: string[];
  series_tren: number[];            
  distribusi_kategori: {         
    kategori: string;
    jumlah_tindakan: number;
  }[];
  tren_bulanan: {                
    id_periode: number;
    nama_periode: string;
    total_pelayanan: number;
  }[];
}

export interface PeriodeItem {
  id_periode: number;
  nama_periode: string;
  tanggal_mulai?: string;
  tanggal_selesai?: string;
}
export type DashboardAdminData = DashboardKetuaData;

export const dashboardService = {
    getUserDashboard: async (): Promise<DashboardUserData> => {
        const token = localStorage.getItem('token'); 

        const response = await axios.get(`${API_URL}/api/user/dashboard`, {
            headers: {
                Authorization: `Bearer ${token}`,
                Accept: 'application/json',
            },
        });

        return response.data.data;
    },

    getKetuaDashboard: async (params?: {id_periode?: number;}): Promise<DashboardKetuaData> => {
        const token = localStorage.getItem('token');

        const response = await axios.get(`${API_URL}/api/ketua/dashboard`, {
            headers: {
                Authorization: `Bearer ${token}`,
                Accept: 'application/json',
            },
            params,
        });

        return response.data.data;
    },

    getAdminDashboard: async (params?: {id_periode?: number;}): Promise<DashboardAdminData> => {
        const token = localStorage.getItem('token');

        const response = await axios.get(`${API_URL}/api/admin/dashboard`, {
            headers: {
                Authorization: `Bearer ${token}`,
                Accept: 'application/json',
            },
            params,
        });

        return response.data.data;
    },

    getPeriodeList: async (): Promise<PeriodeItem[]> => {
        const token = localStorage.getItem('token');
        const response = await axios.get(`${API_URL}/api/periode`, {
            headers: {
            Authorization: `Bearer ${token}`,
            Accept: 'application/json',
            },
        });
        return response.data.data;
        },
};