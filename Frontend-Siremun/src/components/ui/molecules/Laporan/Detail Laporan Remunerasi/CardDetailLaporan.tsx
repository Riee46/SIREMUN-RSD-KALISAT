import React from 'react'
import Label from '../../../atoms/Label'
import { Icon } from '@iconify/react'

interface CardDetailLaporanProps {
  data: any;
  isLoading: boolean;
}

const formatRp = (val: number) => {
  return new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    minimumFractionDigits: 0,
  }).format(Number(val) || 0)
}

const renderCurrencyOrDash = (val: any) => {
  if (val === undefined || val === null || val === '') {
    return <span className='text-[13px] text-[#94A3B8]'>—</span>
  }
  return <span className='text-[13px] text-[#1E293B]'>{formatRp(Number(val))}</span>
}

const CardDetailLaporan = ({ data, isLoading }: CardDetailLaporanProps) => {
  const payload = data?.data ?? data
  const dataDokter: any[] = Array.isArray(payload?.rincian) ? payload.rincian : []
  const namaPeriode =
    dataDokter?.[0]?.nama_periode ||
    payload?.ringkasan?.nama_periode ||
    'Periode Remunerasi'

  if (isLoading) {
    return (
      <div className='font-jakarta bg-white rounded-xl border border-[#E2E8F0] mt-5 p-8 sm:p-10 flex flex-col items-center justify-center gap-3'>
        <Icon icon={'svg-spinners:ring-resolver'} className='text-[#0F766E] w-8 h-8' />
        <Label namaLabel='Memuat rincian tabel...' classname='text-[#64748B]' />
      </div>
    )
  }

  if (dataDokter.length === 0) {
    return (
      <div className='font-jakarta bg-white rounded-xl border border-[#E2E8F0] mt-5 p-8 sm:p-10 text-center'>
        <Label namaLabel='Data rincian tidak ditemukan untuk periode ini.' classname='text-[#64748B]' />
      </div>
    )
  }

  const totalDiterimaRingkasan =
    payload?.ringkasan?.total_diterima_format ||
    formatRp(payload?.ringkasan?.total_diterima)

  return (
    <div className='font-jakarta bg-white rounded-xl border border-[#E2E8F0] mt-5 overflow-hidden'>
      {/* HEADER ATAS */}
      <div className='px-4 md:px-6 py-4 md:py-5 border-b border-[#E2E8F0]'>
        <div className='flex flex-col sm:flex-row justify-between items-start sm:items-center gap-1.5 sm:gap-4'>
          <div>
            <Label namaLabel='Rincian remunerasi per kategori' classname='font-bold text-[15px] md:text-[16px] text-[#0F172A]' />
            <Label
              namaLabel={`Seluruh komponen remunerasi per pegawai • ${namaPeriode} • Hanya baca`}
              classname='text-[12px] text-[#64748B] mt-1'
            />
          </div>
          <div className='text-[12px] text-[#64748B] shrink-0'>
            {namaPeriode}
          </div>
        </div>
      </div>

      {/* WRAPPER UNTUK SCROLL HORIZONTAL */}
      <div className='w-full overflow-x-auto'>
        <div className='min-w-[4000px] relative'>
          {/* HEADER GRUP */}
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
            <div className='w-[200px] shrink-0 bg-[#ECFDF5] px-4 py-2 sticky right-0 z-20 border-l border-[#E2E8F0] shadow-[-4px_0_6px_-2px_rgba(0,0,0,0.05)]'>
              <span className='text-[11px] font-bold text-[#047857]'>PREVIEW HASIL</span>
            </div>
          </div>

          {/* HEADER KOLOM */}
          <div className='flex bg-white border-b border-[#E2E8F0]'>
            <div className='w-[600px] shrink-0 flex border-r border-[#E2E8F0]'>
              <div className='w-[250px] px-4 py-4 border-r border-[#E2E8F0]'>
                <span className='font-bold text-[13px] text-[#0F172A]'>Nama Dokter</span>
              </div>
              <div className='w-[150px] px-4 py-4 border-r border-[#E2E8F0]'>
                <span className='font-bold text-[13px] text-[#0F172A]'>NIK</span>
              </div>
              <div className='w-[200px] px-4 py-4'>
                <span className='font-bold text-[13px] text-[#0F172A]'>Profesi</span>
              </div>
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
              {[
                'IGD',
                'Anestesi',
                'ERACS',
                'Radiologi X-Ray',
                'Radiologi USG',
                'Patologi Klinik',
                'Ekokardiografi',
                'Operasi Mata',
                'Operasi',
                'Pengurangan Jasa Pelayanan',
              ].map((col, i) => (
                <div key={i} className='w-[170px] px-4 py-4 border-r border-[#E2E8F0] shrink-0'>
                  <span className='block font-bold text-[12px] text-[#BE185D] leading-tight'>{col}</span>
                </div>
              ))}
            </div>

            <div className='w-[200px] bg-[#ECFDF5] px-4 py-4 shrink-0 sticky right-0 z-20 border-l border-[#E2E8F0] shadow-[-4px_0_6px_-2px_rgba(0,0,0,0.05)]'>
              <span className='block font-bold text-[13px] text-[#047857]'>Total Remunerasi</span>
            </div>
          </div>

          {/* BODY TABEL */}
          <div className='bg-white'>
            {dataDokter.map((dokter: any, index: number) => (
              <div
                key={dokter.id_perhitungan ?? dokter.id_pegawai ?? index}
                className='flex border-b border-[#E2E8F0] hover:bg-[#F8FAFC]'
              >
                {/* Identitas */}
                <div className='w-[600px] shrink-0 flex border-r border-[#E2E8F0]'>
                  <div className='w-[250px] px-4 py-4 border-r border-[#E2E8F0] flex items-center'>
                    <span className='font-bold text-[13px] text-[#0F172A]'>
                      {dokter.nama_pegawai || '—'}
                    </span>
                  </div>
                  <div className='w-[150px] px-4 py-4 border-r border-[#E2E8F0] flex items-center'>
                    <span className='text-[13px] text-[#475569]'>{dokter.nik || '—'}</span>
                  </div>
                  <div className='w-[200px] px-4 py-4 flex items-center'>
                    <span className='text-[13px] text-[#475569]'>{dokter.profesi || '—'}</span>
                  </div>
                </div>

                {/* Data Excel */}
                <div className='w-[1500px] shrink-0 flex border-r border-[#E2E8F0]'>
                  <div className='w-[300px] px-4 py-4 border-r border-[#E2E8F0] flex items-center shrink-0'>
                    {renderCurrencyOrDash(dokter.jasa_rajal)}
                  </div>
                  <div className='w-[300px] px-4 py-4 border-r border-[#E2E8F0] flex items-center shrink-0'>
                    {renderCurrencyOrDash(dokter.jasa_ranap)}
                  </div>
                  <div className='w-[300px] px-4 py-4 border-r border-[#E2E8F0] flex items-center shrink-0'>
                    {renderCurrencyOrDash(dokter.ri_bpjs)}
                  </div>
                  <div className='w-[300px] px-4 py-4 border-r border-[#E2E8F0] flex items-center shrink-0'>
                    {renderCurrencyOrDash(dokter.rj_bpjs)}
                  </div>
                  <div className='w-[300px] px-4 py-4 flex items-center shrink-0'>
                    {renderCurrencyOrDash(dokter.raber)}
                  </div>
                </div>

                {/* Tambahan Manual */}
                <div className='w-[1700px] shrink-0 flex border-r border-[#E2E8F0] bg-[#FFFCFD]'>
                  <div className='w-[170px] px-4 py-4 border-r border-[#E2E8F0] flex items-center shrink-0'>
                    {renderCurrencyOrDash(dokter.jasa_igd)}
                  </div>
                  <div className='w-[170px] px-4 py-4 border-r border-[#E2E8F0] flex items-center shrink-0'>
                    {renderCurrencyOrDash(dokter.jasa_anestesi)}
                  </div>
                  <div className='w-[170px] px-4 py-4 border-r border-[#E2E8F0] flex items-center shrink-0'>
                    {renderCurrencyOrDash(dokter.insentif_eracs)}
                  </div>
                  <div className='w-[170px] px-4 py-4 border-r border-[#E2E8F0] flex items-center shrink-0'>
                    {renderCurrencyOrDash(dokter.jasa_radiologi_xray)}
                  </div>
                  <div className='w-[170px] px-4 py-4 border-r border-[#E2E8F0] flex items-center shrink-0'>
                    {renderCurrencyOrDash(dokter.jasa_radiologi_usg)}
                  </div>
                  <div className='w-[170px] px-4 py-4 border-r border-[#E2E8F0] flex items-center shrink-0'>
                    {renderCurrencyOrDash(dokter.jasa_patologi_klinik)}
                  </div>
                  <div className='w-[170px] px-4 py-4 border-r border-[#E2E8F0] flex items-center shrink-0'>
                    {renderCurrencyOrDash(dokter.jasa_ekokardiografi)}
                  </div>
                  <div className='w-[170px] px-4 py-4 border-r border-[#E2E8F0] flex items-center shrink-0'>
                    {renderCurrencyOrDash(dokter.jasa_operasi_mata)}
                  </div>
                  <div className='w-[170px] px-4 py-4 border-r border-[#E2E8F0] flex items-center shrink-0'>
                    {renderCurrencyOrDash(dokter.jasa_operasi)}
                  </div>
                  <div className='w-[170px] px-4 py-4 flex items-center shrink-0'>
                    {renderCurrencyOrDash(dokter.pengurangan_jasa_pelayanan)}
                  </div>
                </div>

                {/* Preview Hasil */}
                <div className='w-[200px] bg-[#ECFDF5] px-4 py-4 flex items-center shrink-0 sticky right-0 z-20 border-l border-[#E2E8F0] shadow-[-4px_0_6px_-2px_rgba(0,0,0,0.05)]'>
                  <span className='font-bold text-[13px] text-[#047857]'>
                    {dokter.total_diterima_format || formatRp(dokter.total_diterima)}
                  </span>
                </div>
              </div>
            ))}
          </div>

          {/* FOOTER TOTAL */}
          <div className='flex bg-[#F8FAFC] border-b border-[#E2E8F0]'>
            <div className='w-[600px] shrink-0 flex border-r border-[#E2E8F0]'>
              <div className='w-[250px] px-4 py-4 border-r border-[#E2E8F0] flex items-center'>
                <span className='font-bold text-[13px] text-[#0F172A]'>
                  Total · {dataDokter.length} tenaga medis
                </span>
              </div>
              <div className='w-[150px] px-4 py-4 border-r border-[#E2E8F0]'></div>
              <div className='w-[200px] px-4 py-4'></div>
            </div>
            <div className='w-[1500px] shrink-0 flex border-r border-[#E2E8F0]'>
              {[...Array(5)].map((_, i) => (
                <div key={i} className='w-[300px] px-4 py-4 border-r border-[#E2E8F0] flex items-center shrink-0'>
                  <span className='font-bold text-[13px] text-[#0F172A]'>—</span>
                </div>
              ))}
            </div>
            <div className='w-[1700px] shrink-0 flex border-r border-[#E2E8F0]'>
              {[...Array(10)].map((_, i) => (
                <div key={i} className='w-[170px] px-4 py-4 border-r border-[#E2E8F0] flex items-center shrink-0'>
                  <span className='font-bold text-[13px] text-[#0F172A]'>—</span>
                </div>
              ))}
            </div>
            <div className='w-[200px] bg-[#ECFDF5] px-4 py-4 flex items-center shrink-0 sticky right-0 z-20 border-l border-[#E2E8F0] shadow-[-4px_0_6px_-2px_rgba(0,0,0,0.05)]'>
              <span className='font-bold text-[13px] text-[#047857]'>
                {totalDiterimaRingkasan}
              </span>
            </div>
          </div>
        </div>
      </div>

      {/* FOOTER INFO */}
      <div className='px-4 md:px-6 py-4'>
        <div className='flex items-center gap-2 text-[#64748B] text-[12px] mb-2'>
          <Icon icon={'akar-icons:arrow-left'} className='text-[10px] shrink-0' />
          <span>Geser tabel ke kanan untuk melihat tambahan, pengurangan, dan total remunerasi.</span>
          <Icon icon={'akar-icons:arrow-right'} className='text-[10px] shrink-0' />
        </div>
        <div className='mt-3 text-[11px] text-[#94A3B8]'>
          {dataDokter.length} dari {dataDokter.length} tenaga medis · Semua profesi · — = rincian belum tersedia, bukan Rp0.
        </div>
      </div>
    </div>
  )
}

export default CardDetailLaporan