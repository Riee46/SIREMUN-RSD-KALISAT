import React from 'react'
import { useNavigate } from 'react-router-dom'
import Label from '../../../atoms/Label'
import Button from '../../../atoms/Button';

interface RiwayatProps {
    daftarTahun?: any[];
    totalPeriode?: number;
    pegawaiInfo?: any;
    onCancel?: () => void;
    onRincian?: (id_periode: number) => void;
}

const CardRiwayat = ({ daftarTahun = [], totalPeriode, pegawaiInfo, onCancel, onRincian }: RiwayatProps) => {
  const navigate = useNavigate();

  const handleLihatRincian = (id_periode: number) => {
    if (onRincian) {
      onRincian(id_periode);
    } else {
      navigate(`/riwayat-remunerasi/detail/${id_periode}`);
    }
  };

  const hitungTotalPeriode = () => {
    if (typeof totalPeriode === 'number') return totalPeriode
    return daftarTahun.reduce((acc: number, t: any) => {
      const list = t?.daftar_periode ?? t?.periode ?? []
      return acc + (Array.isArray(list) ? list.length : 0)
    }, 0)
  }

  return (
    <div>
        <div className='font-jakarta mt-5'>
            <Label namaLabel='Riwayat Remunerasi' classname='font-bold text-[24px] text-[#0F172A]'/>
            <Label namaLabel='Lihat remunerasi yang telah Anda terima berdasarkan bulan dan tahun.' classname='font-inter text-[14px] text-[#64748B]'/>
        </div>

        <div className='bg-white p-5 rounded-t-xl border border-[#E2E8F0] mt-5'>
            <div className='flex items-center justify-between'>
                <div>
                    <Label namaLabel='Daftar Periode' classname='font-jakarta font-bold text-[16px] text-[#1E293B]'/>
                    <Label namaLabel='Pilih periode untuk melihat rincian remunerasi Anda.' classname='text-[12px] text-[#64748B]'/>
                </div>
                <div>
                    <Label namaLabel={`${hitungTotalPeriode()} periode`} classname='font-jakarta font-bold text-[12px] text-[#0F766E]'/>
                </div>
            </div>
        </div>

        {daftarTahun.length === 0 ? (
          <div className='border-t border-[#E2E8F0] bg-white font-jakarta border-x'>
            <div className='mx-5 py-6 text-center'>
              <Label namaLabel='Belum ada riwayat remunerasi' classname='font-bold text-[14px] text-[#0F172A]'/>
              <Label namaLabel='Riwayat akan muncul setelah perhitungan remunerasi diverifikasi.' classname='text-[12px] text-[#64748B]'/>
            </div>
          </div>
        ) : (
          daftarTahun.map((tahunItem: any, idx: number) => {
            const tahun = tahunItem?.tahun ?? tahunItem?.nama_tahun ?? '-'
            const listPeriode = tahunItem?.daftar_periode ?? tahunItem?.periode ?? []
            const jumlahPeriode = tahunItem?.jumlah_periode ?? listPeriode.length

            return (
              <div key={`${tahun}-${idx}`}>
                <div className='bg-[#F8FAFC] border-x border-[#E2E8F0] py-2 flex justify-between items-center'>
                    <div className='mx-5'>
                        <Label namaLabel={tahun} classname='font-jakarta font-bold text-[14px] text-[#475569]'/>
                    </div>
                    <div className='mx-5'>
                        <Label namaLabel={`${jumlahPeriode} periode`} classname='text-[12px] text-[#64748B]'/>
                    </div>
                </div>

                <div className='bg-white border-x border-[#E2E8F0] font-jakarta'>
                  {Array.isArray(listPeriode) && listPeriode.length > 0 ? (
                    listPeriode.map((item: any, i: number) => {
                      // PASTIKAN ID_PERIODE DIAMBIL DENGAN BENAR
                      const idPeriode = item.id_periode ?? item.id_perhitungan ?? item.id
                      const namaPeriode = item.nama_periode ?? item.periode?.nama_periode ?? item.nama ?? '-'
                      const statusLabel = item.status_label ?? 'Remunerasi diterima'

                      return (
                        <div key={idPeriode ?? i} className='border-t border-[#E2E8F0] mx-5 py-4'>
                            <div className='flex items-center justify-between'>
                                <div>
                                    <Label namaLabel={namaPeriode} classname='font-bold text-[14px] text-[#0F172A]'/>
                                    <Label namaLabel={statusLabel} classname='text-[12px] text-[#64748B]'/>
                                </div>
                                <div>
                                    <span
                                      onClick={() => handleLihatRincian(idPeriode)}
                                      className='font-bold text-[12px] text-[#0F766E] cursor-pointer hover:underline'
                                    >
                                      Lihat rincian →
                                    </span>
                                </div>
                            </div>
                        </div>
                      )
                    })
                  ) : (
                    <div className='border-t border-[#E2E8F0] py-4 text-center'>
                      <Label namaLabel={`Tidak ada periode di tahun ${tahun}.`} classname='text-[12px] text-[#94A3B8]'/>
                    </div>
                  )}
                </div>
              </div>
            )
          })
        )}

        <div className='mt-5'>
            <Button namaBtn='Kembali' bg='bg-white' classname='border border-[#0F766E]' textColor='text-[#0F766E]' onClick={onCancel}/>
        </div>
    </div>
  )
}

export default CardRiwayat