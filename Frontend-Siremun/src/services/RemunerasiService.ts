import axios from "axios";

const API_URL = import.meta.env.VITE_API_BASE_URL;

export interface RemunerasiDetailProps {
    pegawai: {
        id_pegawai : string;
        nama_pegawai : string;
        nip : string;
        profesi : string;
        unit_kerja : string;
    },
    periode : {
        id_periode : string;
        nama_periode : string;
    },
    rincian_remunerasi : {
        id_perhitungan : string;
        total_pelayanan : string;
        total_pasien : string;
        komponen : {
            jasa_rajal : string;
            jasa_ranap : string;
            jasa_operasi : string;
            jasa_anestesi : string;
            insentif_eracs : string;
            jasa_penunjang : string;
            jasa_jaga_visite : string;
            potongan_pengganti : string;
            penyesuaian_kepantasan : string;
        },
        total_bruto : string;
        total_pajak : string;
        total_diterima : string;
        total_diterima_format : string;
        status_verifikasi : string;
        catatan : string;
        tanggal_perhitungan :string;
    }
}

interface datapegawairemunerasi {
    periode: {
        id_periode: string;
        nama_periode: string;
    },
    remunerasi_pegawai: [{
        id_pegawai: string;
        nama_pegawai: string;
        nip: string;
        profesi: string;
        unit_kerja: string;
        remunerasi: {
            id_perhitungan: string;
            total_pelayanan: string;
            total_pasien: string;
            total_bruto: string;
            total_pajak: string;
            total_diterima: string;
            total_diterima_format: string;
            status_verifikasi: string;
        }
    }]
}

export interface PeriodeRemunerasi {
  id_periode: number;
  nama_periode: string;
}

export interface RingkasanStatus {
  total_pegawai: number;
  belum_diajukan: number;
  menunggu_verifikasi: number;
  perubahan_pengajuan: number;
  terverifikasi: number;
}

export interface DaftarStatusRemunerasi {
  id_perhitungan: number;
  id_pegawai: string;
  nama_pegawai: string;
  nip: string;
  profesi: string;
  unit_kerja: string;
  total_diterima: number;
  total_diterima_format: string;
  status_verifikasi: string;
  catatan_penyesuaian: string | null;
  tanggal_perhitungan: string;
}

export interface ResponseStatusRemunerasi {
  periode: PeriodeRemunerasi;
  ringkasan_status: RingkasanStatus;
  daftar_status: DaftarStatusRemunerasi[];
}

export const remunerasiService = {
  getRemunerasiById: async (id_pegawai: string): Promise<RemunerasiDetailProps> => {
    const token = localStorage.getItem('token');
    const response = await axios.get(`${API_URL}/api/remunerasi/${id_pegawai}`, {
      headers: {
        Authorization: `Bearer ${token}`,
        Accept: 'application/json',
      },
    });
    return response.data.data;
  }
}

export const DataRemunerasi = {
  getAllRemunerasi: async (): Promise<ResponseStatusRemunerasi> => {
    const token = localStorage.getItem('token');
    const response = await axios.get(`${API_URL}/api/remunerasi/status-verifikasi`, {
      headers: {
        Authorization: `Bearer ${token}`,
        Accept: 'application/json',
      },
    });
    return response.data.data;
  },
};