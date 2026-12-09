import React from 'react'
import Label from '../../../atoms/Label'
import Button from '../../../atoms/Button';

interface RincianRemunerasiProps {
    data?: any;
    onBack?: () => void;
}

const formatRp = (val: number | string) => {
  const num = Number(val) || 0;
  return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(num);
};

const RincianRemunerasi = ({ data }: RincianRemunerasiProps) => {
  const dataExcel = ['RJ Umum', 'RI Umum', 'RI BPJS', 'RJ BPJS', 'Raber ICU', 'Raber', 'Operasi OK']
  const dataManual = ['IGD', 'Anestesi', 'ERACS', 'Radiologi X-Ray', 'Radiologi USG', 'Patologi Klinik', 'Ekokardiografi', 'Operasi Mata', 'Jasa Kepantasan', 'Pengurangan Jasa Pelayanan']

  const dExcel = data?.data_excel || {}
  const dManual = data?.tambahan_manual || {}
  const dPengurangan = data?.pengurangan || {}
  const dHasil = data?.hasil_akhir || {}
  const dIdentitas = data?.identitas_dokter || {}

  return (
    <div className='font-jakarta bg-white mt-5 py-4 md:py-5 rounded-t-xl border border-[#E2E8F0]'>
        <div className='mx-4 md:mx-5'>
            <div>
                <Label namaLabel={`Rincian Remunerasi -- ${data?.header?.periode || '-'}`} classname='font-bold text-[15px] md:text-[16px] text-[#1E293B]'/>
                <Label namaLabel='Seluruh komponen remunerasi tercatat untuk Anda. Data hanya baca.' classname='font-inter text-[12px] text-[#64748B]'/>
            </div>
        </div>

        <div className='w-full overflow-x-auto bg-white rounded-b-xl border border-[#E2E8F0] mt-5'>
          <div className='min-w-[2500px] relative'>
            <div className='flex border-b border-[#E2E8F0]'>
              <div className='w-[15%] bg-white px-4 py-2 border-r border-[#E2E8F0] shrink-0'><span className='text-[11px] font-bold text-[#475569]'>IDENTITAS DOKTER · READ ONLY</span></div>
              <div className='w-[25%] bg-[#F8FAFC] px-4 py-2 border-r border-[#E2E8F0] shrink-0'><span className='text-[11px] font-bold text-[#2563EB]'>DATA EXCEL · READ ONLY</span></div>
              <div className='w-[50%] bg-[#FDF2F8] px-4 py-2 border-r border-[#E2E8F0] shrink-0'><span className='text-[11px] font-bold text-[#BE185D]'>TAMBAHAN MANUAL · ISI LANGSUNG DI SEL</span></div>
              <div className='w-[140px] md:w-[10%] bg-[#ECFDF5] px-3 md:px-4 py-2 shrink-0 sticky right-0 z-20 border-l border-[#E2E8F0] shadow-[-4px_0_6px_-2px_rgba(0,0,0,0.05)]'><span className='text-[11px] font-bold text-[#047857]'>PREVIEW HASIL</span></div>
            </div>

            <div className='flex bg-white h-full items-stretch border-b border-[#E2E8F0]'>
              <div className='w-[15%] flex border-r border-[#E2E8F0] shrink-0'>
                <div className='flex-[2] px-4 py-4 border-r border-[#E2E8F0] flex flex-col justify-between'><span className='font-jakarta font-bold text-[13px] text-[#0F172A]'>Nama Dokter</span><span className='text-[11px] text-transparent select-none'>.</span></div>
                <div className='flex-[1.5] px-4 py-4 border-r border-[#E2E8F0] flex flex-col justify-between'><span className='font-jakarta font-bold text-[13px] text-[#0F172A]'>NIK</span><span className='text-[11px] text-transparent select-none'>.</span></div>
                <div className='flex-[1] px-4 py-4 flex flex-col justify-between'><span className='font-jakarta font-bold text-[13px] text-[#0F172A]'>Profesi</span><span className='text-[11px] text-transparent select-none'>.</span></div>
              </div>

              <div className='w-[25%] flex border-r border-[#E2E8F0] shrink-0'>
                {dataExcel.map((col, i) => (
                  <div key={i} className={`flex-1 px-4 py-4 flex flex-col justify-start gap-1 ${i !== dataExcel.length - 1 ? 'border-r border-[#E2E8F0]' : ''}`}>
                    <span className='font-jakarta font-bold text-[13px] text-[#0F172A] leading-tight'>{col}</span>
                    <span className='font-jakarta text-[11px] text-[#94A3B8]'>Nilai dari Excel</span>
                  </div>
                ))}
              </div>

              <div className='w-[50%] flex border-r border-[#E2E8F0] shrink-0'>
                {dataManual.map((col, i) => (
                  <div key={i} className={`flex-1 px-4 py-4 flex flex-col justify-start gap-1 ${i !== dataManual.length - 1 ? 'border-r border-[#E2E8F0]' : ''}`}>
                    <span className='font-jakarta font-bold text-[12px] text-[#BE185D] leading-tight'>{col}</span>
                    <span className='font-jakarta text-[10px] text-[#64748B] leading-snug mt-1'>Keterangan</span>
                  </div>
                ))}
              </div>

              <div className='w-[140px] md:w-[10%] bg-[#ECFDF5] flex flex-col justify-start px-3 md:px-4 py-4 gap-1 shrink-0 sticky right-0 z-20 border-l border-[#E2E8F0] shadow-[-4px_0_6px_-2px_rgba(0,0,0,0.05)]'>
                <span className='font-jakarta font-bold text-[13px] text-[#047857]'>Total Remunerasi</span>
                <span className='font-jakarta text-[11px] text-[#64748B]'>Hasil akhir per dokter</span>
              </div>
            </div>

            <div className='flex bg-white items-stretch border-b border-[#E2E8F0]'>
              <div className='w-[15%] flex border-r border-[#E2E8F0] shrink-0'>
                <div className='flex-[2] px-4 py-4 border-r border-[#E2E8F0] flex items-center'>
                  <span className='font-bold text-[13px] text-[#0F172A]'>{dIdentitas.nama_dokter || data?.header?.tenaga_medis || '-'}</span>
                </div>
                <div className='flex-[1.5] px-4 py-4 border-r border-[#E2E8F0] flex items-center'>
                  <span className='text-[13px] text-[#475569]'>{dIdentitas.nik || '-'}</span>
                </div>
                <div className='flex-[1] px-4 py-4 flex items-center'>
                  <span className='text-[13px] text-[#475569]'>{dIdentitas.profesi || data?.header?.profesi || '-'}</span>
                </div>
              </div>

              <div className='w-[25%] flex border-r border-[#E2E8F0] shrink-0'>
                <div className='flex-1 px-4 py-4 flex items-center border-r border-[#E2E8F0]'><span className='font-jakarta font-semibold text-[13px] text-[#0F172A]'>{formatRp(dExcel.rj_umum)}</span></div>
                <div className='flex-1 px-4 py-4 flex items-center border-r border-[#E2E8F0]'><span className='font-jakarta font-semibold text-[13px] text-[#0F172A]'>{formatRp(dExcel.ri_umum)}</span></div>
                <div className='flex-1 px-4 py-4 flex items-center border-r border-[#E2E8F0]'><span className='font-jakarta font-semibold text-[13px] text-[#0F172A]'>{formatRp(dExcel.ri_bpjs)}</span></div>
                <div className='flex-1 px-4 py-4 flex items-center border-r border-[#E2E8F0]'><span className='font-jakarta font-semibold text-[13px] text-[#0F172A]'>{formatRp(dExcel.rj_bpjs)}</span></div>
                <div className='flex-1 px-4 py-4 flex items-center border-r border-[#E2E8F0]'><span className='font-jakarta font-semibold text-[13px] text-[#0F172A]'>{formatRp(dExcel.raber_icu)}</span></div>
                <div className='flex-1 px-4 py-4 flex items-center border-r border-[#E2E8F0]'><span className='font-jakarta font-semibold text-[13px] text-[#0F172A]'>{formatRp(dExcel.raber)}</span></div>
                <div className='flex-1 px-4 py-4 flex items-center'><span className='font-jakarta font-semibold text-[13px] text-[#0F172A]'>{formatRp(dExcel.operasi_ok)}</span></div>
              </div>

              <div className='w-[50%] flex border-r border-[#E2E8F0] shrink-0 bg-[#FFFCFD]'>
                <div className='flex-1 px-4 py-4 border-r border-[#E2E8F0] flex items-center'><span className='font-jakarta font-semibold text-[13px] text-[#0F172A]'>{formatRp(dManual.igd)}</span></div>
                <div className='flex-1 px-4 py-4 border-r border-[#E2E8F0] flex items-center'><span className='font-jakarta font-semibold text-[13px] text-[#0F172A]'>{formatRp(dManual.anestesi)}</span></div>
                <div className='flex-1 px-4 py-4 border-r border-[#E2E8F0] flex items-center'><span className='font-jakarta font-semibold text-[13px] text-[#0F172A]'>{formatRp(dManual.eracs)}</span></div>
                <div className='flex-1 px-4 py-4 border-r border-[#E2E8F0] flex items-center'><span className='font-jakarta font-semibold text-[13px] text-[#0F172A]'>{formatRp(dManual.radiologi_xray)}</span></div>
                <div className='flex-1 px-4 py-4 border-r border-[#E2E8F0] flex items-center'><span className='font-jakarta font-semibold text-[13px] text-[#0F172A]'>{formatRp(dManual.radiologi_usg)}</span></div>
                <div className='flex-1 px-4 py-4 border-r border-[#E2E8F0] flex items-center'><span className='font-jakarta font-semibold text-[13px] text-[#0F172A]'>{formatRp(dManual.patologi_klinik)}</span></div>
                <div className='flex-1 px-4 py-4 border-r border-[#E2E8F0] flex items-center'><span className='font-jakarta font-semibold text-[13px] text-[#0F172A]'>{formatRp(dManual.ekokardiografi)}</span></div>
                <div className='flex-1 px-4 py-4 border-r border-[#E2E8F0] flex items-center'><span className='font-jakarta font-semibold text-[13px] text-[#0F172A]'>{formatRp(dManual.operasi_mata)}</span></div>
                <div className='flex-1 px-4 py-4 border-r border-[#E2E8F0] flex items-center'><span className='font-jakarta font-semibold text-[13px] text-[#0F172A]'>{formatRp(dManual.jasa_kepantasan)}</span></div>
                <div className='flex-1 px-4 py-4 flex items-center'>
                  <span className='font-jakarta font-semibold text-[13px] text-[#DC2626]'>
                    {dPengurangan.pengurangan_jasa_pelayanan ? `- ${formatRp(dPengurangan.pengurangan_jasa_pelayanan)}` : formatRp(0)}
                  </span>
                </div>
              </div>

              <div className='w-[140px] md:w-[10%] bg-[#ECFDF5] flex flex-col justify-center px-3 md:px-4 py-4 gap-1 shrink-0 sticky right-0 z-20 border-l border-[#E2E8F0] shadow-[-4px_0_6px_-2px_rgba(0,0,0,0.05)]'>
                <span className='font-jakarta font-bold text-[13px] md:text-[15px] text-[#047857]'>{dHasil.total_diterima_format || formatRp(dHasil.total_diterima)}</span>
                <span className='font-jakarta text-[10px] text-[#64748B]'>Total Diterima</span>
              </div>
            </div>
          </div>
        </div>
    </div>
  )
}

export default RincianRemunerasi