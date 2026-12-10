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

export interface RincianRemunerasiUserData {
    sudah_terverifikasi?: boolean;
    status_perhitungan?: string;
    pesan_status?: string;
    periode?: {
        id_periode: number;
        nama_periode: string;
        tanggal_mulai: string;
        tanggal_selesai: string;
    };
    header?: {
        id_periode: number;
        id_perhitungan: number;
        periode: string;
        tenaga_medis: string;
        profesi: string;
        total_diterima: number;
        total_diterima_format: string;
    };
    identitas_dokter?: {
        id_pegawai: string;
        nama_dokter: string;
        nik: string;
        profesi: string;
    };
    data_excel?: {
        rj_umum: number;
        ri_umum: number;
        ri_bpjs: number;
        rj_bpjs: number;
        raber_icu: number;
        raber: number;
        operasi_ok: number;
    };
    tambahan_manual?: {
        igd: number;
        anestesi: number;
        eracs: number;
        radiologi_xray: number;
        radiologi_usg: number;
        patologi_klinik: number;
        ekokardiografi: number;
        operasi_mata: number;
        jasa_kepantasan: number;
        penyesuaian_remunerasi?: {
            nominal: number;
            alasan: string;
        };
    };
    pengurangan?: {
        pengurangan_jasa_pelayanan: number;
        pajak_pph21: number;
    };
    hasil_akhir?: {
        total_bruto: number;
        total_pajak: number;
        total_diterima: number;
        total_diterima_format: string;
    };
    rincian_remunerasi?: any;
}

export interface DetailTindakanKategoriItem {
    kategori: string;
    jumlah: number;
}

export interface DetailTindakanUserData {
    pegawai?: {
        id_pegawai: string;
        nama_pegawai: string;
        nik: string;
        nip?: string;
        profesi: string;
    };
    periode?: {
        id_periode: number;
        nama_periode: string;
        tanggal_mulai: string;
        tanggal_selesai: string;
    };
    nama_periode?: string;
    total_tindakan?: number;
    totalTindakan?: number;
    total_pasien?: number;
    jumlah_kategori?: number;
    is_contoh?: boolean;
    isContoh?: boolean;
    items?: DetailTindakanKategoriItem[];
    rincian_kategori?: DetailTindakanKategoriItem[];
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

    getRincianRemunerasi: async (params?: { id_periode?: number | string }): Promise<RincianRemunerasiUserData> => {
        const token = localStorage.getItem('token');

        const response = await axios.get(`${API_URL}/api/user/dashboard/rincian-remunerasi`, {
            headers: {
                Authorization: `Bearer ${token}`,
                Accept: 'application/json',
            },
            params,
        });

        return response.data.data ?? response.data;
    },

    getDetailTindakan: async (params?: { id_periode?: number | string }): Promise<DetailTindakanUserData> => {
        const token = localStorage.getItem('token');

        const response = await axios.get(`${API_URL}/api/user/dashboard/detail-tindakan`, {
            headers: {
                Authorization: `Bearer ${token}`,
                Accept: 'application/json',
            },
            params,
        });

        return response.data.data ?? response.data;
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