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
    <div className='font-jakarta bg-white p-4 md:p-5 rounded-xl border border-[#E2E8F0]'>
        <div className='flex flex-col md:flex-row justify-between items-start md:items-center gap-3 md:gap-4'>
            <div className='flex gap-3 items-center'>
                <Icon icon={'coolicons:list-filter-round'} className='text-[#007F75] text-xl shrink-0'/>
                <Label namaLabel='Filter periode' classname='font-bold text-[15px] text-[#0F172A]'/>
            </div>
            
            <div className='flex w-full sm:w-auto bg-[#F8FAFC] border border-[#E2E8F0] p-1 rounded-lg'>
                <button onClick={() => setActiveTab('Tahun')} className={`flex-1 sm:flex-initial px-3 sm:px-4 py-1.5 text-[13px] font-medium rounded-md transition-all ${activeTab === 'Tahun' ? 'bg-white text-[#0F766E] shadow-sm' : 'text-[#64748B] hover:text-[#0F172A]'}`}>Tahun</button>
                <button onClick={() => setActiveTab('Rentang')} className={`flex-1 sm:flex-initial px-3 sm:px-4 py-1.5 text-[13px] font-medium rounded-md transition-all ${activeTab === 'Rentang' ? 'bg-white text-[#0F766E] shadow-sm' : 'text-[#64748B] hover:text-[#0F172A]'}`}>Rentang</button>
                <button onClick={() => setActiveTab('Bulan')} className={`flex-1 sm:flex-initial px-3 sm:px-4 py-1.5 text-[13px] font-medium rounded-md transition-all ${activeTab === 'Bulan' ? 'bg-white text-[#0F766E] shadow-sm' : 'text-[#64748B] hover:text-[#0F172A]'}`}>Bulan</button>
            </div>
        </div>

        <div className='mt-5 md:mt-6 flex flex-col lg:flex-row justify-between items-stretch lg:items-end gap-4'>
            <div className='flex flex-col sm:flex-row flex-wrap items-stretch sm:items-end gap-3 flex-1'>
                {activeTab === 'Tahun' && (
                    <div className='flex flex-col gap-1.5 w-full sm:w-[200px]'>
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
                        <div className='flex flex-col gap-1.5 w-full sm:w-[160px]'>
                            <Label namaLabel='Tahun' classname='text-[12px] font-medium text-[#64748B]'/>
                            <select value={filter.tahun} onChange={(e) => setFilter({...filter, tahun: e.target.value})} className='w-full border border-[#E2E8F0] rounded-lg h-[42px] px-3 text-[13px] outline-none focus:border-[#0F766E] bg-white text-[#1E293B] cursor-pointer'>
                                <option value="2024">2024</option>
                                <option value="2025">2025</option>
                                <option value="2026">2026</option>
                            </select>
                        </div>
                        <div className='flex flex-col gap-1.5 w-full sm:w-[200px]'>
                            <Label namaLabel='Bulan mulai' classname='text-[12px] font-medium text-[#64748B]'/>
                            <select value={filter.bulanMulai} onChange={(e) => setFilter({...filter, bulanMulai: e.target.value})} className='w-full border border-[#E2E8F0] rounded-lg h-[42px] px-3 text-[13px] outline-none focus:border-[#0F766E] bg-white text-[#1E293B] cursor-pointer'>
                                <option value="" disabled>Pilih Bulan</option>
                                {bulanOptions.map((b) => <option key={b.value} value={b.value}>{b.label}</option>)}
                            </select>
                        </div>
                        <div className='flex flex-col gap-1.5 w-full sm:w-[200px]'>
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
                        <div className='flex flex-col gap-1.5 w-full sm:w-[160px]'>
                            <Label namaLabel='Tahun' classname='text-[12px] font-medium text-[#64748B]'/>
                            <select value={filter.tahun} onChange={(e) => setFilter({...filter, tahun: e.target.value})} className='w-full border border-[#E2E8F0] rounded-lg h-[42px] px-3 text-[13px] outline-none focus:border-[#0F766E] bg-white text-[#1E293B] cursor-pointer'>
                                <option value="2024">2024</option>
                                <option value="2025">2025</option>
                                <option value="2026">2026</option>
                            </select>
                        </div>
                        <div className='flex flex-col gap-1.5 w-full sm:w-[200px]'>
                            <Label namaLabel='Bulan' classname='text-[12px] font-medium text-[#64748B]'/>
                            <select value={filter.bulan} onChange={(e) => setFilter({...filter, bulan: e.target.value})} className='w-full border border-[#E2E8F0] rounded-lg h-[42px] px-3 text-[13px] outline-none focus:border-[#0F766E] bg-white text-[#1E293B] cursor-pointer'>
                                <option value="" disabled>Pilih Bulan</option>
                                {bulanOptions.map((b) => <option key={b.value} value={b.value}>{b.label}</option>)}
                            </select>
                        </div>
                    </>
                )}
            </div>

            <div className='flex gap-3 w-full lg:w-auto'>
                <Button namaBtn='Reset' bg='bg-white' classname='border border-[#E2E8F0] flex-1 sm:flex-initial lg:!w-auto px-6 !h-[42px] text-[13px] font-medium rounded-lg justify-center' textColor='text-[#0F766E]' onClick={handleReset} />
                <Button namaBtn='Terapkan' bg='bg-[#007F75]' classname='flex-1 sm:flex-initial lg:!w-auto px-6 !h-[42px] text-[13px] font-medium rounded-lg justify-center' textColor='text-white' onClick={handleTerapkan} />
            </div>
        </div>
    </div>
  )
}

export default CardPeriode