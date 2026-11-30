import React from 'react'
import Label from '../../../atoms/Label'
import { Icon } from '@iconify/react'

interface CardDetailLaporanProps {
  data: any; 
  isLoading: boolean;
}

const CardDetailLaporan = ({ data, isLoading }: CardDetailLaporanProps) => {
  // PERBAIKAN: Baca dari data.rincian
  const dataDokter = data?.data?.rincian || []

  if (isLoading) {
    return <div className='p-10 text-center font-jakarta'>Memuat data tabel...</div>
  }

  // Tampilkan pesan jika data kosong
  if (dataDokter.length === 0) {
    return (
      <div className='font-jakarta bg-white rounded-xl border border-[#E2E8F0] mt-5 p-10 text-center'>
        <Label namaLabel='Data rincian tidak ditemukan untuk periode ini.' classname='text-[#64748B]'/>
      </div>
    )
  }

  return (
    <div className='font-jakarta bg-white rounded-xl border border-[#E2E8F0] mt-5 overflow-hidden'>
      <div className='px-6 py-5 border-b border-[#E2E8F0]'>
        <div className='flex justify-between items-start'>
          <div>
            <Label namaLabel='Rincian remunerasi per kategori' classname='font-bold text-[16px] text-[#0F172A]'/>
            <Label namaLabel='Seluruh komponen remunerasi per pegawai • Hanya baca' classname='text-[12px] text-[#64748B] mt-1'/>
          </div>
        </div>
      </div>

      <div className='w-full overflow-x-auto'>
        <div className='min-w-[4000px]'>
          {/* Header Tabel (Sama seperti sebelumnya) */}
          <div className='flex border-b border-[#E2E8F0]'>
            <div className='w-[600px] shrink-0 bg-[#F8FAFC] px-4 py-2 border-r border-[#E2E8F0]'>
              <span className='text-[11px] font-bold text-[#475569]'>IDENTITAS DOKTER · READ ONLY</span>
            </div>
            <div className='w-[1500px] shrink-0 bg-[#F8FAFC] px-4 py-2 border-r border-[#E2E8F0]'>
              <span className='text-[11px] font-bold text-[#475569]'>DATA EXCEL · READ ONLY</span>
            </div>
            <div className='w-[1700px] shrink-0 bg-[#F8FAFC] px-4 py-2 border-r border-[#E2E8F0]'>
              <span className='text-[11px] font-bold text-[#BE185D]'>TAMBAHAN MANUAL</span>
            </div>
            <div className='w-[200px] shrink-0 bg-[#ECFDF5] px-4 py-2'>
              <span className='text-[11px] font-bold text-[#047857]'>PREVIEW HASIL</span>
            </div>
          </div>

          <div className='flex bg-white border-b border-[#E2E8F0]'>
            <div className='w-[600px] shrink-0 flex border-r border-[#E2E8F0]'>
              <div className='w-[250px] px-4 py-4 border-r border-[#E2E8F0]'><span className='font-bold text-[13px] text-[#0F172A]'>Nama Dokter</span></div>
              <div className='w-[150px] px-4 py-4 border-r border-[#E2E8F0]'><span className='font-bold text-[13px] text-[#0F172A]'>NIK</span></div>
              <div className='w-[200px] px-4 py-4'><span className='font-bold text-[13px] text-[#0F172A]'>Profesi</span></div>
            </div>
            <div className='w-[1500px] shrink-0 flex border-r border-[#E2E8F0]'>
              {['RJ Umum', 'RI Umum', 'RI BPJS', 'RJ BPJS', 'Raber'].map((col, i) => (
                <div key={i} className='w-[300px] px-4 py-4 border-r border-[#E2E8F0] shrink-0'>
                  <span className='block font-bold text-[13px] text-[#0F172A]'>{col}</span>
                  <span className='block text-[11px] text-[#64748B]'>Nilai dari Excel</span>
                </div>
              ))}
            </div>
            <div className='w-[1700px] shrink-0 flex border-r border-[#E2E8F0]'>
              {['IGD', 'Anestesi', 'ERACS', 'Radiologi X-Ray', 'Radiologi USG', 'Patologi Klinik', 'Ekokardiografi', 'Operasi Mata', 'Operasi', 'Pengurangan Jasa Pelayanan'].map((col, i) => (
                <div key={i} className='w-[170px] px-4 py-4 border-r border-[#E2E8F0] shrink-0'>
                  <span className='block font-bold text-[12px] text-[#BE185D] leading-tight'>{col}</span>
                </div>
              ))}
            </div>
            <div className='w-[200px] bg-[#ECFDF5] px-4 py-4 shrink-0'>
              <span className='block font-bold text-[13px] text-[#047857]'>Total Remunerasi</span>
            </div>
          </div>

          {/* Body Tabel: Meloop dataDokter dari API */}
          <div className='bg-white'>
            {dataDokter.map((dokter: any, index: number) => (
              <div key={index} className='flex border-b border-[#E2E8F0] hover:bg-[#F8FAFC]'>
                {/* Identitas */}
                <div className='w-[600px] shrink-0 flex border-r border-[#E2E8F0]'>
                  <div className='w-[250px] px-4 py-4 border-r border-[#E2E8F0] flex items-center'>
                    <span className='font-bold text-[13px] text-[#0F172A]'>{dokter.nama_pegawai || '-'}</span>
                  </div>
                  <div className='w-[150px] px-4 py-4 border-r border-[#E2E8F0] flex items-center'>
                    <span className='text-[13px] text-[#475569]'>{dokter.nik || '-'}</span>
                  </div>
                  <div className='w-[200px] px-4 py-4 flex items-center'>
                    <span className='text-[13px] text-[#475569]'>{dokter.profesi || '-'}</span>
                  </div>
                </div>

                {/* Data Excel & Manual (Masih dummy/placeholder karena API belum menyediakan) */}
                <div className='w-[1500px] shrink-0 flex border-r border-[#E2E8F0]'>
                  {[...Array(5)].map((_, i) => (
                    <div key={i} className='w-[300px] px-4 py-4 border-r border-[#E2E8F0] flex items-center shrink-0'>
                      <span className='text-[13px] text-[#94A3B8]'>—</span>
                    </div>
                  ))}
                </div>
                <div className='w-[1700px] shrink-0 flex border-r border-[#E2E8F0] bg-[#FFFCFD]'>
                  {[...Array(10)].map((_, i) => (
                    <div key={i} className='w-[170px] px-4 py-4 border-r border-[#E2E8F0] flex items-center shrink-0'>
                      <span className='text-[13px] text-[#94A3B8]'>—</span>
                    </div>
                  ))}
                </div>

                {/* Total */}
                <div className='w-[200px] bg-[#ECFDF5] px-4 py-4 flex items-center shrink-0'>
                  <span className='font-bold text-[13px] text-[#047857]'>
                    {dokter.total_diterima_format || 'Rp 0'}
                  </span>
                </div>
              </div>
            ))}
          </div>
        </div>
      </div>
    </div>
  )
}

export default CardDetailLaporan