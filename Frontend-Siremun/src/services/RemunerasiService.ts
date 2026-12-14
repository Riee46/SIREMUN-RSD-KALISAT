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

const optionalInt = (val: any): number | null => {
  if (val === undefined || val === null || val === "") return null;
  const parsed = Number(val);
  return Number.isFinite(parsed) && parsed >= 0 ? Math.trunc(parsed) : null;
};

const optionalFloat = (val: any): number | null => {
  if (val === undefined || val === null || val === "") return null;
  const parsed = Number(val);
  return Number.isFinite(parsed) && parsed >= 0 ? parsed : null;
};

export const buildSimpanPerhitunganItem = (
  idPegawai: string | number,
  currentForm: Record<string, any> = {}
) => ({
  id_pegawai: idPegawai,
  tarif_rj_bpjs: optionalFloat(currentForm.rjBpjsManual),
  tarif_rj_umum: optionalFloat(currentForm.rjUmumManual),
  tarif_ri_bpjs: optionalFloat(currentForm.riBpjsManual),
  tarif_ri_umum: optionalFloat(currentForm.riUmumManual),
  nominal_raber: optionalFloat(currentForm.raberManual),
  tarif_ok: Number(currentForm.operasi) || 0,
  tarif_ok_operator: Number(currentForm.anestesi) || 0,
  igd_shift: Number(currentForm.shiftIgd) || 0,
  igd_ada_internsip: currentForm.kondisiJaga === "Ada internship",
  eracs_tindakan: Number(currentForm.eracs) || 0,
  xray_pasien: Number(currentForm.xray) || 0,
  usg_pasien: Number(currentForm.usg) || 0,
  patologi_tindakan: Number(currentForm.patologi) || 0,
  eko_pasien: Number(currentForm.ekokardiografi) || 0,
  operasi_mata_tindakan: Number(currentForm.operasiMata) || 0,
  pengurangan_jasa: Number(currentForm.penguranganJasa) || 0,
  nominal_penyesuaian: Number(currentForm.penyesuaianNominal) || 0,
  alasan_penyesuaian: currentForm.penyesuaianAlasan || "",
  jumlah_pasien_rj_bpjs: optionalInt(currentForm.jumlahPasienRjBpjs),
  jumlah_pasien_rj_umum: optionalInt(currentForm.jumlahPasienRjUmum),
  jumlah_pasien_ri_bpjs: optionalInt(currentForm.jumlahPasienRiBpjs),
  jumlah_pasien_ri_umum: optionalInt(currentForm.jumlahPasienRiUmum),
  jumlah_pasien_raber: optionalInt(currentForm.jumlahPasienRaber),
  jumlah_pasien_operasi: optionalInt(currentForm.jumlahPasienOperasi),
  jumlah_pasien_anestesi: optionalInt(currentForm.jumlahPasienAnestesi),
});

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

  importExcel: async (file: File | File[], id_periode?: number) => {
    const token = localStorage.getItem("token");
    let targetPeriode = id_periode;

    if (!targetPeriode || targetPeriode <= 0) {
      const periodeResponse = await axios.get(`${API_URL}/api/periode`, {
        headers: {
          Authorization: `Bearer ${token}`,
          Accept: "application/json",
        },
      });
      const periodeList: Array<{ id_periode: number; status?: string }> =
        periodeResponse.data?.data || [];
      const activePeriode =
        periodeList.find((p) => p.status === "aktif") ||
        periodeList[periodeList.length - 1];
      targetPeriode = activePeriode?.id_periode;
    }

    if (!targetPeriode || targetPeriode <= 0) {
      throw new Error(
        "Periode remunerasi belum tersedia. Silakan buat atau pilih periode terlebih dahulu."
      );
    }

    const formData = new FormData();
    const files = Array.isArray(file) ? file : [file];
    files.forEach((item) => {
      formData.append("files[]", item);
    });
    formData.append("id_periode", String(targetPeriode));

    const response = await axios.post(`${API_URL}/api/remunerasi/import`, formData, {
      headers: {
        Authorization: `Bearer ${token}`,
        Accept: "application/json",
      },
    });
    return response.data;
  },

  getPreviewImport: async (id_periode?: number) => {
    const token = localStorage.getItem("token");
    const response = await axios.get(`${API_URL}/api/remunerasi/import/preview`, {
      headers: {
        Authorization: `Bearer ${token}`,
        Accept: "application/json",
      },
      params: id_periode ? { id_periode } : undefined,
    });
    return response.data.data || response.data;
  },

  mulaiRemunerasiBaru: async (id_periode?: number) => {
    const token = localStorage.getItem("token");
    const response = await axios.post(
      `${API_URL}/api/remunerasi/mulai-baru`,
      id_periode ? { id_periode } : {},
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