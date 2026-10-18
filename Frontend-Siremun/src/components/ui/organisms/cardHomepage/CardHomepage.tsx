import React from 'react'
import Label from '../../atoms/Label'
import { Icon } from '@iconify/react';

interface homepageProps{
    namaCard?: string;
    iconCard?: string;
    keteranganCard?: string;
}

const CardHomepage = ({namaCard, iconCard, keteranganCard}: homepageProps) => {
  return (
    <div className='border bg-white text-center rounded-xl w-[300px] h-[400px] flex flex-col justify-items-center items-center'>
        <h2 className='font-bold text-[20px] pt-4'>{namaCard}</h2>
        <div className='border bg-[#4E7F6A] justify-center items-center flex mx-auto rounded h-18 w-18 mt-5'>
            <Icon icon={iconCard || ""} className='w-[50px] h-[50px] text-white'/>
        </div>
        <div className='border mt-5 bg-[#4E7F6A] w-[220px] h-[150px] rounded mt-15 flex justify-center items-center'>
            <p className='font-bold text-white text-[13px] px-4'>{keteranganCard}</p>
        </div>
    </div>
  )
}

export default CardHomepage