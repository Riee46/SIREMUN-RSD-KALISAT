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
    <div className='bg-white py-5 rounded-xl border border-[#E2E8F0]'>
      <div className='mx-5 flex items-center justify-between'>
        <div className='flex items-center gap-4'>
          <Icon icon={'codicon:list-filter'} className='text-[#007F75]' />
          <select
            value={selectedProfesi}
            onChange={(e) => setSelectedProfesi(e.target.value)}
            className='py-2 bg-white border border-[#E2E8F0] rounded-lg items-center flex px-4 text-medium text-[12px] cursor-pointer focus:border-[#0F766E]'
          >
            <option value='Semua Profesi'>Semua Profesi</option>
            {daftarProfesi.map((item) => (
              <option key={item} value={item}>
                {item}
              </option>
            ))}
          </select>
          <Button namaBtn='Terapkan' bg='bg-[#007F75]' onClick={onTerapkan} />
          <Button
            namaBtn='Reset'
            bg='bg-white'
            classname='text-semibold border border-[#E2E8F0]'
            textColor='text-[#007F75]'
            onClick={handleResetClick}
          />
        </div>
        <div>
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