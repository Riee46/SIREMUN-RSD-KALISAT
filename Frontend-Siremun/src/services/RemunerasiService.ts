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
  tarif_ok: optionalFloat(currentForm.operasi),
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

export const extractManualFormAndDokterFromDetail = (
  detailPayload: any,
  fallbackDokter: any = {}
) => {
  const raw = detailPayload?.data ?? detailPayload ?? {};
  const rincian = raw?.rincian_remunerasi ?? {};
  const pegawai = raw?.pegawai ?? raw?.identitas_dokter ?? rincian?.identitas_dokter ?? {};
  const kategori = raw?.kategori ?? rincian?.kategori ?? fallbackDokter?.kategori ?? {};
  const dExcel = raw?.data_excel ?? rincian?.data_excel ?? {};
  const dManual = raw?.tambahan_manual ?? rincian?.tambahan_manual ?? {};
  const dKomponen = raw?.komponen ?? rincian?.komponen ?? {};
  const dPasien =
    raw?.jumlah_pasien_kategori ??
    rincian?.jumlah_pasien_kategori ??
    dExcel?.pasien ??
    raw?.jumlah_tindakan ??
    {};
  const dInput = raw?.input_manual ?? rincian?.input_manual ?? dManual?.input ?? {};
  const dPengurangan = raw?.pengurangan ?? rincian?.pengurangan ?? {};
  const dHasil = raw?.hasil_akhir ?? rincian?.hasil_akhir ?? {};

  const numOrZero = (val: any): number => {
    const n = Number(val);
    return Number.isFinite(n) ? n : 0;
  };

  const rjUmumJasa = numOrZero(kategori?.rj_umum?.nominal_jasa ?? dExcel?.rj_umum ?? dKomponen?.rj_umum);
  const rjBpjsJasa = numOrZero(kategori?.rj_bpjs?.nominal_jasa ?? dExcel?.rj_bpjs ?? dKomponen?.rj_bpjs);
  const riUmumJasa = numOrZero(kategori?.ri_umum?.nominal_jasa ?? dExcel?.ri_umum ?? dKomponen?.ri_umum);
  const riBpjsJasa = numOrZero(kategori?.ri_bpjs?.nominal_jasa ?? dExcel?.ri_bpjs ?? dKomponen?.ri_bpjs);
  const raberJasa = numOrZero(kategori?.raber?.nominal_jasa ?? dExcel?.raber ?? dKomponen?.raber);
  const okJasa = numOrZero(
    kategori?.ok?.nominal_jasa ?? dExcel?.operasi_ok ?? dKomponen?.operasi_ok ?? dManual?.operasi
  );

  const tarifRjUmum =
    dInput?.rjUmumManual !== undefined
      ? numOrZero(dInput.rjUmumManual)
      : numOrZero(kategori?.rj_umum?.total_tarif) || (rjUmumJasa > 0 ? Math.round(rjUmumJasa / 0.17) : 0);
  const tarifRjBpjs =
    dInput?.rjBpjsManual !== undefined
      ? numOrZero(dInput.rjBpjsManual)
      : numOrZero(kategori?.rj_bpjs?.total_tarif) || (rjBpjsJasa > 0 ? Math.round(rjBpjsJasa / 0.17) : 0);
  const tarifRiUmum =
    dInput?.riUmumManual !== undefined
      ? numOrZero(dInput.riUmumManual)
      : numOrZero(kategori?.ri_umum?.total_tarif) || (riUmumJasa > 0 ? Math.round(riUmumJasa / 0.07) : 0);
  const tarifRiBpjs =
    dInput?.riBpjsManual !== undefined
      ? numOrZero(dInput.riBpjsManual)
      : numOrZero(kategori?.ri_bpjs?.total_tarif) || (riBpjsJasa > 0 ? Math.round(riBpjsJasa / 0.07) : 0);
  const tarifRaber =
    dInput?.raberManual !== undefined ? numOrZero(dInput.raberManual) : Math.round(raberJasa);
  const tarifOk =
    dInput?.operasi !== undefined
      ? numOrZero(dInput.operasi)
      : numOrZero(kategori?.ok?.total_tarif) || (okJasa > 0 ? Math.round(okJasa / 0.15) : 0);

  const igdJasa = numOrZero(dManual?.igd ?? dKomponen?.jasa_igd);
  const anestesiJasa = numOrZero(dManual?.anestesi ?? dKomponen?.jasa_anestesi);
  const eracsJasa = numOrZero(dManual?.eracs ?? dKomponen?.insentif_eracs);
  const xrayJasa = numOrZero(dManual?.radiologi_xray ?? dKomponen?.jasa_radiologi_xray);
  const usgJasa = numOrZero(dManual?.radiologi_usg ?? dKomponen?.jasa_radiologi_usg);
  const patologiJasa = numOrZero(dManual?.patologi_klinik ?? dKomponen?.jasa_patologi_klinik);
  const ekoJasa = numOrZero(dManual?.ekokardiografi ?? dKomponen?.jasa_ekokardiografi);
  const opMataJasa = numOrZero(dManual?.operasi_mata ?? dKomponen?.jasa_operasi_mata);
  const penguranganVal = numOrZero(
    dPengurangan?.pengurangan_jasa_pelayanan ??
      raw?.potongan_pengganti ??
      dKomponen?.potongan_pengganti
  );
  const kepantasanVal = numOrZero(
    raw?.penyesuaian_kepantasan ??
      rincian?.penyesuaian_kepantasan ??
      dHasil?.penyesuaian_kepantasan ??
      dManual?.jasa_kepantasan ??
      dKomponen?.penyesuaian_kepantasan
  );
  const catatanVal =
    raw?.catatan_penyesuaian ??
    rincian?.catatan_penyesuaian ??
    rincian?.catatan ??
    dManual?.penyesuaian_remunerasi?.alasan ??
    fallbackDokter?.catatan_penyesuaian ??
    null;

  const hydratedForm = {
    rjBpjsManual: String(Math.round(tarifRjBpjs)),
    jumlahPasienRjBpjs: String(
      Math.trunc(numOrZero(dPasien?.rj_bpjs ?? kategori?.rj_bpjs?.pasien ?? raw?.jumlah_pasien_rj_bpjs))
    ),
    rjUmumManual: String(Math.round(tarifRjUmum)),
    jumlahPasienRjUmum: String(
      Math.trunc(numOrZero(dPasien?.rj_umum ?? kategori?.rj_umum?.pasien ?? raw?.jumlah_pasien_rj_umum))
    ),
    riBpjsManual: String(Math.round(tarifRiBpjs)),
    jumlahPasienRiBpjs: String(
      Math.trunc(numOrZero(dPasien?.ri_bpjs ?? kategori?.ri_bpjs?.pasien ?? raw?.jumlah_pasien_ri_bpjs))
    ),
    riUmumManual: String(Math.round(tarifRiUmum)),
    jumlahPasienRiUmum: String(
      Math.trunc(numOrZero(dPasien?.ri_umum ?? kategori?.ri_umum?.pasien ?? raw?.jumlah_pasien_ri_umum))
    ),
    raberManual: String(Math.round(tarifRaber)),
    jumlahPasienRaber: String(
      Math.trunc(numOrZero(dPasien?.raber ?? kategori?.raber?.pasien ?? raw?.jumlah_pasien_raber))
    ),
    shiftIgd: String(
      Math.trunc(
        numOrZero(
          dInput?.shiftIgd ??
            dManual?.jumlah_shift_igd ??
            dPasien?.igd ??
            (igdJasa > 0 ? Math.round(igdJasa / 350000) : 0)
        )
      )
    ),
    kondisiJaga: "Ada internship",
    anestesi: String(
      Math.round(
        dInput?.anestesi !== undefined
          ? numOrZero(dInput.anestesi)
          : anestesiJasa > 0
            ? anestesiJasa / 0.06
            : 0
      )
    ),
    jumlahPasienAnestesi: String(
      Math.trunc(
        numOrZero(
          dInput?.jumlahPasienAnestesi ??
            dPasien?.anestesi ??
            dManual?.jumlah_anestesi ??
            raw?.jumlah_pasien_anestesi
        )
      )
    ),
    eracs: String(
      Math.trunc(
        numOrZero(
          dInput?.eracs ??
            dManual?.jumlah_eracs ??
            dPasien?.eracs ??
            (eracsJasa > 0 ? Math.round(eracsJasa / 100000) : 0)
        )
      )
    ),
    xray: String(
      Math.trunc(
        numOrZero(
          dInput?.xray ??
            dManual?.jumlah_pasien_xray ??
            dPasien?.radiologi_xray ??
            (xrayJasa > 0 ? Math.round(xrayJasa / 8000) : 0)
        )
      )
    ),
    usg: String(
      Math.trunc(
        numOrZero(
          dInput?.usg ??
            dManual?.jumlah_pasien_usg ??
            dPasien?.radiologi_usg ??
            (usgJasa > 0 ? Math.round(usgJasa / 50000) : 0)
        )
      )
    ),
    patologi: String(
      Math.trunc(
        numOrZero(
          dInput?.patologi ??
            dManual?.jumlah_tindakan_patologi ??
            dPasien?.patologi_klinik ??
            (patologiJasa > 0 ? Math.round(patologiJasa / 2000) : 0)
        )
      )
    ),
    ekokardiografi: String(
      Math.trunc(
        numOrZero(
          dInput?.ekokardiografi ??
            dManual?.jumlah_pasien_ekokardiografi ??
            dPasien?.ekokardiografi ??
            (ekoJasa > 0 ? Math.round(ekoJasa / 75000) : 0)
        )
      )
    ),
    operasiMata: String(
      Math.trunc(
        numOrZero(
          dInput?.operasiMata ??
            dManual?.jumlah_operasi_mata ??
            dPasien?.operasi_mata ??
            (opMataJasa > 0 ? Math.round(opMataJasa / 260000) : 0)
        )
      )
    ),
    operasi: String(Math.round(tarifOk)),
    jumlahPasienOperasi: String(
      Math.trunc(
        numOrZero(
          dInput?.jumlahPasienOperasi ??
            dPasien?.operasi ??
            kategori?.ok?.pasien ??
            raw?.jumlah_pasien_operasi
        )
      )
    ),
    jasaAwal: "0",
    minProfesi: "0",
    penyesuaianNominal: "0",
    penyesuaianAlasan: catatanVal || "",
    penguranganJasa: String(Math.round(penguranganVal)),
  };

  const enrichedKategori = {
    rj_umum: {
      pasien: Number(hydratedForm.jumlahPasienRjUmum) || 0,
      total_tarif: tarifRjUmum,
      nominal_jasa: rjUmumJasa,
    },
    ri_umum: {
      pasien: Number(hydratedForm.jumlahPasienRiUmum) || 0,
      total_tarif: tarifRiUmum,
      nominal_jasa: riUmumJasa,
    },
    ri_bpjs: {
      pasien: Number(hydratedForm.jumlahPasienRiBpjs) || 0,
      total_tarif: tarifRiBpjs,
      nominal_jasa: riBpjsJasa,
    },
    rj_bpjs: {
      pasien: Number(hydratedForm.jumlahPasienRjBpjs) || 0,
      total_tarif: tarifRjBpjs,
      nominal_jasa: rjBpjsJasa,
    },
    raber: {
      pasien: Number(hydratedForm.jumlahPasienRaber) || 0,
      total_tarif: tarifRaber,
      nominal_jasa: raberJasa,
    },
    ok: {
      pasien: Number(hydratedForm.jumlahPasienOperasi) || 0,
      total_tarif: tarifOk,
      nominal_jasa: okJasa,
    },
  };

  const totalBrutoVal = numOrZero(
    raw?.total_bruto ?? dHasil?.total_bruto ?? rincian?.total_bruto ?? fallbackDokter?.total_bruto
  );
  const totalPajakVal = numOrZero(
    raw?.total_pajak ??
      dHasil?.total_pajak ??
      dPengurangan?.pajak_pph21 ??
      rincian?.total_pajak ??
      fallbackDokter?.total_pajak
  );
  const totalDiterimaVal = numOrZero(
    raw?.total_diterima ??
      dHasil?.total_diterima ??
      rincian?.total_diterima ??
      fallbackDokter?.total_diterima
  );

  const resolvedIdPegawai =
    pegawai?.id_pegawai ?? fallbackDokter?.id_pegawai ?? fallbackDokter?.id ?? "";
  const resolvedNama =
    pegawai?.nama_pegawai ??
    pegawai?.nama_dokter ??
    pegawai?.nama ??
    fallbackDokter?.nama_pegawai ??
    fallbackDokter?.nama ??
    "-";

  const enrichedDokter = {
    ...fallbackDokter,
    id: resolvedIdPegawai || fallbackDokter?.id,
    id_pegawai: resolvedIdPegawai,
    nama: resolvedNama,
    nama_pegawai: resolvedNama,
    nama_dokter: resolvedNama,
    nik: pegawai?.nik ?? fallbackDokter?.nik ?? "-",
    nip: pegawai?.nip ?? fallbackDokter?.nip ?? "-",
    profesi: pegawai?.profesi ?? fallbackDokter?.profesi ?? "-",
    unit_kerja: pegawai?.unit_kerja ?? fallbackDokter?.unit_kerja ?? "-",
    kategori: enrichedKategori,
    penyesuaian_kepantasan: kepantasanVal,
    catatan_penyesuaian: catatanVal,
    potongan_pengganti: penguranganVal,
    total_bruto: totalBrutoVal,
    total_pajak: totalPajakVal,
    total_diterima: totalDiterimaVal,
    status_verifikasi:
      rincian?.status_verifikasi ??
      raw?.status_perhitungan ??
      fallbackDokter?.status_verifikasi ??
      "",
  };

  return { hydratedForm, enrichedDokter };
};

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