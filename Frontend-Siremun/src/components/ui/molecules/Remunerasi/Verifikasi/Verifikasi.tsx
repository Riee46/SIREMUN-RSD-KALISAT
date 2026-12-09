import React from 'react'
import Label from '../../../atoms/Label'
import Button from '../../../atoms/Button'
import { Icon } from '@iconify/react';

interface verifikasiProps {
  onCancel?: () => void;
  onClick: (id: string | number) => void;
  dataDokter: any[];
  onRemunerasi?: () => void;
  onKirimSemua?: () => void;
  isSubmittingAll?: boolean;
}

const Verifikasi = ({ onCancel, onClick, dataDokter, onRemunerasi, onKirimSemua, isSubmittingAll = false }: verifikasiProps) => {
  
  const isAllVerified = dataDokter.length > 0 && dataDokter.every((item) => 
    (item.status_verifikasi === 'terverifikasi' || item.status_verifikasi === 'Terverifikasi')
  )

  const hasItemsToSubmit = dataDokter.some((item) =>
    item.status_verifikasi === 'belum_diajukan' || item.status_verifikasi === 'perubahan_pengajuan'
  )

  const getStatusStyle = (status: string) => {
    const s = status.toLowerCase()
    if (s === 'terverifikasi') {
      return 'bg-[#ECFDF5] text-[#047857] border border-[#A7F3D0]'
    } else if (s === 'menunggu_verifikasi' || s === 'menunggu verifikasi') {
      return 'bg-[#EFF6FF] text-[#1D4ED8] border border-[#BFDBFE]'
    } else {
      return 'bg-[#FEF3C7] text-[#D97706] border border-[#FDE68A]'
    }
  }

  return (
    <div className='min-w-0'>
      <div className='mt-3 py-3 bg-[#F0FDFA] border border-[#CCFBF1] rounded-xl min-w-0'>
        <div className='font-jakarta flex items-center mx-4 sm:mx-5 gap-2.5 sm:gap-3 min-w-0'>
          <Icon icon={'codicon:verified-filled'} className='text-[#0F766E] w-4 h-4 sm:w-5 sm:h-5 shrink-0'/>
          <Label namaLabel='Perhitungan berhasil dilakukan' classname='font-bold text-[13px] sm:text-[14px] text-[#0F766E] break-words'/>
        </div>
        <div className='mx-4 sm:mx-12 mt-1 text-[#475569] font-jakarta text-[12px] sm:text-[13px] min-w-0'>
          <Label namaLabel='Notifikasi sukses ini adalah state simulasi, bukan eksekusi nyata. Metrik dan total tetap placeholder; tidak ada klaim perhitungan dari Excel. Preview per dokter disusun dalam satu baris untuk memisahkan sumber Excel dan tambahan manual.' classname='break-words leading-relaxed'/>
        </div>
      </div>

      <div className='font-jakarta bg-white mt-4 sm:mt-5 rounded-xl border border-[#F1F5F9] min-w-0'>
        <div className='mx-4 sm:mx-5 py-4 sm:py-5 min-w-0'>
          <div className='border-b pb-3 border-[#F1F5F9] min-w-0'>
            <Label namaLabel='Tenaga Medis yang Perlu Diverifikasi' classname='font-bold text-[15px] sm:text-[17px] text-[#0F172A] break-words' />
            <Label namaLabel='Status setelah sukses (simulasi) • terpisah dari data perlu diperiksa akibat kesalahan perhitungan.' classname='text-[12px] sm:text-[13px] text-[#64748B] break-words mt-0.5' />
          </div>

          <div className='w-full overflow-x-auto mt-4'>
            <div className='min-w-[640px]'>
              <div className='grid grid-cols-[2fr_1.5fr_1.5fr_1fr] gap-4 items-center bg-[#F8FAFC] px-4 py-3 border-x border-y rounded-t-xl border-[#E2E8F0]'>
                <span className='font-jakarta font-bold text-[12px] sm:text-[13px] text-[#475569]'>Nama Dokter</span>
                <span className='font-jakarta font-bold text-[12px] sm:text-[13px] text-[#475569]'>Profesi</span>
                <span className='font-jakarta font-bold text-[12px] sm:text-[13px] text-[#475569] text-center'>Status Verifikasi</span>
                <span className='font-jakarta font-bold text-[12px] sm:text-[13px] text-[#475569] text-center'>Aksi</span>
              </div>
              <div className='flex flex-col border-x border-b rounded-b-xl border-[#E2E8F0]'>
                {dataDokter.length === 0 ? (
                  <div className='text-center py-10 text-gray-500 text-[12px] sm:text-[13px]'>Belum ada data verifikasi</div>
                ) : (
                  dataDokter.map((item, index) => {
                    const currentStatus = item.status_verifikasi || item.status || 'belum_diajukan';
                    
                    return (
                      <div key={item.id || item.id_pegawai || index} className='grid grid-cols-[2fr_1.5fr_1.5fr_1fr] gap-4 items-center px-4 py-3.5 sm:py-4 border-b border-[#F1F5F9] hover:bg-gray-50 last:border-b-0'>
                        <span className='font-jakarta font-bold text-[12px] sm:text-[13px] text-[#0F172A] break-words'>{item.nama_pegawai || item.nama}</span>
                        <span className='font-inter text-[12px] sm:text-[13px] text-[#475569] break-words'>{item.profesi}</span>
                        <div className='flex justify-center whitespace-nowrap'>
                          <span className={`px-2.5 py-1 rounded-md text-[10px] sm:text-[11px] font-bold capitalize whitespace-nowrap ${getStatusStyle(currentStatus)}`}>
                            {currentStatus.replace(/_/g, ' ')}
                          </span>
                        </div>
                        <div className='flex justify-center shrink-0'>
                          <Button namaBtn='Detail' bg='bg-white' textColor='text-[#0F766E]' classname='border !w-auto px-3 sm:px-4 whitespace-nowrap' onClick={() => onClick(item.id_pegawai || item.id)} />
                        </div>
                      </div>
                    )
                  })
                )}
              </div>
            </div>
          </div>
        </div>
      </div>

      <div className='mt-4 sm:mt-5 flex flex-col-reverse sm:flex-row sm:items-center sm:justify-between gap-2.5 sm:gap-3'>
        <Button namaBtn='Kembali' icon='akar-icons:arrow-left' bg='bg-white' classname='border-[#16B5A8] border w-full sm:!w-auto px-4 sm:px-6' textColor='text-[#0F766E]' onClick={onCancel} />
        <div className='flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5 sm:gap-3'>
          <Button 
            namaBtn='Remunerasi Baru' 
            icon='andrsrxn:plus'
            bg={isAllVerified ? 'bg-white' : 'bg-gray-200'} 
            textColor={isAllVerified ? 'text-[#0F766E]' : 'text-gray-400'} 
            classname={`w-full sm:w-auto ${isAllVerified ? 'border border-[#16B5A8]' : 'border border-gray-300 cursor-not-allowed'}`} 
            disabled={!isAllVerified}
            onClick={onRemunerasi}
          />
        </div>
      </div>
    </div>
  )
}
export default Verifikasi