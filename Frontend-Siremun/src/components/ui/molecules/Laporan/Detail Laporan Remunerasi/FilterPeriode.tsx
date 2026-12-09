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
    <div className='bg-white py-4 sm:py-5 rounded-xl border border-[#E2E8F0] min-w-0 overflow-hidden'>
      <div className='mx-4 sm:mx-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3 sm:gap-4 min-w-0'>
        <div className='flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5 sm:gap-4 flex-1 min-w-0'>
          <div className='flex items-center gap-2.5 sm:gap-3 min-w-0'>
            <Icon icon={'codicon:list-filter'} className='text-[#007F75] shrink-0' />
            <select
              value={selectedProfesi}
              onChange={(e) => setSelectedProfesi(e.target.value)}
              className='w-full sm:w-auto py-2 bg-white border border-[#E2E8F0] rounded-lg px-3 sm:px-4 font-medium text-[12px] text-[#1E293B] cursor-pointer focus:border-[#0F766E] min-w-0'
            >
              <option value='Semua Profesi'>Semua Profesi</option>
              {daftarProfesi.map((item) => (
                <option key={item} value={item}>
                  {item}
                </option>
              ))}
            </select>
          </div>
          <div className='grid grid-cols-2 sm:flex items-center gap-2.5 sm:gap-3 shrink-0'>
            <Button namaBtn='Terapkan' bg='bg-[#007F75]' classname='w-full sm:w-auto' onClick={onTerapkan} />
            <Button
              namaBtn='Reset'
              bg='bg-white'
              classname='font-semibold border border-[#E2E8F0] w-full sm:w-auto'
              textColor='text-[#007F75]'
              onClick={handleResetClick}
            />
          </div>
        </div>
        <div className='self-end sm:self-auto shrink-0'>
          <Label
            namaLabel={`${totalTenagaMedis} Tenaga Medis`}
            classname='text-[#64748B] text-[11px] font-medium whitespace-nowrap'
          />
        </div>
      </div>
    </div>
  )
}

export default FilterPeriode