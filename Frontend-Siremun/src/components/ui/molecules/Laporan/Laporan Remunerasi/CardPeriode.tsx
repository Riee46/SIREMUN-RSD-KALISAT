import { Icon } from '@iconify/react'
import React from 'react'
import Label from '../../../atoms/Label'
import Button from '../../../atoms/Button'

interface CardPeriodeProps {
  activeTab: 'Tahun' | 'Rentang' | 'Bulan';
  setActiveTab: (val: 'Tahun' | 'Rentang' | 'Bulan') => void;
  filter: any;
  setFilter: (val: any) => void;
  handleReset: () => void;
  handleTerapkan: () => void;
}

const CardPeriode = ({ activeTab, setActiveTab, filter, setFilter, handleReset, handleTerapkan }: CardPeriodeProps) => {
  const bulanOptions = [
    { value: '01', label: 'Januari' }, { value: '02', label: 'Februari' },
    { value: '03', label: 'Maret' }, { value: '04', label: 'April' },
    { value: '05', label: 'Mei' }, { value: '06', label: 'Juni' },
    { value: '07', label: 'Juli' }, { value: '08', label: 'Agustus' },
    { value: '09', label: 'September' }, { value: '10', label: 'Oktober' },
    { value: '11', label: 'November' }, { value: '12', label: 'Desember' },
  ]

  return (
    <div className='font-jakarta bg-white p-4 sm:p-5 rounded-xl border border-[#E2E8F0] min-w-0'>
        <div className='flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3 sm:gap-4 min-w-0'>
            <div className='flex gap-2.5 sm:gap-3 items-center min-w-0'>
                <Icon icon={'coolicons:list-filter-round'} className='text-[#007F75] text-lg sm:text-xl shrink-0'/>
                <Label namaLabel='Filter periode' classname='font-bold text-[14px] sm:text-[15px] text-[#0F172A] break-words'/>
            </div>
            
            <div className='grid grid-cols-3 sm:flex w-full sm:w-auto bg-[#F8FAFC] border border-[#E2E8F0] p-1 rounded-lg shrink-0'>
                <button type='button' onClick={() => setActiveTab('Tahun')} className={`px-3 sm:px-4 py-1.5 text-[12px] sm:text-[13px] font-medium rounded-md transition-all whitespace-nowrap ${activeTab === 'Tahun' ? 'bg-white text-[#0F766E] shadow-sm' : 'text-[#64748B] hover:text-[#0F172A]'}`}>Tahun</button>
                <button type='button' onClick={() => setActiveTab('Rentang')} className={`px-3 sm:px-4 py-1.5 text-[12px] sm:text-[13px] font-medium rounded-md transition-all whitespace-nowrap ${activeTab === 'Rentang' ? 'bg-white text-[#0F766E] shadow-sm' : 'text-[#64748B] hover:text-[#0F172A]'}`}>Rentang</button>
                <button type='button' onClick={() => setActiveTab('Bulan')} className={`px-3 sm:px-4 py-1.5 text-[12px] sm:text-[13px] font-medium rounded-md transition-all whitespace-nowrap ${activeTab === 'Bulan' ? 'bg-white text-[#0F766E] shadow-sm' : 'text-[#64748B] hover:text-[#0F172A]'}`}>Bulan</button>
            </div>
        </div>

        <div className='mt-4 sm:mt-6 flex flex-col lg:flex-row justify-between items-stretch lg:items-end gap-4 min-w-0'>
            <div className='grid grid-cols-1 sm:flex sm:flex-wrap items-end gap-3 flex-1 min-w-0'>
                {activeTab === 'Tahun' && (
                    <div className='flex flex-col gap-1.5 w-full sm:w-[200px] min-w-0'>
                        <Label namaLabel='Tahun' classname='text-[12px] font-medium text-[#64748B]'/>
                        <select value={filter.tahun} onChange={(e) => setFilter({...filter, tahun: e.target.value})} className='w-full border border-[#E2E8F0] rounded-lg h-[42px] px-3 text-[13px] outline-none focus:border-[#0F766E] bg-white text-[#1E293B] cursor-pointer'>
                            <option value="2024">2024</option>
                            <option value="2025">2025</option>
                            <option value="2026">2026</option>
                        </select>
                    </div>
                )}

                {activeTab === 'Rentang' && (
                  <>
                        <div className='flex flex-col gap-1.5 w-full sm:w-[160px] min-w-0'>
                            <Label namaLabel='Tahun' classname='text-[12px] font-medium text-[#64748B]'/>
                            <select value={filter.tahun} onChange={(e) => setFilter({...filter, tahun: e.target.value})} className='w-full border border-[#E2E8F0] rounded-lg h-[42px] px-3 text-[13px] outline-none focus:border-[#0F766E] bg-white text-[#1E293B] cursor-pointer'>
                                <option value="2024">2024</option>
                                <option value="2025">2025</option>
                                <option value="2026">2026</option>
                            </select>
                        </div>
                        <div className='flex flex-col gap-1.5 w-full sm:w-[200px] min-w-0'>
                            <Label namaLabel='Bulan mulai' classname='text-[12px] font-medium text-[#64748B]'/>
                            <select value={filter.bulanMulai} onChange={(e) => setFilter({...filter, bulanMulai: e.target.value})} className='w-full border border-[#E2E8F0] rounded-lg h-[42px] px-3 text-[13px] outline-none focus:border-[#0F766E] bg-white text-[#1E293B] cursor-pointer'>
                                <option value="" disabled>Pilih Bulan</option>
                                {bulanOptions.map((b) => <option key={b.value} value={b.value}>{b.label}</option>)}
                            </select>
                        </div>
                        <div className='flex flex-col gap-1.5 w-full sm:w-[200px] min-w-0'>
                            <Label namaLabel='Bulan akhir' classname='text-[12px] font-medium text-[#64748B]'/>
                            <select value={filter.bulanAkhir} onChange={(e) => setFilter({...filter, bulanAkhir: e.target.value})} className='w-full border border-[#E2E8F0] rounded-lg h-[42px] px-3 text-[13px] outline-none focus:border-[#0F766E] bg-white text-[#1E293B] cursor-pointer'>
                                <option value="" disabled>Pilih Bulan</option>
                                {bulanOptions.map((b) => <option key={b.value} value={b.value}>{b.label}</option>)}
                            </select>
                        </div>
                    </>
                )}

                {activeTab === 'Bulan' && (
                    <>
                        <div className='flex flex-col gap-1.5 w-full sm:w-[160px] min-w-0'>
                            <Label namaLabel='Tahun' classname='text-[12px] font-medium text-[#64748B]'/>
                            <select value={filter.tahun} onChange={(e) => setFilter({...filter, tahun: e.target.value})} className='w-full border border-[#E2E8F0] rounded-lg h-[42px] px-3 text-[13px] outline-none focus:border-[#0F766E] bg-white text-[#1E293B] cursor-pointer'>
                                <option value="2024">2024</option>
                                <option value="2025">2025</option>
                                <option value="2026">2026</option>
                            </select>
                        </div>
                        <div className='flex flex-col gap-1.5 w-full sm:w-[200px] min-w-0'>
                            <Label namaLabel='Bulan' classname='text-[12px] font-medium text-[#64748B]'/>
                            <select value={filter.bulan} onChange={(e) => setFilter({...filter, bulan: e.target.value})} className='w-full border border-[#E2E8F0] rounded-lg h-[42px] px-3 text-[13px] outline-none focus:border-[#0F766E] bg-white text-[#1E293B] cursor-pointer'>
                                <option value="" disabled>Pilih Bulan</option>
                                {bulanOptions.map((b) => <option key={b.value} value={b.value}>{b.label}</option>)}
                            </select>
                        </div>
                    </>
                )}
            </div>

            <div className='grid grid-cols-2 sm:flex gap-3 w-full lg:w-auto shrink-0'>
                <Button namaBtn='Reset' bg='bg-white' classname='border border-[#E2E8F0] w-full sm:!w-auto px-4 sm:px-6 !h-[42px] text-[13px] font-medium rounded-lg' textColor='text-[#0F766E]' onClick={handleReset} />
                <Button namaBtn='Terapkan' bg='bg-[#007F75]' classname='w-full sm:!w-auto px-4 sm:px-6 !h-[42px] text-[13px] font-medium rounded-lg' textColor='text-white' onClick={handleTerapkan} />
            </div>
        </div>
    </div>
  )
}

export default CardPeriode