import React from 'react';
import { useNavigate, useParams } from 'react-router-dom';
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
  pegawaiInfo,
  onCancel,
  onRincian,
}: RiwayatProps) => {
  const navigate = useNavigate();
  const { id_periode } = useParams();

  const getFirstPeriodeId = () => {
    for (const tahunItem of daftarTahun) {
      const list = tahunItem?.daftar_periode ?? tahunItem?.periode ?? [];
      if (Array.isArray(list) && list.length > 0) {
        const first = list[0];
        const id = first?.id_periode ?? first?.id_perhitungan ?? first?.id;
        if (id !== undefined && id !== null && id !== '') {
          return id;
        }
      }
    }
    return undefined;
  };

  const targetPeriodeId = id_periode || getFirstPeriodeId();

  const handleLihatSlipGaji = () => {
    if (!targetPeriodeId) return;
    navigate(`/Pegawai/Slip-gaji/${targetPeriodeId}`);
  };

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
    <div>
      <div className="flex flex-col md:flex-row md:items-center justify-between gap-3 md:gap-0">
        <div className="font-jakarta">
          <Label
            namaLabel="Riwayat Remunerasi"
            classname="font-bold text-[20px] md:text-[24px] text-[#0F172A]"
          />
          <Label
            namaLabel="Lihat remunerasi yang telah Anda terima berdasarkan bulan dan tahun."
            classname="font-inter text-[13px] md:text-[14px] text-[#64748B]"
          />
        </div>
        <div className="w-full md:w-auto">
          <Button
            namaBtn="Lihat Slip Gaji"
            bg="bg-[#14B8A6]"
            classname="w-full md:w-auto"
            onClick={handleLihatSlipGaji}
            disabled={!targetPeriodeId}
          />
        </div>
      </div>

      <div className="bg-white p-4 md:p-5 rounded-t-xl border border-[#E2E8F0] mt-5">
        <div className="flex items-center justify-between gap-2">
          <div>
            <Label
              namaLabel="Daftar Periode"
              classname="font-jakarta font-bold text-[15px] md:text-[16px] text-[#1E293B]"
            />
            <Label
              namaLabel="Pilih periode untuk melihat rincian remunerasi Anda."
              classname="text-[12px] text-[#64748B]"
            />
          </div>
          <div className="shrink-0">
            <Label
              namaLabel={`${hitungTotalPeriode()} periode`}
              classname="font-jakarta font-bold text-[12px] text-[#0F766E]"
            />
          </div>
        </div>
      </div>

      {daftarTahun.length === 0 ? (
        <div className="border-t border-[#E2E8F0] bg-white font-jakarta border-x">
          <div className="mx-4 md:mx-5 py-6 text-center">
            <Label
              namaLabel="Belum ada riwayat remunerasi"
              classname="font-bold text-[14px] text-[#0F172A]"
            />
            <Label
              namaLabel="Riwayat akan muncul setelah perhitungan remunerasi diverifikasi."
              classname="text-[12px] text-[#64748B]"
            />
          </div>
        </div>
      ) : (
        daftarTahun.map((tahunItem: any, idx: number) => {
          const tahun = tahunItem?.tahun ?? tahunItem?.nama_tahun ?? '-';
          const listPeriode = tahunItem?.daftar_periode ?? tahunItem?.periode ?? [];
          const jumlahPeriode = tahunItem?.jumlah_periode ?? listPeriode.length;

          return (
            <div key={`${tahun}-${idx}`}>
              <div className="bg-[#F8FAFC] border-x border-[#E2E8F0] py-2 flex justify-between items-center">
                <div className="mx-4 md:mx-5">
                  <Label
                    namaLabel={String(tahun)}
                    classname="font-jakarta font-bold text-[14px] text-[#475569]"
                  />
                </div>
                <div className="mx-4 md:mx-5">
                  <Label
                    namaLabel={`${jumlahPeriode} periode`}
                    classname="text-[12px] text-[#64748B]"
                  />
                </div>
              </div>

              <div className="bg-white border-x border-[#E2E8F0] font-jakarta">
                {Array.isArray(listPeriode) && listPeriode.length > 0 ? (
                  listPeriode.map((item: any, i: number) => {
                    const idPeriode = item.id_periode ?? item.id_perhitungan ?? item.id;
                    const namaPeriode =
                      item.nama_periode ?? item.periode?.nama_periode ?? item.nama ?? '-';
                    const statusLabel = item.status_label ?? 'Remunerasi diterima';

                    return (
                      <div key={idPeriode ?? i} className="border-t border-[#E2E8F0] mx-4 md:mx-5 py-4">
                        <div className="flex items-center justify-between gap-3">
                          <div>
                            <Label
                              namaLabel={namaPeriode}
                              classname="font-bold text-[14px] text-[#0F172A]"
                            />
                            <Label
                              namaLabel={statusLabel}
                              classname="text-[12px] text-[#64748B]"
                            />
                          </div>
                          <div className="shrink-0">
                            <span
                              onClick={() => handleLihatRincian(idPeriode)}
                              className="font-bold text-[12px] text-[#0F766E] cursor-pointer hover:underline"
                            >
                              Lihat rincian →
                            </span>
                          </div>
                        </div>
                      </div>
                    );
                  })
                ) : (
                  <div className="border-t border-[#E2E8F0] py-4 text-center">
                    <Label
                      namaLabel={`Tidak ada periode di tahun ${tahun}.`}
                      classname="text-[12px] text-[#94A3B8]"
                    />
                  </div>
                )}
              </div>
            </div>
          );
        })
      )}

      <div className="mt-5">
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