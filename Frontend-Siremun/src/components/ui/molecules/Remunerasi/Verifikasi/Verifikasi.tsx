import React from 'react'
import Label from '../../../atoms/Label'
import Button from '../../../atoms/Button'
import { Icon } from '@iconify/react';

interface verifikasiProps {
  onCancel?: () => void;
  onClick: (id: number) => void;
  dataDokter: any[];
  onRemunerasi?: () => void;
}

const Verifikasi = ({ onCancel, onClick, dataDokter, onRemunerasi }: verifikasiProps) => {
  const isAllVerified = dataDokter.length > 0 && dataDokter.every((item) => item.status === 'Terverifikasi')

  return (
    <div>
      <div className='bg-white mt-3 py-3 bg-[#F0FDFA] border border-[#CCFBF1] rounded-xl'>
        <div className='font-jakarta flex items-center mx-5 gap-3'><Icon icon={'codicon:verified-filled'} className='text-[#0F766E]'/><Label namaLabel='Perhitungan berhasil dilakukan' classname='font-bold text-[14px] text-[#0F766E]'/></div>
        <div className='mx-12 text-[#475569] font-jakarta text-[13px]'><Label namaLabel='Notifikasi sukses ini adalah state simulasi, bukan eksekusi nyata. Metrik dan total tetap placeholder; tidak ada klaim perhitungan dari Excel. Preview per dokter disusun dalam satu baris untuk memisahkan sumber Excel dan tambahan manual.'/></div>
      </div>
      <div className='font-jakarta bg-white mt-5 rounded-xl border border-[#F1F5F9]'>
        <div className='mx-5 py-5'>
          <div className='border-b pb-3 border-[#F1F5F9]'><Label namaLabel='Tenaga Medis yang Perlu Diverifikasi' classname='font-bold text-[17px] text-[#0F172A]' /><Label namaLabel='Status setelah sukses (simulasi) • terpisah dari data perlu diperiksa akibat kesalahan perhitungan.' classname='text-[13px] text-[#64748B]' /></div>
          <div className='grid grid-cols-[2fr_1.5fr_1.5fr_1fr] gap-4 items-center bg-[#F8FAFC] px-4 py-3 mt-4 border-x border-y rounded-t-xl border-[#E2E8F0]'>
            <span className='font-jakarta font-bold text-[13px] text-[#475569]'>Nama Dokter</span><span className='font-jakarta font-bold text-[13px] text-[#475569]'>Profesi</span><span className='font-jakarta font-bold text-[13px] text-[#475569] text-center'>Status Verifikasi</span><span className='font-jakarta font-bold text-[13px] text-[#475569] text-center'>Aksi</span>
          </div>
          <div className='flex flex-col border-x border-b rounded-b-xl border-[#E2E8F0]'>
            {dataDokter.map((item, index) => (
              <div key={item.id} className={`grid grid-cols-[2fr_1.5fr_1.5fr_1fr] gap-4 items-center px-4 py-4 border-b border-[#F1F5F9] hover:bg-gray-50 last:border-b-0`}>
                <span className='font-jakarta font-bold text-[13px] text-[#0F172A]'>{item.nama}</span><span className='font-inter text-[13px] text-[#475569]'>{item.profesi}</span>
                <div className='flex justify-center'><span className={`px-2.5 py-1 rounded-md text-[11px] font-bold ${item.status === 'Terverifikasi' ? 'bg-[#ECFDF5] text-[#047857] border border-[#A7F3D0]' : 'bg-[#FEF3C7] text-[#D97706] border border-[#FDE68A]'}`}>{item.status}</span></div>
                <div className='flex justify-center'><Button namaBtn='Detail' bg='bg-white' textColor='text-[#0F766E]' classname='border' onClick={() => onClick(item.id)} /></div>
              </div>
            ))}
          </div>
        </div>
      </div>
      <div className='mt-5 flex justify-between'>
        <Button namaBtn='Kembali' icon='akar-icons:arrow-left' bg='bg-white' classname='border-[#16B5A8] border !w-auto px-6' textColor='text-[#0F766E]' onClick={onCancel} />
        <Button 
          namaBtn='Remunerasi Baru' 
          bg={isAllVerified ? 'bg-white' : 'bg-gray-200'} 
          textColor={isAllVerified ? 'text-[#0F766E]' : 'text-gray-400'} 
          classname={isAllVerified ? 'border border-[#16B5A8]' : 'border border-gray-300 cursor-not-allowed'} 
          disabled={!isAllVerified}
          onClick={onRemunerasi}
        />
      </div>
    </div>
  )
}
export default Verifikasi