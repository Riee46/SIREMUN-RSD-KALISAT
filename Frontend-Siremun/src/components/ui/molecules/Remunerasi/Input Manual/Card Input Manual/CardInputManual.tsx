import React from 'react'
import Input from '../../../../atoms/Input'
import Button from '../../../../atoms/Button'

interface CardInputManualProps {
  onCancel?: () => void;
  onCalculate?: () => void;
  form: any; handleChange: (e: React.ChangeEvent<HTMLInputElement | HTMLSelectElement>, dokterId: number) => void;
  isReadOnly?: boolean;
  dataDokter: any[];
}

const CardInputManual = ({ onCancel, onCalculate, form, handleChange, isReadOnly = false, dataDokter }: CardInputManualProps) => {
  const formatRp = (angka: number) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(angka)
  const num = (val: string) => Number(val || 0)

  const dataExcel = ['RJ Umum', 'RI Umum', 'RI BPJS', 'RJ BPJS', 'Raber ICU', 'Raber']
  const dataManual = ['IGD', 'Anestesi', 'ERACS', 'Radiologi X-Ray', 'Radiologi USG', 'Patologi Klinik', 'Ekokardiografi', 'Operasi Mata', 'Jasa Kepantasan', 'Penyesuaian Remunerasi', 'Pengurangan Jasa Pelayanan']

  return (
    <div className='mb-10'>
      {!isReadOnly && (
        <div className='flex justify-between mt-5'>
          <Button namaBtn='Kembali' icon='akar-icons:arrow-left' classname='!w-auto px-6 border' bg='bg-white' textColor='text-[#0F766E]' type='button' onClick={onCancel} />
          <Button namaBtn='Hitung Remunerasi' icon='andrsrxn:calculator' bg='bg-white' textColor='text-[#0F766E]' classname='border !w-auto px-6' type='button' onClick={onCalculate} />
        </div>
      )}
      {isReadOnly && (
        <div className='flex justify-start mt-5'>
          <Button namaBtn='Kembali' icon='akar-icons:arrow-left' classname='!w-auto px-6 border' bg='bg-white' textColor='text-[#0F766E]' type='button' onClick={onCancel} />
        </div>
      )}
      <div className='w-full overflow-x-auto bg-white rounded-t-xl border border-[#E2E8F0] mt-5'>
        <div className='min-w-[2700px] relative'>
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
          {dataDokter.map((dokter) => {
            const currentForm = form[`dokter_${dokter.id}`] || {}
            const subtotals = { igd: num(currentForm.shiftIgd) * 350000, anestesi: 1000000 * 0.4, eracs: num(currentForm.eracs), xray: num(currentForm.xray) * 8000, usg: num(currentForm.usg) * 50000, patologi: num(currentForm.patologi) * 2000, ekokardiografi: num(currentForm.ekokardiografi) * 75000, operasiMata: num(currentForm.operasiMata), selisihKepantasan: Math.max(0, num(currentForm.minProfesi) - num(currentForm.jasaAwal)), penyesuaian: num(currentForm.penyesuaianNominal), pengurangan: num(currentForm.penguranganJasa) }

            const totalAkhir = subtotals.igd + subtotals.anestesi + subtotals.eracs + subtotals.xray + subtotals.usg + subtotals.patologi + subtotals.ekokardiografi + subtotals.operasiMata + subtotals.selisihKepantasan + subtotals.penyesuaian - subtotals.pengurangan

            return (
              <div key={dokter.id} className='flex bg-white items-stretch border-b border-[#E2E8F0]'>
                <div className='w-[15%] flex border-r border-[#E2E8F0] shrink-0'>
                  <div className='flex-[2] px-4 py-4 border-r border-[#E2E8F0]'><span className='font-bold text-[13px] text-[#0F172A]'>{dokter.nama}</span></div>
                  <div className='flex-[1.5] px-4 py-4 border-r border-[#E2E8F0] flex flex-col'><span className='text-[13px] text-[#475569]'>{dokter.nik}</span><span className='text-[10px] text-[#94A3B8] mt-2'>Belum tersedia</span></div>
                  <div className='flex-[1] px-4 py-4'><span className='text-[13px] text-[#475569]'>{dokter.profesi}</span></div>
                </div>
                <div className='w-[25%] flex border-r border-[#E2E8F0] shrink-0'>
                  {[1, 2, 3, 4, 5, 6].map((_, i) => <div key={i} className={`flex-1 px-4 py-4 flex flex-col gap-1 ${i !== dataExcel.length - 1 ? 'border-r border-[#E2E8F0]' : ''}`}><span className='font-jakarta font-bold text-[13px] text-[#0F172A]'>—</span><span className='font-jakarta text-[10px] text-[#94A3B8] leading-tight'>Excel belum tersedia</span></div>)}
                </div>
                <div className='w-[50%] flex border-r border-[#E2E8F0] shrink-0 bg-[#FFFCFD]'>
                  <div className='flex-1 px-3 py-3 border-r border-[#E2E8F0] flex flex-col gap-2'>
                    <div className='flex flex-col gap-1'><span className='text-[10px] text-[#64748B]'>Jumlah shift</span><Input disabled={isReadOnly} name="shiftIgd" value={currentForm.shiftIgd || ''} onChange={(e) => handleChange(e, dokter.id)} placeholder='0' classname='h-[32px] text-[11px] px-2 py-1' /></div>
                    <div className='flex flex-col gap-1'><span className='text-[10px] text-[#64748B]'>Kondisi jaga</span><select disabled={isReadOnly} name="kondisiJaga" value={currentForm.kondisiJaga || ''} onChange={(e) => handleChange(e, dokter.id)} className='border border-[#E2E8F0] rounded px-2 py-1 text-[11px] w-full bg-white h-[32px]'><option>Ada internship</option></select></div>
                    <span className='text-[10px] font-bold text-[#BE185D] mt-2'>Rp350.000 / shift</span><span className='text-[9px] text-[#64748B]'>Persentase: — (tarif tetap)</span><span className='text-[10px] text-[#64748B]'>{currentForm.shiftIgd} × Rp350.000</span>
                    <div className='mt-auto bg-[#F0FDFA] rounded p-2 mt-4'><span className='text-[9px] text-[#047857] block'>Subtotal IGD</span><span className='text-[11px] font-bold text-[#0F766E]'>{formatRp(subtotals.igd)}</span></div>
                  </div>
                  <div className='flex-1 px-3 py-3 border-r border-[#E2E8F0] flex flex-col gap-2'>
                    <div className='flex flex-col gap-1'><span className='text-[10px] text-[#64748B]'>Jumlah tindakan (rincian)</span><Input disabled={isReadOnly} name="anestesi" value={currentForm.anestesi || ''} onChange={(e) => handleChange(e, dokter.id)} placeholder='0' classname='h-[32px] text-[11px] px-2 py-1' /></div>
                    <span className='text-[10px] text-[#64748B] mt-1'>Total nilai operator: Rp1.000.000</span><span className='text-[10px] font-bold text-[#BE185D] mt-2'>Persentase tetap: 40%</span><span className='text-[10px] text-[#64748B]'>Rp1.000.000 × 40%</span><span className='text-[9px] text-[#94A3B8] italic'>Jumlah tidak diakumkan lagi</span>
                    <div className='mt-auto bg-[#F0FDFA] rounded p-2 mt-4'><span className='text-[9px] text-[#047857] block'>Subtotal Anestesi</span><span className='text-[11px] font-bold text-[#0F766E]'>{formatRp(subtotals.anestesi)}</span></div>
                  </div>
                  <div className='flex-1 px-3 py-3 border-r border-[#E2E8F0] flex flex-col gap-2'>
                    <div className='flex flex-col gap-1'><span className='text-[10px] text-[#64748B]'>Nominal tambahan</span><Input disabled={isReadOnly} name="eracs" value={currentForm.eracs || ''} onChange={(e) => handleChange(e, dokter.id)} placeholder='0' classname='h-[32px] text-[11px] px-2 py-1' /></div>
                    <span className='text-[10px] font-bold text-[#BE185D] mt-2'>Tarif tambahan: Rp100.000</span><span className='text-[9px] text-[#94A3B8] italic'>Tidak diakumkan per pasien. 0 = contoh tidak ada tindakan.</span>
                    <div className='mt-auto bg-[#F0FDFA] rounded p-2 mt-4'><span className='text-[9px] text-[#047857] block'>Subtotal ERACS</span><span className='text-[11px] font-bold text-[#0F766E]'>{formatRp(subtotals.eracs)}</span></div>
                  </div>
                  <div className='flex-1 px-3 py-3 border-r border-[#E2E8F0] flex flex-col gap-2'>
                    <div className='flex flex-col gap-1'><span className='text-[10px] text-[#64748B]'>Jumlah pasien</span><Input disabled={isReadOnly} name="xray" value={currentForm.xray || ''} onChange={(e) => handleChange(e, dokter.id)} placeholder='0' classname='h-[32px] text-[11px] px-2 py-1' /></div>
                    <span className='text-[10px] font-bold text-[#BE185D] mt-2'>Tarif: Rp8.000 / pasien</span><span className='text-[9px] text-[#64748B]'>Persentase: — (tarif tetap)</span><span className='text-[10px] text-[#64748B] mt-1'>{currentForm.xray} × Rp8.000</span>
                    <div className='mt-auto bg-[#F0FDFA] rounded p-2 mt-4'><span className='text-[9px] text-[#047857] block'>Subtotal X-Ray</span><span className='text-[11px] font-bold text-[#0F766E]'>{formatRp(subtotals.xray)}</span></div>
                  </div>
                  <div className='flex-1 px-3 py-3 border-r border-[#E2E8F0] flex flex-col gap-2'>
                    <div className='flex flex-col gap-1'><span className='text-[10px] text-[#64748B]'>Jumlah pasien</span><Input disabled={isReadOnly} name="usg" value={currentForm.usg || ''} onChange={(e) => handleChange(e, dokter.id)} placeholder='0' classname='h-[32px] text-[11px] px-2 py-1' /></div>
                    <span className='text-[10px] font-bold text-[#BE185D] mt-2'>Tarif: Rp50.000 / pasien</span><span className='text-[10px] text-[#64748B]'>{currentForm.usg} × Rp50.000</span><span className='text-[9px] text-[#0F766E] font-semibold mt-1'>Gabungan Radiologi:<br/>{formatRp(subtotals.xray)} + {formatRp(subtotals.usg)} = {formatRp(subtotals.xray + subtotals.usg)}. X-Ray + USG: bukan tambahan baru.</span>
                    <div className='mt-auto bg-[#F0FDFA] rounded p-2 mt-4'><span className='text-[9px] text-[#047857] block'>Subtotal USG</span><span className='text-[11px] font-bold text-[#0F766E]'>{formatRp(subtotals.usg)}</span></div>
                  </div>
                  <div className='flex-1 px-3 py-3 border-r border-[#E2E8F0] flex flex-col gap-2'>
                    <div className='flex flex-col gap-1'><span className='text-[10px] text-[#64748B]'>Jumlah tindakan</span><Input disabled={isReadOnly} name="patologi" value={currentForm.patologi || ''} onChange={(e) => handleChange(e, dokter.id)} placeholder='0' classname='h-[32px] text-[11px] px-2 py-1' /></div>
                    <span className='text-[10px] font-bold text-[#BE185D] mt-2'>Tarif: Rp2.000 / tindakan</span><span className='text-[10px] text-[#64748B]'>{currentForm.patologi} × Rp2.000</span>
                    <div className='mt-auto bg-[#F0FDFA] rounded p-2 mt-4'><span className='text-[9px] text-[#047857] block'>Subtotal Patologi</span><span className='text-[11px] font-bold text-[#0F766E]'>{formatRp(subtotals.patologi)}</span></div>
                  </div>
                  <div className='flex-1 px-3 py-3 border-r border-[#E2E8F0] flex flex-col gap-2'>
                    <div className='flex flex-col gap-1'><span className='text-[10px] text-[#64748B]'>Jumlah pasien</span><Input disabled={isReadOnly} name="ekokardiografi" value={currentForm.ekokardiografi || ''} onChange={(e) => handleChange(e, dokter.id)} placeholder='0' classname='h-[32px] text-[11px] px-2 py-1' /></div>
                    <span className='text-[10px] font-bold text-[#BE185D] mt-2'>Tarif: Rp75.000 / pasien</span><span className='text-[10px] text-[#64748B]'>{currentForm.ekokardiografi} × Rp75.000</span>
                    <div className='mt-auto bg-[#F0FDFA] rounded p-2 mt-4'><span className='text-[9px] text-[#047857] block'>Subtotal Ekokardiografi</span><span className='text-[11px] font-bold text-[#0F766E]'>{formatRp(subtotals.ekokardiografi)}</span></div>
                  </div>
                  <div className='flex-1 px-3 py-3 border-r border-[#E2E8F0] flex flex-col gap-2'>
                    <div className='flex flex-col gap-1'><span className='text-[10px] text-[#64748B]'>Nominal tambahan</span><Input disabled={isReadOnly} name="operasiMata" value={currentForm.operasiMata || ''} onChange={(e) => handleChange(e, dokter.id)} placeholder='0' classname='h-[32px] text-[11px] px-2 py-1' /></div>
                    <span className='text-[10px] font-bold text-[#BE185D] mt-2'>Tarif tambahan: Rp260.000</span><span className='text-[9px] text-[#94A3B8] italic mt-1'>Tidak diakumkan per pasien. 0 = contoh tidak ada tindakan.</span>
                    <div className='mt-auto bg-[#F0FDFA] rounded p-2 mt-4'><span className='text-[9px] text-[#047857] block'>Subtotal Operasi Mata</span><span className='text-[11px] font-bold text-[#0F766E]'>{formatRp(subtotals.operasiMata)}</span></div>
                  </div>
                  <div className='flex-1 px-3 py-3 border-r border-[#E2E8F0] flex flex-col gap-2'>
                    <div className='flex flex-col gap-1'><span className='text-[10px] text-[#64748B]'>Jasa awal (simulasi)</span><Input disabled={isReadOnly} name="jasaAwal" value={currentForm.jasaAwal || ''} onChange={(e) => handleChange(e, dokter.id)} placeholder='0' classname='h-[32px] text-[11px] px-2 py-1' /></div>
                    <div className='flex flex-col gap-1'><span className='text-[10px] text-[#64748B]'>Minimum profesi</span><Input disabled={isReadOnly} name="minProfesi" value={currentForm.minProfesi || ''} onChange={(e) => handleChange(e, dokter.id)} placeholder='0' classname='h-[32px] text-[11px] px-2 py-1' /></div>
                    <span className='text-[10px] text-[#64748B] mt-1'>Jumlah / persentase: tidak berlaku</span><span className='text-[10px] text-[#64748B]'>Selisih = {formatRp(num(currentForm.minProfesi))} - {formatRp(num(currentForm.jasaAwal))}</span><span className='text-[9px] text-[#94A3B8] italic'>Tambahan = maks(0, minimum - jasa awal). Minimum tidak ditambahkan penuh.</span>
                    <div className='mt-auto bg-[#F0FDFA] rounded p-2 mt-4'><span className='text-[9px] text-[#047857] block'>Subtotal selisih kepantasan</span><span className='text-[11px] font-bold text-[#0F766E]'>{formatRp(subtotals.selisihKepantasan)}</span><span className='text-[9px] text-[#047857] mt-1 block'>Nilai akhir: {formatRp(Math.max(num(currentForm.minProfesi), num(currentForm.jasaAwal)))}</span></div>
                  </div>
                  <div className='flex-1 px-3 py-3 border-r border-[#E2E8F0] flex flex-col gap-2'>
                    <div className='flex flex-col gap-1'><span className='text-[10px] text-[#64748B]'>Nominal penyesuaian</span><Input disabled={isReadOnly} name="penyesuaianNominal" value={currentForm.penyesuaianNominal || ''} onChange={(e) => handleChange(e, dokter.id)} placeholder='0' classname='h-[32px] text-[11px] px-2 py-1' /></div>
                    <div className='flex flex-col gap-1'><span className='text-[10px] text-[#64748B]'>Alasan penyesuaian</span><Input disabled={isReadOnly} name="penyesuaianAlasan" value={currentForm.penyesuaianAlasan || ''} onChange={(e) => handleChange(e, dokter.id)} placeholder='Perlu dikonfirmasi' classname='h-[32px] text-[11px] px-2 py-1' /></div>
                    <span className='text-[9px] text-[#94A3B8] italic mt-1'>Input khusus saat status periode ditetapkan.</span>
                    <div className='mt-auto bg-[#F0FDFA] rounded p-2 mt-4'><span className='text-[9px] text-[#047857] block'>Subtotal Penyesuaian</span><span className='text-[11px] font-bold text-[#0F766E]'>{formatRp(subtotals.penyesuaian)}</span></div>
                  </div>
                  <div className='flex-1 px-3 py-3 flex flex-col gap-2'>
                    <div className='flex flex-col gap-1'><span className='text-[10px] text-[#64748B]'>Nominal pengurangan</span><Input disabled={isReadOnly} name="penguranganJasa" value={currentForm.penguranganJasa || ''} onChange={(e) => handleChange(e, dokter.id)} placeholder='0' classname='h-[32px] text-[11px] px-2 py-1' /></div>
                    <span className='text-[9px] text-[#94A3B8] italic mt-1'>Nominal pengurangan jasa yang digantikan dokter lain</span>
                    <div className='mt-auto bg-[#F0FDFA] rounded p-2 mt-4'><span className='text-[9px] text-[#047857] block'>Subtotal Pengurangan</span><span className='text-[11px] font-bold text-[#0F766E]'>{formatRp(subtotals.pengurangan)}</span></div>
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
    </div>
  )
}
export default CardInputManual