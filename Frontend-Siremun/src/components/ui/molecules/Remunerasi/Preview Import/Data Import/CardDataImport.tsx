import React from 'react'
import Label from '../../../../atoms/Label'
import Button from '../../../../atoms/Button';

interface RemunerasiProps {
    onCancel?: () => void;
    onCalculate?: () => void;
    dataDokter: any[];
}

const CardDataImport = ({ onCancel, onCalculate, dataDokter }: RemunerasiProps) => {
  const gridCols = 'grid-cols-[1.5fr_1fr_1fr_1fr_1fr_1fr_1fr_1fr]'
  return (
    <div>
      <div className='bg-white mt-5 border border-[#E2E8F0] rounded-xl overflow-hidden'>
        <div className='p-4 md:p-6'>
          <div className='border-b pb-4 border-[#F1F5F9]'>
            <Label namaLabel='Data Import' classname='font-jakarta font-bold text-[17px] md:text-[18px] text-[#0F172A]' />
            <Label namaLabel='Tabel preview 5 kategori: RJ Umum, RI Umum, RI BPJS, RJ BPJS, dan Raber. Setiap kategori menampilkan jumlah tindakan serta tarif/total harga dari Excel masing-masing.' classname='font-jakarta text-[12px] md:text-[13px] text-[#64748B] mt-1' />
          </div>
          <div className='overflow-x-auto mt-4 md:mt-6'>
            <div className='min-w-[1000px]'>
              <div className={`grid ${gridCols} gap-2 items-center bg-[#F8FAFC] p-3 rounded-t-lg`}>
                <span className='font-jakarta font-bold text-[13px] text-[#475569]'>Nama Dokter</span>
                <span className='font-jakarta font-bold text-[13px] text-[#475569] text-center'>NIK</span>
                <span className='font-jakarta font-bold text-[13px] text-[#475569] text-center'>Profesi</span>
                <span className='font-jakarta font-bold text-[13px] text-[#475569] text-center'>RJ Umum</span>
                <span className='font-jakarta font-bold text-[13px] text-[#475569] text-center'>RI Umum</span>
                <span className='font-jakarta font-bold text-[13px] text-[#475569] text-center'>RI BPJS</span>
                <span className='font-jakarta font-bold text-[13px] text-[#475569] text-center'>RJ BPJS</span>
                <span className='font-jakarta font-bold text-[13px] text-[#475569] text-center'>Raber</span>
              </div>
              {dataDokter.map((item, index) => (
                <div key={item.id ?? item.id_pegawai ?? index} className={`grid ${gridCols} gap-2 items-center p-3 border-b border-[#F1F5F9] hover:bg-gray-50`}>
                  <span className='font-jakarta font-bold text-[13px] text-[#0F172A] break-words'>{item.nama}</span>
                  <span className='font-inter text-[12px] text-[#475569] text-center'>{item.nik}</span>
                  <span className='font-inter text-[12px] text-[#475569] text-center'>{item.profesi}</span>
                  {[item.rjUmum, item.riUmum, item.riBpjs, item.rjBpjs, item.raber].map((kategori, i) => (
                    <div key={i} className='flex flex-col items-center text-center'>
                      <span className='font-inter text-[12px] text-[#475569]'>{kategori?.pasien ?? 0} pasien</span>
                      <span className='font-inter text-[10px] text-[#64748B]'>{kategori?.tarif ?? 'Rp0'}/pasien</span>
                      <span className='font-inter font-bold text-[12px] text-[#0D9488] mt-0.5'>{kategori?.total ?? 'Rp0'}</span>
                    </div>
                  ))}
                </div>
              ))}
            </div>
          </div>
        </div>
        <div className='bg-white border-t border-[#E2E8F0] px-4 md:px-6 py-4 flex flex-col md:flex-row items-start md:items-center justify-between gap-3 md:gap-0'>
          <span className='font-inter text-[12px] md:text-[13px] text-[#64748B]'>3 baris contoh (3 dokter × 5 kategori) • bukan hasil pembacaan Excel aktual</span>
          <div className='flex flex-wrap items-center justify-between md:justify-end w-full md:w-auto gap-3 md:gap-4'>
            <span className='font-inter text-[12px] md:text-[13px] text-[#64748B]'>Baris per halaman: 60</span>
            <div className='flex gap-2'>
              <button className='px-3 md:px-4 py-2 bg-[#F1F5F9] text-[#94A3B8] font-semibold text-[12px] md:text-[13px] rounded-lg cursor-not-allowed'>Sebelumnya</button>
              <button className='px-3 py-2 bg-[#F1F5F9] text-[#475569] font-semibold text-[12px] md:text-[13px] rounded-lg'>1</button>
              <button className='px-3 md:px-4 py-2 bg-[#F1F5F9] text-[#475569] font-semibold text-[12px] md:text-[13px] rounded-lg hover:bg-[#E2E8F0] transition-colors'>Berikutnya</button>
            </div>
          </div>
        </div>
      </div>
      <div className='mt-3 flex flex-col-reverse sm:flex-row justify-between gap-3 sm:gap-0'>
        <Button namaBtn='Kembali' icon='akar-icons:arrow-left' classname='w-full sm:w-auto justify-center' bg='bg-[#FFFFFF]' textColor='text-[#0F766E] border border-[#16B5A8]' type='button' onClick={onCancel} />
        <Button namaBtn='Hitung Remunerasi' icon='andrsrxn:calculator' bg='bg-white' textColor='text-[#0F766E]' classname='w-full sm:w-auto justify-center border border-[#16B5A8]' onClick={onCalculate} />
      </div>
    </div>
  )
}

export default CardDataImport