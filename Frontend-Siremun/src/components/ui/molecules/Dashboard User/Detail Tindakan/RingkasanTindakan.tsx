import React from 'react'
import Label from '../../../atoms/Label'

export interface ItemTindakan {
  kategori: string
  jumlah: number
}

interface RingkasanTindakanProps {
  data?: any
  items?: ItemTindakan[]
  totalTindakan?: number
  totalPasien?: number
  isContoh?: boolean
}

const DEFAULT_ITEMS: ItemTindakan[] = [
  { kategori: 'RJ Umum', jumlah: 3 },
  { kategori: 'RJ BPJS', jumlah: 3 },
  { kategori: 'RI Umum', jumlah: 2 },
  { kategori: 'RI BPJS', jumlah: 1 },
  { kategori: 'IGD', jumlah: 2 },
  { kategori: 'Anestesi', jumlah: 1 },
  { kategori: 'ERACS', jumlah: 1 },
  { kategori: 'Radiologi X-Ray', jumlah: 1 },
  { kategori: 'Radiologi USG', jumlah: 1 },
  { kategori: 'Patologi Klinik', jumlah: 2 },
  { kategori: 'Ekokardiografi', jumlah: 1 },
  { kategori: 'Operasi Mata', jumlah: 1 },
  { kategori: 'Operasi', jumlah: 1 },
]

const RingkasanTindakan = ({
  items,
  totalTindakan,
  isContoh = true,
}: RingkasanTindakanProps) => {
  const listItems = items ?? DEFAULT_ITEMS

  const total =
    totalTindakan ??
    listItems.reduce((acc, item) => acc + Number(item.jumlah || 0), 0)

  return (
    <div className='font-jakarta bg-white mt-5 rounded-xl border border-[#E7EFEE] overflow-hidden'>
      <div className='py-4 px-4 sm:px-5 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3'>
        <div className='min-w-0'>
          <Label
            namaLabel='Ringkasan Tindakan'
            classname='font-semibold text-[16px] sm:text-[18px] text-[#111C2D]'
          />
          <Label
            namaLabel={`${isContoh ? 'Data contoh · ' : ''}${listItems.length} kategori`}
            classname='text-[12px] text-[#5C6F73]'
          />
        </div>

        <div className='text-[#006A62] bg-[#EAF7F4] px-3.5 py-2 rounded-lg flex items-center gap-2 shrink-0 self-end sm:self-auto'>
          <span className='font-semibold text-[22px] sm:text-[26px] leading-none'>{total}</span>
          <span className='font-medium text-[12px]'>Total tindakan</span>
        </div>
      </div>

      <div className='py-2.5 px-4 sm:px-5 bg-[#F0F7F5] text-[#006A62] flex justify-between items-center text-[12px] font-semibold'>
        <span>Kategori</span>
        <span>Jumlah</span>
      </div>

      <div className='divide-y divide-[#EEF4F3]'>
        {listItems.map((item, idx) => (
          <div
            key={`${item.kategori}-${idx}`}
            className='py-3 px-4 sm:px-5 flex items-center justify-between gap-3 hover:bg-[#FAFCFB] transition-colors'
          >
            <span className='text-[13px] font-medium text-[#111C2D] break-words'>
              {item.kategori}
            </span>
            <span className='px-2.5 py-1 rounded-md bg-[#EAF7F4] text-[#006A62] font-semibold text-[12px] min-w-[28px] text-center shrink-0'>
              {item.jumlah}
            </span>
          </div>
        ))}
      </div>

      <div className='py-3 px-4 sm:px-5 bg-[#F7FBFA] border-t border-[#E7EFEE] flex items-center justify-between'>
        <span className='text-[13px] font-semibold text-[#006A62]'>
          Total tindakan
        </span>
        <span className='text-[14px] font-bold text-[#006A62] pr-1'>
          {total}
        </span>
      </div>
    </div>
  )
}

export default RingkasanTindakan