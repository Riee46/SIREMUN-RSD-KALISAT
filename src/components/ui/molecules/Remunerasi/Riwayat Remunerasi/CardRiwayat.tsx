import React from 'react';
import { useNavigate } from 'react-router-dom';
import Label from '../../../atoms/Label';
import Button from '../../../atoms/Button';

interface RiwayatProps {
  daftarTahun?: any[];
  totalPeriode?: number;
  pegawaiInfo?: any;
  onCancel?: () => void;
  onRincian?: (id_periode: number) => void;
}

const CardRiwayat = ({
  daftarTahun = [],
  totalPeriode,
  onCancel,
  onRincian,
}: RiwayatProps) => {
  const navigate = useNavigate();

  const handleLihatRincian = (idPeriode: number | string) => {
    if (!idPeriode) return;
    if (onRincian) {
      onRincian(Number(idPeriode));
    } else {
      navigate(`/riwayat-remunerasi/detail/${idPeriode}`);
    }
  };

  const hitungTotalPeriode = () => {
    if (typeof totalPeriode === 'number') return totalPeriode;
    return daftarTahun.reduce((acc: number, t: any) => {
      const list = t?.daftar_periode ?? t?.periode ?? [];
      return acc + (Array.isArray(list) ? list.length : 0);
    }, 0);
  };

  return (
    <div className="min-w-0 overflow-hidden">
      <div className="font-jakarta min-w-0">
        <Label
          namaLabel="Riwayat Remunerasi"
          classname="font-bold text-[20px] sm:text-[24px] text-[#0F172A] leading-snug break-words"
        />
        <Label
          namaLabel="Lihat remunerasi yang telah Anda terima berdasarkan bulan dan tahun."
          classname="font-inter text-[12px] sm:text-[14px] text-[#64748B] leading-snug break-words mt-0.5"
        />
      </div>

      <div className="bg-white p-4 sm:p-5 rounded-t-xl border border-[#E2E8F0] mt-4 sm:mt-5 min-w-0">
        <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-1.5 sm:gap-3 min-w-0">
          <div className="min-w-0">
            <Label
              namaLabel="Daftar Periode"
              classname="font-jakarta font-bold text-[15px] sm:text-[16px] text-[#1E293B] break-words"
            />
            <Label
              namaLabel="Pilih periode untuk melihat rincian remunerasi Anda."
              classname="text-[11px] sm:text-[12px] text-[#64748B] break-words mt-0.5"
            />
          </div>
          <div className="self-start sm:self-auto shrink-0">
            <Label
              namaLabel={`${hitungTotalPeriode()} periode`}
              classname="font-jakarta font-bold text-[11px] sm:text-[12px] text-[#0F766E] whitespace-nowrap"
            />
          </div>
        </div>
      </div>

      {daftarTahun.length === 0 ? (
        <div className="border-t border-[#E2E8F0] bg-white font-jakarta border-x min-w-0">
          <div className="mx-4 sm:mx-5 py-6 text-center">
            <Label
              namaLabel="Belum ada riwayat remunerasi"
              classname="font-bold text-[13px] sm:text-[14px] text-[#0F172A]"
            />
            <Label
              namaLabel="Riwayat akan muncul setelah perhitungan remunerasi diverifikasi."
              classname="text-[11px] sm:text-[12px] text-[#64748B] mt-0.5"
            />
          </div>
        </div>
      ) : (
        daftarTahun.map((tahunItem: any, idx: number) => {
          const tahun = tahunItem?.tahun ?? tahunItem?.nama_tahun ?? '-';
          const listPeriode = tahunItem?.daftar_periode ?? tahunItem?.periode ?? [];
          const jumlahPeriode = tahunItem?.jumlah_periode ?? listPeriode.length;

          return (
            <div key={`${tahun}-${idx}`} className="min-w-0">
              <div className="bg-[#F8FAFC] border-x border-[#E2E8F0] py-2 flex justify-between items-center gap-2 min-w-0">
                <div className="mx-4 sm:mx-5 min-w-0">
                  <Label
                    namaLabel={String(tahun)}
                    classname="font-jakarta font-bold text-[13px] sm:text-[14px] text-[#475569] break-words"
                  />
                </div>
                <div className="mx-4 sm:mx-5 shrink-0">
                  <Label
                    namaLabel={`${jumlahPeriode} periode`}
                    classname="text-[11px] sm:text-[12px] text-[#64748B] whitespace-nowrap"
                  />
                </div>
              </div>

              <div className="bg-white border-x border-[#E2E8F0] font-jakarta min-w-0">
                {Array.isArray(listPeriode) && listPeriode.length > 0 ? (
                  listPeriode.map((item: any, i: number) => {
                    const idPeriode = item.id_periode ?? item.id_perhitungan ?? item.id;
                    const namaPeriode =
                      item.nama_periode ?? item.periode?.nama_periode ?? item.nama ?? '-';
                    const statusLabel = item.status_label ?? 'Remunerasi diterima';

                    return (
                      <div key={idPeriode ?? i} className="border-t border-[#E2E8F0] px-4 sm:mx-5 sm:px-0 py-3.5 sm:py-4 min-w-0">
                        <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-2 sm:gap-3 min-w-0">
                          <div className="min-w-0 flex-1">
                            <Label
                              namaLabel={namaPeriode}
                              classname="font-bold text-[13px] sm:text-[14px] text-[#0F172A] leading-snug break-words"
                            />
                            <Label
                              namaLabel={statusLabel}
                              classname="text-[11px] sm:text-[12px] text-[#64748B] leading-snug break-words mt-0.5"
                            />
                          </div>
                          <div className="self-end sm:self-auto shrink-0">
                            <button
                              type="button"
                              onClick={() => handleLihatRincian(idPeriode)}
                              className="font-bold text-[11px] sm:text-[12px] text-[#0F766E] cursor-pointer hover:underline whitespace-nowrap py-0.5"
                            >
                              Lihat rincian →
                            </button>
                          </div>
                        </div>
                      </div>
                    );
                  })
                ) : (
                  <div className="border-t border-[#E2E8F0] py-4 px-4 text-center">
                    <Label
                      namaLabel={`Tidak ada periode di tahun ${tahun}.`}
                      classname="text-[11px] sm:text-[12px] text-[#94A3B8]"
                    />
                  </div>
                )}
              </div>
            </div>
          );
        })
      )}

      <div className="mt-4 sm:mt-5">
        <Button
          namaBtn="Kembali"
          bg="bg-white"
          classname="border border-[#0F766E] w-full sm:w-auto"
          textColor="text-[#0F766E]"
          onClick={onCancel}
        />
      </div>
    </div>
  );
};

export default CardRiwayat;