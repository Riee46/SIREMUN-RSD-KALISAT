import axios from "axios";

const API_URL = import.meta.env.VITE_API_BASE_URL;

export interface DashboardUserData {
    pegawai: {
        nama: string;
        nip: string;
        no_hp: string;
        email: string;
        jenis_kelamin: string;
        profesi: string;
        jabatan: string;
        unit_kerja: string;
        masa_kerja: string;
    };
    detail_tindakan: {
        persentase_capaian: number;
        status_tindakan: {
            terverifikasi: number;
            menunggu_verifikasi: number;
            perlu_perbaikan: number;
        };
    };
    rincian_remunerasi: {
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
    id_pegawai: string;
    jenis_tindakan: string;
    total_pelayanan: string;
}

export interface DashboardKetuaData {
    periode: {
        id_periode: number;
        nama_periode: string;
    };
    statistik_pelayanan_tertinggi: PelayananItem[];
    statistik_pelayanan_terendah: PelayananItem[];
}
export interface GrafikPelayanan {
  labels: string[];
  series_target: number[];
  series_capaian: number[];
}

export interface DashboardAdminData {
    periode: {
        id_periode: number;
        nama_periode: string;
    };
    statistik_pelayanan_tertinggi: PelayananItem[];
    statistik_pelayanan_terendah: PelayananItem[];
    grafik_pelayanan?: GrafikPelayanan; 
}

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

    getKetuaDashboard: async (): Promise<DashboardKetuaData> => {
        const token = localStorage.getItem('token');

        const response = await axios.get(`${API_URL}/api/ketua/dashboard`, {
            headers: {
                Authorization: `Bearer ${token}`,
                Accept: 'application/json',
            },
        });

        return response.data.data;
    },

    getAdminDashboard: async (params?: {bulan?: string; tahun?: string}): Promise<DashboardAdminData> => {
        const token = localStorage.getItem('token');

        const response = await axios.get(`${API_URL}/api/admin/dashboard`, {
            headers: {
                Authorization: `Bearer ${token}`,
                Accept: 'application/json',
            },
            params,
        });

        return response.data.data;
    }
};