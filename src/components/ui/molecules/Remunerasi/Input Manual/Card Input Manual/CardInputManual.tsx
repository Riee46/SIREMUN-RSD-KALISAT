import React from 'react'
import Input from '../../../../atoms/Input'
import Button from '../../../../atoms/Button'
import { useAuth } from '../../../../../../contexts/AuthContext';
import { Icon } from '@iconify/react';

interface CardInputManualProps {
  onCancel?: () => void;
  onCalculate?: () => void;
  onClick?: () => void;
  form: any;
  handleChange: (e: React.ChangeEvent<HTMLInputElement | HTMLSelectElement>, dokterId: number | string) => void;
  isReadOnly?: boolean;
  dataDokter: any[];
  statusVerifikasi?: string;
  catatanPenyesuaian?: string;
  onVerifikasi?: () => void;
  isActionLoading?: boolean;
  onReset?: () => void;
  showActionButtons?: boolean;
  showSubmitActions?: boolean;
}

const CardInputManual = ({
  onCancel, onCalculate, onClick, form, handleChange,
  isReadOnly = false, dataDokter, statusVerifikasi,
  catatanPenyesuaian, onVerifikasi, isActionLoading, onReset,
  showActionButtons = true,
  showSubmitActions
}: CardInputManualProps) => {
  const formatRp = (angka: number) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(angka)
  const num = (val: string) => Number(val || 0)

  const parseRp = (val: string | number) => {
    if (!val) return 0;
    if (typeof val === 'number') return val;
    return Number(val.replace(/[^0-9,-]+/g, "").replace(",", ".")) || 0
  }

  const { user } = useAuth()

  const dataExcel = ['RJ Umum', 'RI Umum', 'RI BPJS', 'RJ BPJS', 'Raber']
  const dataManual = ['IGD', 'Anestesi', 'ERACS', 'Radiologi X-Ray', 'Radiologi USG', 'Patologi Klinik', 'Ekokardiografi', 'Operasi Mata', 'Operasi', 'Pengurangan Jasa Pelayanan']
  const excelKeys = ['rjUmum', 'riUmum', 'riBpjs', 'rjBpjs', 'raber']

  const roleNormal = (user?.role || '').toLowerCase().trim()
  const isKetua = roleNormal === 'ketua_remunerasi'
  const isSuperAdmin = roleNormal === 'super_admin'

  const statusClean = String(statusVerifikasi || '').toLowerCase().trim();
  const isTerverifikasi = statusClean.includes('terverifikasi') || statusClean.includes('verified') || statusClean.includes('disetujui');
  const isMenungguVerifikasi = statusClean.includes('menunggu') || statusClean.includes('perubahan');

  // Default: muncul hanya saat mode read-only (detail/verifikasi), kecuali di-override via prop showSubmitActions
  const tampilkanSubmitActions = showSubmitActions ?? isReadOnly;

  return (
    <div className='mb-8 sm:mb-10 min-w-0 overflow-hidden'>
      {!isReadOnly && (
        <div className='flex flex-col sm:flex-row sm:justify-between sm:items-center gap-2.5 sm:gap-3 mt-4 sm:mt-5 min-w-0'>
          <Button namaBtn='Kembali' icon='akar-icons:arrow-left' classname='w-full sm:!w-auto px-4 sm:px-6 border' bg='bg-white' textColor='text-[#0F766E]' type='button' onClick={onCancel} />
          {!isKetua && !isTerverifikasi && !isMenungguVerifikasi && (
            <div className='w-full sm:w-auto shrink-0'>
              <Button namaBtn='Hitung Remunerasi' icon='andrsrxn:calculator' bg='bg-white' textColor='text-[#0F766E]' classname='border w-full sm:!w-auto px-4 sm:px-6' type='button' onClick={onCalculate} />
            </div>
          )}
        </div>
      )}
      {isReadOnly && (
        <div className='flex justify-start mt-4 sm:mt-5 min-w-0'>
          <Button namaBtn='Kembali' icon='akar-icons:arrow-left' classname='w-full sm:!w-auto px-4 sm:px-6 border' bg='bg-white' textColor='text-[#0F766E]' type='button' onClick={onCancel} />
        </div>
      )}

      {catatanPenyesuaian && (
        <div className='mt-4 sm:mt-5 bg-red-50 border border-red-200 rounded-xl p-3.5 sm:p-4 flex items-start gap-2.5 sm:gap-3 text-red-800 min-w-0'>
          <Icon icon={'mdi:alert-circle-outline'} className='text-lg sm:text-xl shrink-0 mt-0.5' />
          <div className='min-w-0'>
            <span className='font-bold text-[12px] sm:text-[13px] block break-words'>Catatan Revisi dari Ketua Remunerasi:</span>
            <span className='text-[12px] sm:text-[13px] block break-words leading-relaxed mt-0.5'>{catatanPenyesuaian}</span>
          </div>
        </div>
      )}

      <div className='w-full overflow-x-auto bg-white rounded-t-xl border border-[#E2E8F0] mt-4 sm:mt-5 min-w-0'>
        <div className='min-w-[2500px] relative'>
          <div className='flex border-b border-[#E2E8F0]'>
            <div className='w-[15%] bg-white px-4 py-2 border-r border-[#E2E8F0] shrink-0'><span className='text-[11px] font-bold text-[#475569]'>IDENTITAS DOKTER · READ ONLY</span></div>
            <div className='w-[25%] bg-[#F8FAFC] px-4 py-2 border-r border-[#E2E8F0] shrink-0'><span className='text-[11px] font-bold text-[#2563EB]'>DATA EXCEL · READ ONLY</span></div>
            <div className='w-[50%] bg-[#FDF2F8] px-4 py-2 border-r border-[#E2E8F0] shrink-0'><span className='text-[11px] font-bold text-[#BE185D]'>TAMBAHAN MANUAL · ISI LANGSUNG DI SEL</span></div>
            <div className='w-[10%] bg-[#ECFDF5] px-4 py-2 shrink-0 sticky right-0 z-20 border-l border-[#E2E8F0] shadow-[-4px_0_6px_-2px_rgba(0,0,0,0.05)]'><span className='text-[11px] font-bold text-[#047857]'>PREVIEW HASIL</span></div>
          </div>
          <div className='flex bg-white h-full items-stretch border-b border-[#E2E8F0]'>
            <div className='w-[15%] flex border-r border-[#E2E8F0] shrink-0'>
              <div className='flex-[2] px-4 py-4 border-r border-[#E2E8F0] flex flex-col justify-between'><span className='font-jakarta font-bold text-[13px] text-[#0F172A]'>Nama Dokter</span><span className='text-[11px] text-transparent select-none'>.</span></div>
              <div className='flex-[1.5] px-4 py-4 border-r border-[#E2E8F0] flex flex-col justify-between'><span className='font-jakarta font-bold text-[13px] text-[#0F172A]'>NIK</span><span className='text-[11px] text-transparent select-none'>.</span></div>
              <div className='flex-[1] px-4 py-4 flex flex-col justify-between'><span className='font-jakarta font-bold text-[13px] text-[#0F172A]'>Profesi</span><span className='text-[11px] text-transparent select-none'>.</span></div>
            </div>
            <div className='w-[25%] flex border-r border-[#E2E8F0] shrink-0'>
              {dataExcel.map((col, i) => <div key={i} className={`flex-1 px-4 py-4 flex flex-col justify-start gap-1 ${i !== dataExcel.length - 1 ? 'border-r border-[#E2E8F0]' : ''}`}><span className='font-jakarta font-bold text-[13px] text-[#0F172A] leading-tight'>{col}</span><span className='font-jakarta text-[11px] text-[#94A3B8]'>Nilai dari Excel</span></div>)}
            </div>
            <div className='w-[50%] flex border-r border-[#E2E8F0] shrink-0'>
              {dataManual.map((col, i) => <div key={i} className={`flex-1 px-4 py-4 flex flex-col justify-start gap-1 ${i !== dataManual.length - 1 ? 'border-r border-[#E2E8F0]' : ''}`}><span className='font-jakarta font-bold text-[12px] text-[#BE185D] leading-tight'>{col}</span><span className='font-jakarta text-[10px] text-[#64748B] leading-snug mt-1'>Keterangan</span></div>)}
            </div>
            <div className='w-[10%] bg-[#ECFDF5] flex flex-col justify-start px-4 py-4 gap-1 shrink-0 sticky right-0 z-20 border-l border-[#E2E8F0] shadow-[-4px_0_6px_-2px_rgba(0,0,0,0.05)]'><span className='font-jakarta font-bold text-[13px] text-[#047857]'>Total Remunerasi</span><span className='font-jakarta text-[11px] text-[#64748B]'>Hasil akhir per dokter</span></div>
          </div>

          {dataDokter.map((dokter, index) => {
            const dokterId = dokter.id || dokter.id_pegawai || index;
            const currentForm = form[`dokter_${dokterId}`] || {}

            const rjUmumExcel = parseRp(dokter?.rjUmum?.total)
            const riUmumExcel = parseRp(dokter?.riUmum?.total)
            const rjBpjsExcel = parseRp(dokter?.rjBpjs?.total)
            const riBpjsExcel = parseRp(dokter?.riBpjs?.total)

            const jasaRjUmum = rjUmumExcel * 0.17
            const jasaRiUmum = riUmumExcel * 0.07
            const jasaRjBpjs = rjBpjsExcel * 0.17
            const jasaRiBpjs = riBpjsExcel * 0.07

            const nilaiIgd = num(currentForm.shiftIgd) * 350000;
            const nilaiEracs = num(currentForm.eracs) * 100000;
            const nilaiPatologi = num(currentForm.patologi) * 2000;
            const nilaiXray = num(currentForm.xray) * 8000;
            const nilaiUsg = num(currentForm.usg) * 50000;
            const nilaiEcho = num(currentForm.ekokardiografi) * 75000;
            const nilaiOperasiMata = num(currentForm.operasiMata) * 260000;
            const nilaiPengurangan = num(currentForm.penguranganJasa);

            const inputAnestesi = num(currentForm.anestesi);
            const anestesi15Persen = inputAnestesi * 0.15;
            const nilaiAnestesi = anestesi15Persen * 0.40;

            const inputOperasi = num(currentForm.operasi);
            const nilaiOperasi15Persen = inputOperasi * 0.15;

            const totalManual =
              jasaRjUmum + jasaRiUmum + jasaRjBpjs + jasaRiBpjs +
              nilaiAnestesi + nilaiOperasi15Persen +
              nilaiIgd + nilaiEracs + nilaiPatologi + nilaiXray + nilaiUsg + nilaiEcho + nilaiOperasiMata -
              nilaiPengurangan;

            const backendTotal = (dokter?.total_diterima !== undefined && dokter?.total_diterima !== null && Number(dokter.total_diterima) > 0)
              ? Number(dokter.total_diterima)
              : null;

            const totalAkhir = backendTotal !== null ? backendTotal : totalManual;

            return (
              <div key={dokterId} className='flex bg-white items-stretch border-b border-[#E2E8F0]'>
                <div className='w-[15%] flex border-r border-[#E2E8F0] shrink-0'>
                  <div className='flex-[2] px-4 py-4 border-r border-[#E2E8F0]'><span className='font-bold text-[13px] text-[#0F172A] break-words'>{dokter.nama || dokter.nama_pegawai}</span></div>
                  <div className='flex-[1.5] px-4 py-4 border-r border-[#E2E8F0] flex flex-col'><span className='text-[13px] text-[#475569]'>{dokter.nik}</span><span className='text-[10px] text-[#94A3B8] mt-2'>-</span></div>
                  <div className='flex-[1] px-4 py-4'><span className='text-[13px] text-[#475569] break-words'>{dokter.profesi}</span></div>
                </div>

                <div className='w-[25%] flex border-r border-[#E2E8F0] shrink-0'>
                  {excelKeys.map((key, i) => {
                    const excelData = dokter[key] || { pasien: 0, tarif: 'Rp0', total: 'Rp0' };
                    return (
                      <div key={i} className={`flex-1 px-4 py-4 flex flex-col gap-1 ${i !== excelKeys.length - 1 ? 'border-r border-[#E2E8F0]' : ''}`}>
                        <span className='font-jakarta font-bold text-[13px] text-[#0F172A]'>{excelData.pasien} <span className='text-[10px] text-[#64748B] font-normal'>pasien</span></span>
                        <span className='font-jakarta text-[11px] text-[#475569]'>Total: {excelData.total}</span>

                        {key === 'rjUmum' && <span className='font-jakarta text-[10px] font-semibold text-[#0F766E] mt-1'>Hasil (17%): {formatRp(jasaRjUmum)}</span>}
                        {key === 'riUmum' && <span className='font-jakarta text-[10px] font-semibold text-[#0F766E] mt-1'>Hasil (7%): {formatRp(jasaRiUmum)}</span>}
                        {key === 'rjBpjs' && <span className='font-jakarta text-[10px] font-semibold text-[#0F766E] mt-1'>Hasil (17%): {formatRp(jasaRjBpjs)}</span>}
                        {key === 'riBpjs' && <span className='font-jakarta text-[10px] font-semibold text-[#0F766E] mt-1'>Hasil (7%): {formatRp(jasaRiBpjs)}</span>}
                      </div>
                    )
                  })}
                </div>

                <div className='w-[50%] flex border-r border-[#E2E8F0] shrink-0 bg-[#FFFCFD]'>
                  <div className='flex-1 px-3 py-3 border-r border-[#E2E8F0] flex flex-col gap-2'>
                    <div className='flex flex-col gap-1'><span className='text-[10px] text-[#64748B]'>Jumlah shift</span><Input disabled={isReadOnly || isTerverifikasi} name="shiftIgd" value={currentForm.shiftIgd || ''} onChange={(e) => handleChange(e, dokterId)} placeholder='0' classname='h-[32px] text-[11px] px-2 py-1' /></div>
                    <span className='text-[10px] font-bold text-[#BE185D] mt-2'>Rp350.000 / shift</span><span className='text-[9px] text-[#64748B]'>Persentase: — (tarif tetap)</span><span className='text-[10px] text-[#64748B]'>{currentForm.shiftIgd || 0} × Rp350.000</span>
                    <div className='mt-auto bg-[#F0FDFA] rounded p-2 mt-4'><span className='text-[9px] text-[#047857] block'>Subtotal IGD</span><span className='text-[11px] font-bold text-[#0F766E]'>{formatRp(nilaiIgd)}</span></div>
                  </div>

                  <div className='flex-1 px-3 py-3 border-r border-[#E2E8F0] flex flex-col gap-2'>
                    <div className='flex flex-col gap-1'><span className='text-[10px] text-[#64748B]'>Nominal (Rupiah)</span><Input disabled={isReadOnly || isTerverifikasi} name="anestesi" value={currentForm.anestesi || ''} onChange={(e) => handleChange(e, dokterId)} placeholder='0' classname='h-[32px] text-[11px] px-2 py-1' /></div>
                    <span className='text-[10px] text-[#64748B] mt-1'>Total nilai operator: {formatRp(nilaiOperasi15Persen)}</span>
                    <span className='text-[10px] font-bold text-[#BE185D] mt-1'>Rumus: (15% × 40%) × Jumlah Tindakan</span>
                    <span className='text-[9px] text-[#94A3B8] italic'>
                      Hasil 15%: {formatRp(anestesi15Persen)} × 40% = {formatRp(nilaiAnestesi)}
                    </span>
                    <div className='mt-auto bg-[#F0FDFA] rounded p-2 mt-4'><span className='text-[9px] text-[#047857] block'>Subtotal Anestesi</span><span className='text-[11px] font-bold text-[#0F766E]'>{formatRp(nilaiAnestesi)}</span></div>
                  </div>

                  <div className='flex-1 px-3 py-3 border-r border-[#E2E8F0] flex flex-col gap-2'>
                    <div className='flex flex-col gap-1'><span className='text-[10px] text-[#64748B]'>Nominal tambahan</span><Input disabled={isReadOnly || isTerverifikasi} name="eracs" value={currentForm.eracs || ''} onChange={(e) => handleChange(e, dokterId)} placeholder='0' classname='h-[32px] text-[11px] px-2 py-1' /></div>
                    <span className='text-[10px] font-bold text-[#BE185D] mt-2'>Tarif: Rp100.000</span><span className='text-[9px] text-[#94A3B8] italic mt-1'>100.000 × jumlah eracs</span>
                    <div className='mt-auto bg-[#F0FDFA] rounded p-2 mt-4'><span className='text-[9px] text-[#047857] block'>Subtotal ERACS</span><span className='text-[11px] font-bold text-[#0F766E]'>{formatRp(nilaiEracs)}</span></div>
                  </div>

                  <div className='flex-1 px-3 py-3 border-r border-[#E2E8F0] flex flex-col gap-2'>
                    <div className='flex flex-col gap-1'><span className='text-[10px] text-[#64748B]'>Jumlah pasien</span><Input disabled={isReadOnly || isTerverifikasi} name="xray" value={currentForm.xray || ''} onChange={(e) => handleChange(e, dokterId)} placeholder='0' classname='h-[32px] text-[11px] px-2 py-1' /></div>
                    <span className='text-[10px] font-bold text-[#BE185D] mt-2'>Tarif: Rp8.000 / pasien</span><span className='text-[10px] text-[#64748B] mt-1'>{currentForm.xray || 0} × Rp8.000</span>
                    <div className='mt-auto bg-[#F0FDFA] rounded p-2 mt-4'><span className='text-[9px] text-[#047857] block'>Subtotal X-Ray</span><span className='text-[11px] font-bold text-[#0F766E]'>{formatRp(nilaiXray)}</span></div>
                  </div>

                  <div className='flex-1 px-3 py-3 border-r border-[#E2E8F0] flex flex-col gap-2'>
                    <div className='flex flex-col gap-1'><span className='text-[10px] text-[#64748B]'>Jumlah pasien</span><Input disabled={isReadOnly || isTerverifikasi} name="usg" value={currentForm.usg || ''} onChange={(e) => handleChange(e, dokterId)} placeholder='0' classname='h-[32px] text-[11px] px-2 py-1' /></div>
                    <span className='text-[10px] font-bold text-[#BE185D] mt-2'>Tarif: Rp50.000 / pasien</span><span className='text-[10px] text-[#64748B]'>{currentForm.usg || 0} × Rp50.000</span>
                    <span className='text-[9px] text-[#0F766E] font-semibold mt-1'>Gabungan Radiologi:<br/>{formatRp(nilaiXray)} + {formatRp(nilaiUsg)} = {formatRp(nilaiXray + nilaiUsg)}</span>
                    <div className='mt-auto bg-[#F0FDFA] rounded p-2 mt-4'><span className='text-[9px] text-[#047857] block'>Subtotal USG</span><span className='text-[11px] font-bold text-[#0F766E]'>{formatRp(nilaiUsg)}</span></div>
                  </div>

                  <div className='flex-1 px-3 py-3 border-r border-[#E2E8F0] flex flex-col gap-2'>
                    <div className='flex flex-col gap-1'><span className='text-[10px] text-[#64748B]'>Jumlah tindakan</span><Input disabled={isReadOnly || isTerverifikasi} name="patologi" value={currentForm.patologi || ''} onChange={(e) => handleChange(e, dokterId)} placeholder='0' classname='h-[32px] text-[11px] px-2 py-1' /></div>
                    <span className='text-[10px] font-bold text-[#BE185D] mt-2'>Tarif: Rp2.000 / tindakan</span><span className='text-[10px] text-[#64748B]'>{currentForm.patologi || 0} × Rp2.000</span>
                    <div className='mt-auto bg-[#F0FDFA] rounded p-2 mt-4'><span className='text-[9px] text-[#047857] block'>Subtotal Patologi</span><span className='text-[11px] font-bold text-[#0F766E]'>{formatRp(nilaiPatologi)}</span></div>
                  </div>

                  <div className='flex-1 px-3 py-3 border-r border-[#E2E8F0] flex flex-col gap-2'>
                    <div className='flex flex-col gap-1'><span className='text-[10px] text-[#64748B]'>Jumlah pasien</span><Input disabled={isReadOnly || isTerverifikasi} name="ekokardiografi" value={currentForm.ekokardiografi || ''} onChange={(e) => handleChange(e, dokterId)} placeholder='0' classname='h-[32px] text-[11px] px-2 py-1' /></div>
                    <span className='text-[10px] font-bold text-[#BE185D] mt-2'>Tarif: Rp75.000 / pasien</span><span className='text-[10px] text-[#64748B]'>{currentForm.ekokardiografi || 0} × Rp75.000</span>
                    <div className='mt-auto bg-[#F0FDFA] rounded p-2 mt-4'><span className='text-[9px] text-[#047857] block'>Subtotal Ekokardiografi</span><span className='text-[11px] font-bold text-[#0F766E]'>{formatRp(nilaiEcho)}</span></div>
                  </div>

                  <div className='flex-1 px-3 py-3 border-r border-[#E2E8F0] flex flex-col gap-2'>
                    <div className='flex flex-col gap-1'><span className='text-[10px] text-[#64748B]'>Nominal tambahan</span><Input disabled={isReadOnly || isTerverifikasi} name="operasiMata" value={currentForm.operasiMata || ''} onChange={(e) => handleChange(e, dokterId)} placeholder='0' classname='h-[32px] text-[11px] px-2 py-1' /></div>
                    <span className='text-[10px] font-bold text-[#BE185D] mt-2'>Tarif: Rp260.000</span><span className='text-[9px] text-[#94A3B8] italic mt-1'>jumlah operator × 260.000</span>
                    <div className='mt-auto bg-[#F0FDFA] rounded p-2 mt-4'><span className='text-[9px] text-[#047857] block'>Subtotal Operasi Mata</span><span className='text-[11px] font-bold text-[#0F766E]'>{formatRp(nilaiOperasiMata)}</span></div>
                  </div>

                  <div className='flex-1 px-3 py-3 border-r border-[#E2E8F0] flex flex-col gap-2'>
                    <div className='flex flex-col gap-1'><span className='text-[10px] text-[#64748B]'>Nominal (Rupiah)</span><Input disabled={isReadOnly || isTerverifikasi} name="operasi" value={currentForm.operasi || ''} onChange={(e) => handleChange(e, dokterId)} placeholder='0' classname='h-[32px] text-[11px] px-2 py-1' /></div>
                    <span className='text-[10px] font-bold text-[#BE185D] mt-2'>Dikalikan 15%</span>
                    <span className='text-[9px] text-[#94A3B8] italic mt-1'>Nominal × 15%</span>
                    <div className='mt-auto bg-[#F0FDFA] rounded p-2 mt-4'><span className='text-[9px] text-[#047857] block'>Subtotal Operasi (15%)</span><span className='text-[11px] font-bold text-[#0F766E]'>{formatRp(nilaiOperasi15Persen)}</span></div>
                  </div>

                  <div className='flex-1 px-3 py-3 flex flex-col gap-2'>
                    <div className='flex flex-col gap-1'><span className='text-[10px] text-[#64748B]'>Nominal pengurangan</span><Input disabled={isReadOnly || isTerverifikasi} name="penguranganJasa" value={currentForm.penguranganJasa || ''} onChange={(e) => handleChange(e, dokterId)} placeholder='0' classname='h-[32px] text-[11px] px-2 py-1' /></div>
                    <span className='text-[9px] text-[#94A3B8] italic mt-1'>Nominal pengurangan jasa</span>
                    <div className='mt-auto bg-[#F0FDFA] rounded p-2 mt-4'><span className='text-[9px] text-[#047857] block'>Subtotal Pengurangan</span><span className='text-[11px] font-bold text-[#0F766E]'>{formatRp(nilaiPengurangan)}</span></div>
                  </div>
                </div>
                <div className='w-[10%] bg-[#ECFDF5] flex flex-col justify-start px-4 py-4 gap-2 shrink-0 sticky right-0 z-20 border-l border-[#E2E8F0] shadow-[-4px_0_6px_-2px_rgba(0,0,0,0.05)]'>
                  <span className='font-jakarta font-bold text-[15px] text-[#047857]'>{formatRp(totalAkhir)}</span>
                  <span className='font-jakarta text-[10px] text-[#64748B]'>Total Remunerasi</span>
                </div>
              </div>
            )
          })}
        </div>
      </div>

      {showActionButtons && tampilkanSubmitActions && (
        <div className='flex flex-col sm:flex-row sm:items-center justify-end mt-4 sm:mt-5 gap-2.5 sm:gap-3 min-w-0'>
          {isTerverifikasi && (
            <Button
              namaBtn='Terverifikasi'
              bg='!bg-[#CBD5E1]'
              classname='!border !border-[#CBD5E1] cursor-not-allowed pointer-events-none w-full sm:w-auto'
              textColor='!text-[#64748B]'
              icon='akar-icons:check'
              disabled
            />
          )}

          {!isTerverifikasi && isMenungguVerifikasi && isKetua && (
            <div className='grid grid-cols-2 sm:flex items-center gap-2.5 sm:gap-3 w-full sm:w-auto'>
              <Button
                namaBtn='Reset'
                icon='carbon:reset'
                bg='bg-white'
                classname='border border-[#0F766E] w-full sm:w-auto'
                textColor='text-[#0F766E]'
                onClick={onReset}
                disabled={isActionLoading}
              />
              <Button
                namaBtn={isActionLoading ? 'Memproses...' : 'Verifikasi'}
                bg='bg-[#16B5A8]'
                classname='border border-[#16B5A8] w-full sm:w-auto'
                textColor='text-white'
                icon='akar-icons:check'
                onClick={onVerifikasi}
                disabled={isActionLoading}
              />
            </div>
          )}

          {!isTerverifikasi && !isMenungguVerifikasi && (
            <div className='grid grid-cols-2 sm:flex items-center gap-2.5 sm:gap-3 w-full sm:w-auto'>
              <Button
                namaBtn='Reset'
                icon='carbon:reset'
                bg='bg-white'
                classname='border border-[#0F766E] w-full sm:w-auto'
                textColor='text-[#0F766E]'
                onClick={onReset}
                disabled={isActionLoading}
              />
              <Button
                namaBtn={isActionLoading ? 'Memproses...' : (isSuperAdmin ? 'Ajukan Verifikasi' : 'Verifikasi')}
                bg='bg-[#16B5A8]'
                classname='border border-[#16B5A8] w-full sm:w-auto'
                textColor='text-white'
                icon={isSuperAdmin ? 'akar-icons:send' : 'akar-icons:check'}
                onClick={onVerifikasi}
                disabled={isActionLoading}
              />
            </div>
          )}
        </div>
      )}
    </div>
  )
}
export default CardInputManual