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
        const normalizedRiwayat: RiwayatPerubahanItem[] = Array.isArray(riwayat)
          ? riwayat.map((item: any) => ({
              ...item,
              selisih: Number(item?.selisih ?? 0),
            }))
          : []
        setRiwayatList(normalizedRiwayat)
      } catch (error) {
        console.error("Gagal mengambil riwayat perubahan remunerasi:", error)
        setRiwayatList([])
      } finally {
        setIsLoading(false)
      }
    }
    fetchData()
  }, [idPegawai, idPeriode])

  if (isLoading) {
    return <div className='p-6 sm:p-8 text-center text-[13px] sm:text-[14px] text-gray-500'>Memuat data riwayat...</div>
  }

  const mergedData = {
    ...dataDokter,
    nama_pegawai: dataDokter?.nama_pegawai || dataDokter?.nama || detailData?.pegawai?.nama_pegawai,
    nip: dataDokter?.nip || detailData?.pegawai?.nip,
    profesi: dataDokter?.profesi || detailData?.pegawai?.profesi,
    periode: detailData?.periode || dataDokter?.periode
  }

  const latestRiwayat: RiwayatPerubahanItem | null = riwayatList.length > 0 ? riwayatList[0] : null
  const selisihValue = latestRiwayat ? Number(latestRiwayat.selisih ?? 0) : 0

  return (
    <div className='font-jakarta min-w-0 overflow-hidden'>
        <div className='bg-white pt-4 sm:pt-5 rounded-xl pb-5 sm:pb-7 border border-[#E2E8F0] min-w-0'>
            <div className='mx-4 sm:mx-5 min-w-0'>
                <CardProfileDokterRiwayat dataDokter={mergedData}/>
            </div>
            {latestRiwayat ? (
              <>
                <div className='mx-4 sm:mx-5 mt-4 sm:mt-5 min-w-0'>
                    <div className='grid grid-cols-1 md:grid-cols-2 gap-3.5 sm:gap-4 min-w-0'>
                        <div className='p-3.5 sm:p-4 bg-[#F0F3FF] w-full rounded-xl flex flex-col justify-between min-w-0'>
                            <div className='flex justify-between items-start sm:items-center gap-2 min-w-0'>
                                <Label namaLabel='TOTAL SEBELUM PERUBAHAN' classname='font-semibold text-[10px] sm:text-[11px] text-[#6C7A77] leading-snug break-words'/>
                                <span className='text-[10px] bg-gray-200 px-2 py-0.5 rounded text-gray-700 shrink-0 whitespace-nowrap'>Awal</span>
                            </div>
                            <h2 className='text-[18px] sm:text-[22px] font-bold text-[#0F172A] mt-2.5 sm:mt-3 break-words'>
                              {latestRiwayat.nilai_sebelum_format || '-'}
                            </h2>
                        </div>
                        <div className='p-3.5 sm:p-4 bg-[#ECFDF5] w-full rounded-xl flex flex-col justify-between border border-[#A7F3D0] min-w-0'>
                            <div className='flex justify-between items-start sm:items-center gap-2 min-w-0'>
                                <Label namaLabel='TOTAL SETELAH PERUBAHAN (FINAL)' classname='text-[#006A62] text-[10px] sm:text-[11px] font-semibold leading-snug break-words'/>
                                <span className={`text-[10px] sm:text-[11px] font-bold shrink-0 whitespace-nowrap ${selisihValue >= 0 ? 'text-[#047857]' : 'text-[#DC2626]'}`}>
                                  {latestRiwayat.selisih_format || '-'}
                                </span>
                            </div>
                            <h2 className='text-[18px] sm:text-[22px] font-bold text-[#065F46] mt-2.5 sm:mt-3 break-words'>
                              {latestRiwayat.nilai_sesudah_format || '-'}
                            </h2>
                        </div>
                    </div>
                </div>
                <div className='mx-4 sm:mx-5 rounded-xl mt-4 sm:mt-5 min-w-0'>
                    <Label namaLabel='Alasan / Catatan Penyesuaian' classname='font-semibold text-[12px] sm:text-[13px] text-[#111C2D] mb-1.5 sm:mb-2'/>
                    <div className='bg-[#F8FAFC] p-3.5 sm:p-4 rounded-xl border border-[#E2E8F0] text-[12px] sm:text-[13px] text-[#334155] leading-relaxed break-words min-w-0'>
                        {latestRiwayat.alasan_perubahan || '-'}
                    </div>
                </div>
                <div className='mx-4 sm:mx-5 mt-5 sm:mt-6 flex flex-col md:flex-row justify-between items-stretch md:items-center gap-3.5 sm:gap-3 pt-4 border-t border-[#F1F5F9] min-w-0'>
                    <div className='text-[11px] sm:text-[12px] text-[#6C7A77] flex flex-col gap-1 min-w-0'>
                        <span className='break-words'><strong>Diubah oleh:</strong> {latestRiwayat.diubah_oleh || '-'}</span>
                        <span className='break-words'><strong>Waktu Perubahan:</strong> {latestRiwayat.waktu_perubahan || '-'}</span>
                    </div>
                    <Button namaBtn='Kembali ke Daftar Pengajuan' icon='akar-icons:arrow-left' bg='bg-[#16B5A8]' classname='w-full md:w-auto' onClick={onCancel}/>
                </div>
                {riwayatList.length > 1 && (
                  <div className='mx-4 sm:mx-5 mt-6 sm:mt-8 min-w-0'>
                    <h4 className='font-bold text-[13px] sm:text-[14px] text-[#0F172A] mb-3 break-words'>Log Riwayat Perubahan Sebelumnya</h4>
                    <div className='w-full overflow-x-auto border border-[#E2E8F0] rounded-xl'>
                      <div className='min-w-[680px]'>
                        <div className='bg-[#F8FAFC] grid grid-cols-4 gap-3 px-4 py-2.5 text-[11px] font-bold text-[#64748B]'>
                          <span>WAKTU</span>
                          <span>DIUBAH OLEH</span>
                          <span>NILAI (SEBELUM &rarr; SESUDAH)</span>
                          <span>CATATAN</span>
                        </div>
                        {riwayatList.slice(1).map((log, idx) => (
                          <div key={log.id_riwayat ?? idx} className='grid grid-cols-4 gap-3 px-4 py-3 border-t border-[#F1F5F9] text-[12px] text-[#334155] items-center'>
                            <span className='whitespace-nowrap'>{log.waktu_perubahan || '-'}</span>
                            <span className='break-words'>{log.diubah_oleh || '-'}</span>
                            <span className='whitespace-nowrap'>{log.nilai_sebelum_format || '-'} &rarr; <strong>{log.nilai_sesudah_format || '-'}</strong></span>
                            <span className='break-words'>{log.alasan_perubahan || '-'}</span>
                          </div>
                        ))}
                      </div>
                    </div>
                  </div>
                )}
              </>
            ) : (
              <div className='mx-4 sm:mx-5 mt-5 sm:mt-6 min-w-0'>
                <div className='p-4 sm:p-6 bg-[#F8FAFC] rounded-xl border border-[#E2E8F0] text-center min-w-0'>
                  <Icon icon={'codicon:info'} className='w-7 h-7 sm:w-8 sm:h-8 text-[#0F766E] mx-auto mb-2'/>
                  <h4 className='font-bold text-[14px] sm:text-[15px] text-[#0F172A] break-words'>Belum Ada Riwayat Perubahan</h4>
                  <p className='text-[12px] sm:text-[13px] text-[#64748B] mt-1 break-words leading-relaxed'>
                    Nominal remunerasi dokter ini masih sesuai perhitungan sistem awal ({detailData?.rincian_remunerasi?.total_diterima_format || 'Rp 0'}) dan belum pernah disesuaikan melalui fitur Reset/Perubahan.
                  </p>
                </div>
                <div className='mt-5 sm:mt-6 flex justify-stretch sm:justify-end'>
                  <Button namaBtn='Kembali ke Daftar Pengajuan' icon='akar-icons:arrow-left' bg='bg-[#16B5A8]' classname='w-full sm:w-auto' onClick={onCancel}/>
                </div>
              </div>
            )}
        </div>
    </div>
  )
}
export default RiwayatPerubahanRemunerasi