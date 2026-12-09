import React, { useEffect, useState } from 'react'
import CardProfileDokterRiwayat from './Card Profile Dokter/CardProfileDokterRiwayat';
import { remunerasiService, DataRemunerasi, type RiwayatPerubahanItem } from '../../../../../services/RemunerasiService';
import Label from '../../../atoms/Label';
import Button from '../../../atoms/Button';
import { Icon } from '@iconify/react';

interface riwayatPerubahanProps { 
  dataDokter: any; 
  onCancel?: () => void; 
  idPeriode?: number; 
}

const RiwayatPerubahanRemunerasi = ({ dataDokter, onCancel, idPeriode }: riwayatPerubahanProps) => {
  const [detailData, setDetailData] = useState<any>(null)
  const [riwayatList, setRiwayatList] = useState<RiwayatPerubahanItem[]>([])
  const [isLoading, setIsLoading] = useState(true)

  const idPegawai = dataDokter?.id_pegawai || dataDokter?.id

  useEffect(() => {
    const fetchData = async () => {
      if (!idPegawai) {
        setIsLoading(false)
        return;
      }
      setIsLoading(true)
      try {
        const [detail, riwayat] = await Promise.all([
          remunerasiService.getRemunerasiById(idPegawai, idPeriode),
          DataRemunerasi.getRiwayatPerubahan(idPegawai, idPeriode)
        ])
        setDetailData(detail)
        setRiwayatList(riwayat || [])
      } catch (error) {
        console.error("Gagal mengambil riwayat perubahan remunerasi:", error)
      } finally {
        setIsLoading(false)
      }
    }
    fetchData()
  }, [idPegawai, idPeriode])

  if (isLoading) {
    return <div className='p-8 text-center text-gray-500'>Memuat data riwayat...</div>
  }

  const mergedData = {
    ...dataDokter,
    nama_pegawai: dataDokter?.nama_pegawai || dataDokter?.nama || detailData?.pegawai?.nama_pegawai,
    nip: dataDokter?.nip || detailData?.pegawai?.nip,
    profesi: dataDokter?.profesi || detailData?.pegawai?.profesi,
    periode: detailData?.periode || dataDokter?.periode
  }

  const latestRiwayat = riwayatList.length > 0 ? riwayatList[0] : null

  return (
    <div className='font-jakarta'>
        <div className='bg-white pt-4 md:pt-5 rounded-xl pb-6 md:pb-7 border border-[#E2E8F0]'>
            <div className='mx-4 md:mx-5'>
                <CardProfileDokterRiwayat dataDokter={mergedData}/>
            </div>
            {latestRiwayat ? (
              <>
                <div className='mx-4 md:mx-5 mt-5'>
                    <div className='flex flex-col md:flex-row gap-4'>
                        <div className='p-4 bg-[#F0F3FF] w-full rounded-xl flex flex-col justify-between'>
                            <div className='flex justify-between items-center gap-2'>
                                <Label namaLabel='TOTAL SEBELUM PERUBAHAN' classname='font-semibold text-[11px] text-[#6C7A77]'/>
                                <span className='text-[10px] bg-gray-200 px-2 py-0.5 rounded text-gray-700 shrink-0'>Awal</span>
                            </div>
                            <h2 className='text-[19px] md:text-[22px] font-bold text-[#0F172A] mt-3'>
                              {latestRiwayat.nilai_sebelum_format}
                            </h2>
                        </div>
                        <div className='p-4 bg-[#ECFDF5] w-full rounded-xl flex flex-col justify-between border border-[#A7F3D0]'>
                            <div className='flex justify-between items-center gap-2'>
                                <Label namaLabel='TOTAL SETELAH PERUBAHAN (FINAL)' classname='text-[#006A62] text-[11px] font-semibold'/>
                                <span className={`text-[11px] font-bold shrink-0 ${latestRiwayat.selisih >= 0 ? 'text-[#047857]' : 'text-[#DC2626]'}`}>
                                  {latestRiwayat.selisih_format}
                                </span>
                            </div>
                            <h2 className='text-[19px] md:text-[22px] font-bold text-[#065F46] mt-3'>
                              {latestRiwayat.nilai_sesudah_format}
                            </h2>
                        </div>
                    </div>
                </div>
                <div className='mx-4 md:mx-5 rounded-xl mt-5'>
                    <Label namaLabel='Alasan / Catatan Penyesuaian' classname='font-semibold text-[13px] text-[#111C2D] mb-2'/>
                    <div className='bg-[#F8FAFC] p-4 rounded-xl border border-[#E2E8F0] text-[13px] text-[#334155] leading-relaxed break-words'>
                        {latestRiwayat.alasan_perubahan || '-'}
                    </div>
                </div>
                <div className='mx-4 md:mx-5 mt-6 flex flex-col md:flex-row justify-between items-stretch md:items-center gap-3 pt-4 border-t border-[#F1F5F9]'>
                    <div className='text-[12px] text-[#6C7A77] flex flex-col gap-1'>
                        <span><strong>Diubah oleh:</strong> {latestRiwayat.diubah_oleh}</span>
                        <span><strong>Waktu Perubahan:</strong> {latestRiwayat.waktu_perubahan}</span>
                    </div>
                    <Button namaBtn='Kembali ke Daftar Pengajuan' icon='akar-icons:arrow-left' bg='bg-[#16B5A8]' classname='w-full md:w-auto justify-center' onClick={onCancel}/>
                </div>
                {riwayatList.length > 1 && (
                  <div className='mx-4 md:mx-5 mt-8'>
                    <h4 className='font-bold text-[14px] text-[#0F172A] mb-3'>Log Riwayat Perubahan Sebelumnya</h4>
                    <div className='w-full overflow-x-auto border border-[#E2E8F0] rounded-xl'>
                      <div className='min-w-[680px]'>
                        <div className='bg-[#F8FAFC] grid grid-cols-4 px-4 py-2 text-[11px] font-bold text-[#64748B]'>
                          <span>WAKTU</span>
                          <span>DIUBAH OLEH</span>
                          <span>NILAI (SEBELUM &rarr; SESUDAH)</span>
                          <span>CATATAN</span>
                        </div>
                        {riwayatList.slice(1).map((log) => (
                          <div key={log.id_riwayat} className='grid grid-cols-4 gap-2 px-4 py-3 border-t border-[#F1F5F9] text-[12px] text-[#334155] items-center'>
                            <span>{log.waktu_perubahan}</span>
                            <span>{log.diubah_oleh}</span>
                            <span>{log.nilai_sebelum_format} &rarr; <strong>{log.nilai_sesudah_format}</strong></span>
                            <span>{log.alasan_perubahan}</span>
                          </div>
                        ))}
                      </div>
                    </div>
                  </div>
                )}
              </>
            ) : (
              <div className='mx-4 md:mx-5 mt-6'>
                <div className='p-5 md:p-6 bg-[#F8FAFC] rounded-xl border border-[#E2E8F0] text-center'>
                  <Icon icon={'codicon:info'} className='w-8 h-8 text-[#0F766E] mx-auto mb-2'/>
                  <h4 className='font-bold text-[15px] text-[#0F172A]'>Belum Ada Riwayat Perubahan</h4>
                  <p className='text-[13px] text-[#64748B] mt-1'>
                    Nominal remunerasi dokter ini masih sesuai perhitungan sistem awal ({detailData?.rincian_remunerasi?.total_diterima_format || 'Rp 0'}) dan belum pernah disesuaikan melalui fitur Reset/Perubahan.
                  </p>
                </div>
                <div className='mt-6 flex justify-stretch md:justify-end'>
                  <Button namaBtn='Kembali ke Daftar Pengajuan' icon='akar-icons:arrow-left' bg='bg-[#16B5A8]' classname='w-full md:w-auto justify-center' onClick={onCancel}/>
                </div>
              </div>
            )}
        </div>
    </div>
  )
}
export default RiwayatPerubahanRemunerasi