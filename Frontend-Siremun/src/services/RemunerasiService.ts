import axios from "axios";

const API_URL = import.meta.env.VITE_API_BASE_URL;

export interface RemunerasiDetailProps {
  pegawai: {
    id_pegawai: string;
    nama_pegawai: string;
    nip: string;
    profesi: string;
    unit_kerja: string;
  };
  periode: {
    id_periode: string;
    nama_periode: string;
  };
  rincian_remunerasi: {
    id_perhitungan: string;
    total_pelayanan: string;
    total_pasien: string;
    komponen: {
      jasa_rajal: string;
      jasa_ranap: string;
      jasa_operasi: string;
      jasa_anestesi: string;
      insentif_eracs: string;
      jasa_penunjang: string;
      jasa_jaga_visite: string;
      potongan_pengganti: string;
      penyesuaian_kepantasan: string;
    };
    total_bruto: string;
    total_pajak: string;
    total_diterima: string;
    total_diterima_format: string;
    status_verifikasi: string;
    catatan: string;
    tanggal_perhitungan: string;
  };
}

export interface datapegawairemunerasi {
  periode: {
    id_periode: string;
    nama_periode: string;
  };
  remunerasi_pegawai: [
    {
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
      };
    }
  ];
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

export interface RiwayatPerubahanItem {
  id_riwayat: number;
  id_perhitungan: number;
  id_pegawai: string;
  nama_pegawai: string;
  nip: string;
  profesi: string;
  unit_kerja: string;
  nilai_sebelum: number;
  nilai_sebelum_format: string;
  nilai_sesudah: number;
  nilai_sesudah_format: string;
  selisih: number;
  selisih_format: string;
  alasan_perubahan: string;
  diubah_oleh: string;
  waktu_perubahan: string;
}

export interface ResetPerhitunganPayload {
  id_periode: number;
  total_diterima_baru: number;
  alasan_perubahan: string;
}

export interface VerifikasiPayload {
  id_periode?: number;
  catatan?: string;
}

export interface TolakVerifikasiPayload {
  id_periode: number;
  catatan_revisi: string;
}

export const remunerasiService = {
  getRemunerasiById: async (
    id_pegawai: string,
    id_periode?: number
  ): Promise<RemunerasiDetailProps> => {
    const token = localStorage.getItem("token");
    const response = await axios.get(`${API_URL}/api/remunerasi/${id_pegawai}`, {
      headers: {
        Authorization: `Bearer ${token}`,
        Accept: "application/json",
      },
      params: id_periode ? { id_periode } : undefined,
    });
    return response.data.data;
  },

  getRiwayatPeriode: async (params?: { id_pegawai?: string }) => {
    const token = localStorage.getItem("token");
    const response = await axios.get(`${API_URL}/api/remunerasi/riwayat-periode`, {
      headers: {
        Authorization: `Bearer ${token}`,
        Accept: "application/json",
      },
      params,
    });
    return response.data;
  },

  getRincianRiwayat: async (
    id_periode: string | number,
    params?: { id_pegawai?: string }
  ) => {
    const token = localStorage.getItem("token");
    const idPegawai = params?.id_pegawai;

    if (!idPegawai) {
      throw new Error("ID Pegawai tidak ditemukan untuk mengambil detail remunerasi.");
    }

    const response = await axios.get(`${API_URL}/api/remunerasi/${idPegawai}`, {
      headers: {
        Authorization: `Bearer ${token}`,
        Accept: "application/json",
      },
      params: {
        id_periode: Number(id_periode),
      },
    });

    return response.data;
  },
};

export const DataRemunerasi = {
  getAllRemunerasi: async (id_periode?: number): Promise<ResponseStatusRemunerasi> => {
    const token = localStorage.getItem("token");
    const response = await axios.get(
      `${API_URL}/api/remunerasi/status-verifikasi`,
      {
        headers: {
          Authorization: `Bearer ${token}`,
          Accept: "application/json",
        },
        params: id_periode ? { id_periode } : undefined,
      }
    );
    return response.data.data;
  },

  getRemunerasiIndex: async (params?: {
    id_periode?: number;
    status_verifikasi?: string;
  }) => {
    const token = localStorage.getItem("token");
    const response = await axios.get(`${API_URL}/api/remunerasi`, {
      headers: {
        Authorization: `Bearer ${token}`,
        Accept: "application/json",
      },
      params,
    });
    return response.data.data;
  },

  importExcel: async (file: File) => {
    const token = localStorage.getItem("token");
    const formData = new FormData();
    formData.append("file", file);

    const response = await axios.post(`${API_URL}/api/remunerasi/import`, formData, {
      headers: {
        Authorization: `Bearer ${token}`,
        "Content-Type": "multipart/form-data",
        Accept: "application/json",
      },
    });
    return response.data;
  },

  getPreviewImport: async () => {
    const token = localStorage.getItem("token");
    const response = await axios.get(`${API_URL}/api/remunerasi/import/preview`, {
      headers: {
        Authorization: `Bearer ${token}`,
        Accept: "application/json",
      },
    });
    return response.data.data || response.data;
  },

  simpanPerhitungan: async (payload: any) => {
    const token = localStorage.getItem("token");
    const response = await axios.post(
      `${API_URL}/api/remunerasi/simpan-perhitungan`,
      payload,
      {
        headers: {
          Authorization: `Bearer ${token}`,
          Accept: "application/json",
          "Content-Type": "application/json",
        },
      }
    );
    return response.data;
  },

  hitungRemunerasi: async (id_periode: number) => {
    const token = localStorage.getItem("token");
    const response = await axios.post(
      `${API_URL}/api/remunerasi/hitung`,
      { id_periode },
      {
        headers: {
          Authorization: `Bearer ${token}`,
          Accept: "application/json",
          "Content-Type": "application/json",
        },
      }
    );
    return response.data;
  },

  ajukanVerifikasi: async (id_pegawai: string, id_periode: number) => {
    const token = localStorage.getItem("token");
    const response = await axios.post(
      `${API_URL}/api/remunerasi/${id_pegawai}/ajukan`,
      { id_periode },
      {
        headers: {
          Authorization: `Bearer ${token}`,
          Accept: "application/json",
          "Content-Type": "application/json",
        },
      }
    );
    return response.data;
  },

  kirimSemuaVerifikasi: async (id_periode: number) => {
    const token = localStorage.getItem("token");
    const response = await axios.post(
      `${API_URL}/api/remunerasi/kirim-semua`,
      { id_periode },
      {
        headers: {
          Authorization: `Bearer ${token}`,
          Accept: "application/json",
          "Content-Type": "application/json",
        },
      }
    );
    return response.data;
  },

  resetPerhitungan: async (
    id_pegawai: string,
    payload: ResetPerhitunganPayload
  ) => {
    const token = localStorage.getItem("token");
    const response = await axios.put(
      `${API_URL}/api/remunerasi/${id_pegawai}/reset`,
      payload,
      {
        headers: {
          Authorization: `Bearer ${token}`,
          Accept: "application/json",
          "Content-Type": "application/json",
        },
      }
    );
    return response.data;
  },

  penyesuaian: async (id_pegawai: string, payload: ResetPerhitunganPayload) => {
    const token = localStorage.getItem("token");
    const response = await axios.put(
      `${API_URL}/api/remunerasi/${id_pegawai}/penyesuaian`,
      payload,
      {
        headers: {
          Authorization: `Bearer ${token}`,
          Accept: "application/json",
          "Content-Type": "application/json",
        },
      }
    );
    return response.data;
  },

  verifikasi: async (id_pegawai: string, payload?: VerifikasiPayload) => {
    const token = localStorage.getItem("token");
    const response = await axios.post(
      `${API_URL}/api/remunerasi/${id_pegawai}/verifikasi`,
      payload || {},
      {
        headers: {
          Authorization: `Bearer ${token}`,
          Accept: "application/json",
          "Content-Type": "application/json",
        },
      }
    );
    return response.data;
  },

  tolakVerifikasi: async (
    id_pegawai: string,
    payload: TolakVerifikasiPayload
  ) => {
    const token = localStorage.getItem("token");
    const response = await axios.post(
      `${API_URL}/api/remunerasi/${id_pegawai}/tolak`,
      payload,
      {
        headers: {
          Authorization: `Bearer ${token}`,
          Accept: "application/json",
          "Content-Type": "application/json",
        },
      }
    );
    return response.data;
  },

  verifikasiSemua: async (payload: { id_periode: number; catatan?: string }) => {
    const token = localStorage.getItem("token");
    const response = await axios.post(
      `${API_URL}/api/remunerasi/verifikasi-semua`,
      payload,
      {
        headers: {
          Authorization: `Bearer ${token}`,
          Accept: "application/json",
          "Content-Type": "application/json",
        },
      }
    );
    return response.data;
  },

  getRiwayatPerubahan: async (
    id_pegawai?: string,
    id_periode?: number
  ): Promise<RiwayatPerubahanItem[]> => {
    const token = localStorage.getItem("token");
    const url = id_pegawai
      ? `${API_URL}/api/remunerasi/${id_pegawai}/riwayat-perubahan`
      : `${API_URL}/api/remunerasi/riwayat-perubahan`;

    const response = await axios.get(url, {
      headers: {
        Authorization: `Bearer ${token}`,
        Accept: "application/json",
      },
      params: id_periode ? { id_periode } : undefined,
    });
    return response.data.data;
  },
};