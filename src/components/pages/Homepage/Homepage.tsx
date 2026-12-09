import React from 'react'
import logorsdkalisat from '../../../assets/logorsdkalisat.png'
import logorsdkalisat2 from '../../../assets/logorsdkalisat2.png'
import CardMenu from '../../ui/molecules/Homepage/CardMenu'

const Homepage = () => {
  return (
    <div className='min-h-dvh w-full overflow-x-hidden bg-gradient-to-r from-[#F8FAFC] via-[#F2F8F7] to-[#FDF2F8] px-6 py-8 flex flex-col justify-between items-center font-jakarta'>
      <header className='flex flex-col items-center text-center gap-2.5 mt-2'>
        <div className='bg-white p-2.5 rounded-xl shadow-sm border border-[#E2E8F0]'>
          <img src={logorsdkalisat} alt='logo rsd kalisat' className='w-16 h-16 object-contain' />
        </div>
        <h1 className='text-[28px] sm:text-[34px] text-[#0F172A] font-extrabold tracking-tight leading-tight'>
          RUMAH SAKIT DAERAH KALISAT
        </h1>
        <p className='text-[15px] sm:text-[17px] text-[#475569] font-medium'>
          Portal Layanan &amp; Sistem Informasi Terintegrasi
        </p>
      </header>
      <main className='w-full max-w-5xl my-10'>
        <div className='grid grid-cols-1 md:grid-cols-2 gap-7 w-full'>
          <CardMenu
            icon='cil:hospital'
            namaSistem='Kepegawaian'
            namaCard='SIMPEG'
            keteranganCard='Sistem Informasi Manajemen Pegawai RSD Kalisat'
            linkTujuan='https://simpegawai.rsdkalisat.com/fasilkom/'
          />
          <CardMenu
            icon='bi:person-circle'
            namaSistem='Remunerasi'
            namaCard='SIREMUN'
            keteranganCard='Sistem Informasi Remunerasi RSD Kalisat'
            linkTujuan='/login'
          />
        </div>
      </main>
      <footer className='pt-2 pb-1 flex justify-center w-full'>
        <img src={logorsdkalisat2} alt='logo rsd kalisat 2' className='w-[260px] sm:w-[320px] h-auto object-contain' />
      </footer>
    </div>
  )
}

export default Homepage