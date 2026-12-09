import { Icon } from '@iconify/react'
import React from 'react'
import Button from '../../../atoms/Button'
import Label from '../../../atoms/Label'

interface FilterPeriodeProps {
  selectedProfesi: string;
  setSelectedProfesi: (val: string) => void;
  onTerapkan: () => void;
  onReset?: () => void;
  opsiProfesi?: string[];
  totalTenagaMedis: number;
}

const DEFAULT_PROFESI = [
  'Dokter Spesialis Anak',
  'Dokter Spesialis Bedah',
  'Dokter Umum',
  'Dokter Spesialis Anestesi',
  'Dokter Spesialis Kandungan',
]

const FilterPeriode = ({
  selectedProfesi,
  setSelectedProfesi,
  onTerapkan,
  onReset,
  opsiProfesi,
  totalTenagaMedis,
}: FilterPeriodeProps) => {
  const daftarProfesi =
    Array.isArray(opsiProfesi) && opsiProfesi.length > 0
      ? opsiProfesi
      : DEFAULT_PROFESI

  const handleResetClick = () => {
    if (onReset) {
      onReset()
    } else {
      setSelectedProfesi('Semua Profesi')
    }
  }

  return (
    <div className='bg-white py-4 md:py-5 rounded-xl border border-[#E2E8F0] font-jakarta'>
      <div className='mx-4 md:mx-5 flex flex-col md:flex-row items-stretch md:items-center justify-between gap-3 md:gap-4'>
        <div className='flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5 sm:gap-4 flex-1'>
          <div className='flex items-center gap-2 shrink-0'>
            <Icon icon={'codicon:list-filter'} className='text-[#007F75] text-lg' />
            <span className='text-[12px] font-semibold text-[#475569] sm:hidden'>Filter Profesi</span>
          </div>
          <select
            value={selectedProfesi}
            onChange={(e) => setSelectedProfesi(e.target.value)}
            className='w-full sm:w-auto py-2 bg-white border border-[#E2E8F0] rounded-lg items-center flex px-4 text-medium text-[12px] cursor-pointer focus:border-[#0F766E] outline-none'
          >
            <option value='Semua Profesi'>Semua Profesi</option>
            {daftarProfesi.map((item) => (
              <option key={item} value={item}>
                {item}
              </option>
            ))}
          </select>
          <div className='flex gap-2.5 sm:gap-3'>
            <Button namaBtn='Terapkan' bg='bg-[#007F75]' classname='flex-1 sm:flex-initial justify-center' onClick={onTerapkan} />
            <Button
              namaBtn='Reset'
              bg='bg-white'
              classname='text-semibold border border-[#E2E8F0] flex-1 sm:flex-initial justify-center'
              textColor='text-[#007F75]'
              onClick={handleResetClick}
            />
          </div>
        </div>
        <div className='flex justify-end md:justify-start shrink-0'>
          <Label
            namaLabel={`${totalTenagaMedis} Tenaga Medis`}
            classname='text-[#64748B] text-[11px] font-medium'
          />
        </div>
      </div>
    </div>
  )
}

export default FilterPeriode