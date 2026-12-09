import { Icon } from '@iconify/react'
import React from 'react'
import Label from '../../atoms/Label'
import Button from '../../atoms/Button'
import { useNavigate } from 'react-router-dom'

interface Menuprops {
  namaCard?: string
  icon?: string
  keteranganCard?: string
  namaSistem?: string
  linkTujuan?: string
}

const CardMenu = ({ namaCard, icon, keteranganCard, namaSistem, linkTujuan }: Menuprops) => {
  const navigate = useNavigate()

  const handleAkses = () => {
    if (!linkTujuan) return
    const isExternal = /^https?:\/\//i.test(linkTujuan)
    if (isExternal) {
      window.location.assign(linkTujuan)
    } else {
      navigate(linkTujuan)
    }
  }

  return (
    <div className='bg-white p-6 sm:p-7 font-jakarta border border-[#E2E8F0] rounded-2xl shadow-sm flex flex-col justify-between h-full'>
      <div>
        <div className='flex items-center justify-between gap-3'>
          <div className='bg-[#F0FDFA] w-12 h-12 flex items-center justify-center border border-[#CCFBF1] rounded-xl shrink-0'>
            <Icon icon={icon || ''} className='w-6 h-6 text-[#0F766E]' />
          </div>
          <div className='bg-[#F0FDFA] border border-[#CCFBF1] px-3.5 py-1.5 rounded-full'>
            <Label namaLabel={namaSistem} classname='text-[#0F766E] font-semibold text-[13px]' />
          </div>
        </div>
        <div className='mt-7 space-y-2'>
          <Label namaLabel={namaCard} classname='text-[#0F172A] font-extrabold text-[24px] leading-snug' />
          <Label namaLabel={keteranganCard} classname='text-[#475569] text-[15px] sm:text-[16px] leading-relaxed' />
        </div>
      </div>
      <div className='mt-8 pt-2'>
        <Button
          namaBtn={`Akses ${namaCard}`}
          icon='akar-icons:arrow-right'
          classname='w-full !h-[46px] text-[14px] font-semibold rounded-xl'
          bg='bg-[#0D9488]'
          onClick={handleAkses}
        />
      </div>
    </div>
  )
}

export default CardMenu