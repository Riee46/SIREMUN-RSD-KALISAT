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
  isCreatingNewRemun?: boolean;
}

const Verifikasi = ({ onCancel, onClick, dataDokter, onRemunerasi, onKirimSemua, isSubmittingAll = false, isCreatingNewRemun = false }: verifikasiProps) => {
  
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
    <div>
      <div className='mt-3 py-3 bg-[#F0FDFA] border border-[#CCFBF1] rounded-xl'>
        <div className='font-jakarta flex items-center mx-4 md:mx-5 gap-3'>
          <Icon icon={'codicon:verified-filled'} className='text-[#0F766E] shrink-0'/>
          <Label namaLabel='Perhitungan berhasil dilakukan' classname='font-bold text-[14px] text-[#0F766E]'/>
        </div>
        <div className='mx-4 md:mx-12 mt-1 md:mt-0 text-[#475569] font-jakarta text-[12px] md:text-[13px]'>
          <Label namaLabel='Notifikasi sukses ini adalah state simulasi, bukan eksekusi nyata. Metrik dan total tetap placeholder; tidak ada klaim perhitungan dari Excel. Preview per dokter disusun dalam satu baris untuk memisahkan sumber Excel dan tambahan manual.'/>
        </div>
      </div>

      <div className='font-jakarta bg-white mt-5 rounded-xl border border-[#F1F5F9]'>
        <div className='mx-4 md:mx-5 py-5'>
          <div className='border-b pb-3 border-[#F1F5F9]'>
            <Label namaLabel='Tenaga Medis yang Perlu Diverifikasi' classname='font-bold text-[16px] md:text-[17px] text-[#0F172A]' />
            <Label namaLabel='Status setelah sukses (simulasi) • terpisah dari data perlu diperiksa akibat kesalahan perhitungan.' classname='text-[12px] md:text-[13px] text-[#64748B]' />
          </div>

          {/* Header Tabel: Hanya tampil di layar laptop/tablet (md ke atas) */}
          <div className='hidden md:grid md:grid-cols-[2fr_1.5fr_1.5fr_1fr] gap-4 items-center bg-[#F8FAFC] px-4 py-3 mt-4 border-x border-y rounded-t-xl border-[#E2E8F0]'>
            <span className='font-jakarta font-bold text-[13px] text-[#475569]'>Nama Dokter</span>
            <span className='font-jakarta font-bold text-[13px] text-[#475569]'>Profesi</span>
            <span className='font-jakarta font-bold text-[13px] text-[#475569] text-center'>Status Verifikasi</span>
            <span className='font-jakarta font-bold text-[13px] text-[#475569] text-center'>Aksi</span>
          </div>

          {/* Isi Tabel / Card List di Mobile */}
          <div className='flex flex-col mt-4 md:mt-0 border rounded-xl md:rounded-t-none md:border-t-0 border-[#E2E8F0]'>
            {dataDokter.length === 0 ? (
              <div className='text-center py-10 text-gray-500 text-[13px]'>Belum ada data verifikasi</div>
            ) : (
              dataDokter.map((item, index) => {
                const currentStatus = item.status_verifikasi || item.status || 'belum_diajukan';
                
                return (
                  <div 
                    key={item.id || item.id_pegawai || index} 
                    className='flex flex-col md:grid md:grid-cols-[2fr_1.5fr_1.5fr_1fr] gap-3 md:gap-4 items-start md:items-center px-4 py-4 border-b border-[#F1F5F9] hover:bg-gray-50 last:border-b-0'
                  >
                    <div className='flex flex-col'>
                      <span className='font-jakarta font-bold text-[14px] md:text-[13px] text-[#0F172A]'>{item.nama_pegawai || item.nama}</span>
                      <span className='font-inter text-[12px] text-[#64748B] md:hidden mt-0.5'>{item.profesi}</span>
                    </div>

                    <span className='hidden md:block font-inter text-[13px] text-[#475569]'>{item.profesi}</span>

                    <div className='flex w-full md:w-auto items-center justify-between md:justify-center pt-2 md:pt-0 border-t border-[#F8FAFC] md:border-none'>
                      <span className={`px-2.5 py-1 rounded-md text-[11px] font-bold capitalize ${getStatusStyle(currentStatus)}`}>
                        {currentStatus.replace(/_/g, ' ')}
                      </span>
                      
                      {/* Tombol Detail versi Mobile */}
                      <div className='md:hidden'>
                        <Button namaBtn='Detail' bg='bg-white' textColor='text-[#0F766E]' classname='border text-[12px] py-1.5 px-3' onClick={() => onClick(item.id_pegawai || item.id)} />
                      </div>
                    </div>

                    {/* Tombol Detail versi Desktop */}
                    <div className='hidden md:flex justify-center'>
                      <Button namaBtn='Detail' bg='bg-white' textColor='text-[#0F766E]' classname='border' onClick={() => onClick(item.id_pegawai || item.id)} />
                    </div>
                  </div>
                )
              })
            )}
          </div>
        </div>
      </div>

      <div className='mt-5 flex flex-col-reverse sm:flex-row items-stretch sm:items-center justify-between gap-3'>
        <Button namaBtn='Kembali' icon='akar-icons:arrow-left' bg='bg-white' classname='border-[#16B5A8] border w-full sm:!w-auto px-6 justify-center' textColor='text-[#0F766E]' onClick={onCancel} />
        <div className='flex items-center gap-3 w-full sm:w-auto'>
          <Button 
            namaBtn={isCreatingNewRemun ? 'Memulai...' : 'Remunerasi Baru'} 
            icon='andrsrxn:plus'
            bg={isAllVerified && !isCreatingNewRemun ? 'bg-white' : 'bg-gray-200'} 
            textColor={isAllVerified && !isCreatingNewRemun ? 'text-[#0F766E]' : 'text-gray-400'} 
            classname={`w-full sm:w-auto justify-center ${isAllVerified && !isCreatingNewRemun ? 'border border-[#16B5A8]' : 'border border-gray-300 cursor-not-allowed'}`} 
            disabled={!isAllVerified || isCreatingNewRemun}
            onClick={onRemunerasi}
          />
        </div>
      </div>
    </div>
  )
}
export default Verifikasi