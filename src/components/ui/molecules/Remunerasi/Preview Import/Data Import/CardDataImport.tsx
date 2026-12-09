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
    <div className='min-w-0'>
      <div className='bg-white mt-4 sm:mt-5 border border-[#E2E8F0] rounded-xl overflow-hidden min-w-0'>
        <div className='p-4 sm:p-6 min-w-0'>
          <div className='border-b pb-3.5 sm:pb-4 border-[#F1F5F9] min-w-0'>
            <Label namaLabel='Data Import' classname='font-jakarta font-bold text-[16px] sm:text-[18px] text-[#0F172A] break-words' />
            <Label namaLabel='Tabel preview 5 kategori: RJ Umum, RI Umum, RI BPJS, RJ BPJS, dan Raber. Setiap kategori menampilkan jumlah tindakan serta tarif/total harga dari Excel masing-masing.' classname='font-jakarta text-[12px] sm:text-[13px] text-[#64748B] mt-1 leading-relaxed break-words' />
          </div>
          <div className='w-full overflow-x-auto mt-4 sm:mt-6 min-w-0'>
            <div className='min-w-[1000px]'>
              <div className={`grid ${gridCols} gap-2 items-center bg-[#F8FAFC] p-3 rounded-t-lg`}>
                <span className='font-jakarta font-bold text-[12px] sm:text-[13px] text-[#475569]'>Nama Dokter</span>
                <span className='font-jakarta font-bold text-[12px] sm:text-[13px] text-[#475569] text-center'>NIK</span>
                <span className='font-jakarta font-bold text-[12px] sm:text-[13px] text-[#475569] text-center'>Profesi</span>
                <span className='font-jakarta font-bold text-[12px] sm:text-[13px] text-[#475569] text-center'>RJ Umum</span>
                <span className='font-jakarta font-bold text-[12px] sm:text-[13px] text-[#475569] text-center'>RI Umum</span>
                <span className='font-jakarta font-bold text-[12px] sm:text-[13px] text-[#475569] text-center'>RI BPJS</span>
                <span className='font-jakarta font-bold text-[12px] sm:text-[13px] text-[#475569] text-center'>RJ BPJS</span>
                <span className='font-jakarta font-bold text-[12px] sm:text-[13px] text-[#475569] text-center'>Raber</span>
              </div>
              {dataDokter.map((item, index) => (
                <div key={index} className={`grid ${gridCols} gap-2 items-center p-3 border-b border-[#F1F5F9] hover:bg-gray-50`}>
                  <span className='font-jakarta font-bold text-[12px] sm:text-[13px] text-[#0F172A] break-words'>{item.nama}</span>
                  <span className='font-inter text-[11px] sm:text-[12px] text-[#475569] text-center break-all'>{item.nik}</span>
                  <span className='font-inter text-[11px] sm:text-[12px] text-[#475569] text-center break-words'>{item.profesi}</span>
                  {[item.rjUmum, item.riUmum, item.riBpjs, item.rjBpjs, item.raber].map((kategori, i) => (
                    <div key={i} className='flex flex-col items-center text-center min-w-0'>
                      <span className='font-inter text-[11px] sm:text-[12px] text-[#475569] whitespace-nowrap'>{kategori?.pasien ?? 0} pasien</span>
                      <span className='font-inter text-[10px] text-[#64748B] whitespace-nowrap'>{kategori?.tarif ?? 'Rp0'}/pasien</span>
                      <span className='font-inter font-bold text-[11px] sm:text-[12px] text-[#0D9488] mt-0.5 whitespace-nowrap'>{kategori?.total ?? 'Rp0'}</span>
                    </div>
                  ))}
                </div>
              ))}
            </div>
          </div>
        </div>
        <div className='bg-white border-t border-[#E2E8F0] px-4 sm:px-6 py-3.5 sm:py-4 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3 min-w-0'>
          <span className='font-inter text-[12px] sm:text-[13px] text-[#64748B] break-words'>3 baris contoh (3 dokter × 5 kategori) • bukan hasil pembacaan Excel aktual</span>
          <div className='flex flex-col sm:flex-row sm:items-center justify-between lg:justify-end gap-2.5 sm:gap-4 min-w-0'>
            <span className='font-inter text-[12px] sm:text-[13px] text-[#64748B] whitespace-nowrap'>Baris per halaman: 60</span>
            <div className='grid grid-cols-3 sm:flex gap-2 shrink-0'>
              <button type='button' className='px-3 sm:px-4 py-2 bg-[#F1F5F9] text-[#94A3B8] font-semibold text-[12px] sm:text-[13px] rounded-lg cursor-not-allowed whitespace-nowrap'>Sebelumnya</button>
              <button type='button' className='px-3 py-2 bg-[#F1F5F9] text-[#475569] font-semibold text-[12px] sm:text-[13px] rounded-lg whitespace-nowrap'>1</button>
              <button type='button' className='px-3 sm:px-4 py-2 bg-[#F1F5F9] text-[#475569] font-semibold text-[12px] sm:text-[13px] rounded-lg hover:bg-[#E2E8F0] transition-colors whitespace-nowrap'>Berikutnya</button>
            </div>
          </div>
        </div>
      </div>
      <div className='mt-3 sm:mt-4 flex flex-col-reverse sm:flex-row sm:justify-between sm:items-center gap-2.5 sm:gap-3 min-w-0'>
        <Button namaBtn='Kembali' icon='akar-icons:arrow-left' classname='w-full sm:w-auto' bg='bg-[#FFFFFF]' textColor='text-[#0F766E] border border-[#16B5A8]' type='button' onClick={onCancel} />
        <Button namaBtn='Hitung Remunerasi' icon='andrsrxn:calculator' bg='bg-white' textColor='text-[#0F766E]' classname='border border-[#16B5A8] w-full sm:w-auto' onClick={onCalculate} />
      </div>
    </div>
  )
}
export default CardDataImport