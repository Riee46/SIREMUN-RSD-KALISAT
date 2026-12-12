import React from 'react'
import { useNavigate, useParams } from 'react-router-dom'
import Label from '../../../atoms/Label'

interface RincianRemunerasiProps {
  data?: any;
  onBack?: () => void;
}

const formatRp = (val: number | string) => {
  const num = Number(val) || 0;
  return new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    minimumFractionDigits: 0,
  }).format(num);
};

const RincianRemunerasi = ({ data }: RincianRemunerasiProps) => {
  const navigate = useNavigate();
  const { id_periode } = useParams();

  const targetPeriodeId =
    id_periode ||
    data?.header?.id_periode ||
    data?.id_periode ||
    data?.periode?.id_periode;

  const handleLihatSlipGaji = () => {
    if (!targetPeriodeId) return;
    navigate(`/Pegawai/Slip-gaji/${targetPeriodeId}`);
  };

  const dExcel = data?.data_excel || {};
  const dManual = data?.tambahan_manual || {};
  const dPengurangan = data?.pengurangan || {};
  const dHasil = data?.hasil_akhir || {};
  const dIdentitas = data?.identitas_dokter || {};

  const excelColumns = [
    { label: 'RJ Umum', value: formatRp(dExcel.rj_umum) },
    { label: 'RI Umum', value: formatRp(dExcel.ri_umum) },
    { label: 'RI BPJS', value: formatRp(dExcel.ri_bpjs) },
    { label: 'RJ BPJS', value: formatRp(dExcel.rj_bpjs) },
    { label: 'Raber', value: formatRp(dExcel.raber ?? dExcel.raber_icu) },
  ];

  const manualColumns = [
    { label: 'IGD', value: formatRp(dManual.igd), isNegative: false },
    { label: 'Anestesi', value: formatRp(dManual.anestesi), isNegative: false },
    { label: 'ERACS', value: formatRp(dManual.eracs), isNegative: false },
    { label: 'Radiologi X-Ray', value: formatRp(dManual.radiologi_xray), isNegative: false },
    { label: 'Radiologi USG', value: formatRp(dManual.radiologi_usg), isNegative: false },
    { label: 'Patologi Klinik', value: formatRp(dManual.patologi_klinik), isNegative: false },
    { label: 'Ekokardiografi', value: formatRp(dManual.ekokardiografi), isNegative: false },
    { label: 'Operasi Mata', value: formatRp(dManual.operasi_mata), isNegative: false },
    { label: 'Operasi', value: formatRp(dManual.operasi ?? dExcel.operasi_ok ?? dManual.jasa_kepantasan), isNegative: false },
    {
      label: 'Pengurangan Jasa Pelayanan',
      value: dPengurangan.pengurangan_jasa_pelayanan
        ? `- ${formatRp(dPengurangan.pengurangan_jasa_pelayanan)}`
        : formatRp(0),
      isNegative: true,
    },
  ];

  return (
    <div className='font-jakarta bg-white mt-5 py-4 md:py-5 rounded-t-xl border border-[#E2E8F0]'>
      <div className='mx-4 md:mx-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3'>
        <div className='flex flex-wrap items-center gap-3'>
          <div>
            <Label
              namaLabel={`Rincian Remunerasi -- ${data?.header?.periode || '-'}`}
              classname='font-bold text-[15px] md:text-[16px] text-[#1E293B]'
            />
            <Label
              namaLabel='Seluruh komponen remunerasi tercatat untuk Anda. Data hanya baca.'
              classname='font-inter text-[12px] text-[#64748B]'
            />
          </div>
        </div>
      </div>

      <div className='w-full overflow-x-auto bg-white rounded-b-xl border border-[#E2E8F0] mt-5'>
        <table className='w-max table-fixed border-collapse text-left'>
          <colgroup>
            <col className='w-[190px]' />
            <col className='w-[140px]' />
            <col className='w-[125px]' />
            {excelColumns.map((c) => (
              <col key={c.label} className='w-[155px]' />
            ))}
            {manualColumns.map((c) => (
              <col key={c.label} className='w-[185px]' />
            ))}
            <col className='w-[175px]' />
          </colgroup>

          <thead>
            <tr className='border-b border-[#E2E8F0] text-[11px] font-bold'>
              <th
                colSpan={3}
                className='bg-white px-4 py-2.5 border-r border-[#E2E8F0] text-[#475569]'
              >
                IDENTITAS DOKTER · READ ONLY
              </th>
              <th
                colSpan={excelColumns.length}
                className='bg-[#F8FAFC] px-4 py-2.5 border-r border-[#E2E8F0] text-[#2563EB]'
              >
                DATA EXCEL · READ ONLY
              </th>
              <th
                colSpan={manualColumns.length}
                className='bg-[#FDF2F8] px-4 py-2.5 border-r border-[#E2E8F0] text-[#BE185D]'
              >
                TAMBAHAN MANUAL · ISI LANGSUNG DI SEL
              </th>
              <th className='bg-[#ECFDF5] px-4 py-2.5 text-[#047857] sticky right-0 z-20 border-l border-[#E2E8F0] shadow-[-4px_0_6px_-2px_rgba(0,0,0,0.05)]'>
                PREVIEW HASIL
              </th>
            </tr>

            <tr className='border-b border-[#E2E8F0] align-top bg-white'>
              <th className='px-4 py-3.5 border-r border-[#E2E8F0] bg-white'>
                <div className='font-jakarta font-bold text-[13px] text-[#0F172A]'>Nama Dokter</div>
              </th>
              <th className='px-4 py-3.5 border-r border-[#E2E8F0] bg-white'>
                <div className='font-jakarta font-bold text-[13px] text-[#0F172A]'>NIK</div>
              </th>
              <th className='px-4 py-3.5 border-r border-[#E2E8F0] bg-white'>
                <div className='font-jakarta font-bold text-[13px] text-[#0F172A]'>Profesi</div>
              </th>

              {excelColumns.map((col) => (
                <th
                  key={col.label}
                  className='px-4 py-3.5 border-r border-[#E2E8F0] bg-[#F8FAFC] font-normal'
                >
                  <div className='font-jakarta font-bold text-[13px] text-[#0F172A] leading-tight'>
                    {col.label}
                  </div>
                  <div className='font-jakarta text-[11px] text-[#94A3B8] mt-1'>
                    Nilai dari Excel
                  </div>
                </th>
              ))}

              {manualColumns.map((col) => (
                <th
                  key={col.label}
                  className='px-4 py-3.5 border-r border-[#E2E8F0] bg-[#FDF2F8] font-normal'
                >
                  <div className='font-jakarta font-bold text-[12px] text-[#BE185D] leading-tight'>
                    {col.label}
                  </div>
                  <div className='font-jakarta text-[10px] text-[#64748B] mt-1'>
                    Keterangan
                  </div>
                </th>
              ))}

              <th className='px-4 py-3.5 bg-[#ECFDF5] font-normal sticky right-0 z-20 border-l border-[#E2E8F0] shadow-[-4px_0_6px_-2px_rgba(0,0,0,0.05)]'>
                <div className='font-jakarta font-bold text-[13px] text-[#047857]'>
                  Total Remunerasi
                </div>
                <div className='font-jakarta text-[11px] text-[#64748B] mt-1'>
                  Hasil akhir per dokter
                </div>
              </th>
            </tr>
          </thead>

          <tbody>
            <tr className='border-b border-[#E2E8F0] bg-white align-middle'>
              <td className='px-4 py-4 border-r border-[#E2E8F0] bg-white font-bold text-[13px] text-[#0F172A] break-words'>
                {dIdentitas.nama_dokter || data?.header?.tenaga_medis || '-'}
              </td>
              <td className='px-4 py-4 border-r border-[#E2E8F0] bg-white text-[13px] text-[#475569] break-words'>
                {dIdentitas.nik || '-'}
              </td>
              <td className='px-4 py-4 border-r border-[#E2E8F0] bg-white text-[13px] text-[#475569] break-words'>
                {dIdentitas.profesi || data?.header?.profesi || '-'}
              </td>

              {excelColumns.map((col) => (
                <td
                  key={col.label}
                  className='px-4 py-4 border-r border-[#E2E8F0] bg-white font-jakarta font-semibold text-[13px] text-[#0F172A]'
                >
                  {col.value}
                </td>
              ))}

              {manualColumns.map((col) => (
                <td
                  key={col.label}
                  className='px-4 py-4 border-r border-[#E2E8F0] bg-[#FFFCFD] font-jakarta font-semibold text-[13px]'
                >
                  <span className={col.isNegative ? 'text-[#DC2626]' : 'text-[#0F172A]'}>
                    {col.value}
                  </span>
                </td>
              ))}

              <td className='px-4 py-4 bg-[#ECFDF5] sticky right-0 z-20 border-l border-[#E2E8F0] shadow-[-4px_0_6px_-2px_rgba(0,0,0,0.05)]'>
                <div className='font-jakarta font-bold text-[14px] md:text-[15px] text-[#047857] break-words'>
                  {dHasil.total_diterima_format || formatRp(dHasil.total_diterima)}
                </div>
                <div className='font-jakarta text-[10px] text-[#64748B] mt-0.5'>
                  Total Diterima
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  )
}

export default RincianRemunerasi