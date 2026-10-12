import React from 'react'
import CardHomepage from '../../ui/organisms/cardHomepage/CardHomepage'
import logorsdkalisat from '../../../assets/logorsdkalisat.png'
import logorsdkalisat2 from '../../../assets/logorsdkalisat2.png'

const Homepage = () => {
  return (
    <div className='min-h-screen w-full bg-[radial-gradient(circle,#ffff,#17633E)] pt-5 flex flex-col justify-items-center items-center'>
        <div className='flex flex-col justify-items-center items-center'>
            <h1 className='font-bold text-white text-[30px]'>RUMAH SAKIT DAERAH KALISAT</h1>
            <img src={logorsdkalisat} alt="logo rsd kalisat" className='w-20'/>
        </div>
        <div className='flex gap-[200px] grid grid-cols-2 grid-rows-1 mt-[82px]'>
            <a href="https://simpegawai.rsdkalisat.com/fasilkom/" className='cursor-pointer'>
                <CardHomepage namaCard='SIMPEG' iconCard='fa-regular:hospital' keteranganCard='Sistem Informasi Manajemen Pegawai RSD Kalisat'/>
            </a>
            <a href="/login" className='cursor-pointer'>
                <CardHomepage namaCard='SIREMUN' iconCard='fa6-solid:user-doctor' keteranganCard='Sistem Informasi Remunerasi RSD Kalisat'/>
            </a>
        </div>
        <div className='pt-60'>
            <img src={logorsdkalisat2} alt="logo rsd kalisat 2" className='w-[312px]'/>
        </div>
    </div>
  )
}

export default Homepage