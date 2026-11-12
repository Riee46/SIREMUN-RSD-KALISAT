import React, { useState, useEffect } from 'react'
import { useParams, useNavigate } from 'react-router-dom'
import Navbar from '../../ui/molecules/Navbar/Navbar'
import Label from '../../ui/atoms/Label'
import CardStatusRemun from '../../ui/molecules/Remunerasi/Card Remunisasi/CardStatusRemun'
import { useAuth } from '../../../contexts/AuthContext'
import UploadExcel from '../../ui/organisms/Upload Excel/UploadExcel'
import RemunerasiStep from '../../ui/molecules/Remunerasi/Preview Import/Step Remunerasi/RemunerasiStep'
import SumberImportCard from '../../ui/molecules/Remunerasi/Preview Import/Sumber Import/SumberImportCard'
import CardDataImport from '../../ui/molecules/Remunerasi/Preview Import/Data Import/CardDataImport'
import CardInputManual from '../../ui/molecules/Remunerasi/Input Manual/Card Input Manual/CardInputManual'
import Verifikasi from '../../ui/molecules/Remunerasi/Verifikasi/Verifikasi'
import DetailVerifikasi from '../../ui/molecules/Remunerasi/Verifikasi/DetailVerifikasi'
import CardResetRemun from '../../ui/molecules/Remunerasi/Verifikasi/CardResetRemun'
import { Icon } from '@iconify/react'
import PerubahanPengajuan from '../../ui/molecules/Remunerasi/Card Perubahan Pengajuan/PerubahanPengajuan'
import RiwayatPerubahanRemunerasi from '../../ui/molecules/Remunerasi/Card Perubahan Pengajuan/RiwayatPerubahanRemunerasi'
import { DataRemunerasi } from '../../../services/RemunerasiService'

const Remunerasi = () => {
  const { user } = useAuth()
  const navigate = useNavigate()
  const { step: urlStep } = useParams()

  const stepMap: any = { 'upload': 1, 'preview': 2, 'input-manual': 3, 'validasi': 4, 'verifikasi': 5, 'detail': 6, 'reset': 7, 'Perubahan-Pengajuan': 8, 'Riwayat-Perubahan' : 9 }
  const urlPaths: any = { 1: 'upload', 2: 'preview', 3: 'input-manual', 4: 'validasi', 5: 'verifikasi', 6: 'detail', 7: 'reset', 8: 'Perubahan-Pengajuan', 9: 'Riwayat-Perubahan' }

  const defaultStep = user?.role === 'super_admin' ? 1 : (user?.role === 'ketua_remunerasi' ? 8 : 2)
  const initialStep = urlStep ? (stepMap[urlStep] || defaultStep) : defaultStep

  const [step, setStep] = useState(initialStep)
  const [importedFiles, setImportedFiles] = useState<File[]>([])
  const [selectedDokterId, setSelectedDokterId] = useState<number | null>(null)
  const [errorMsg, setErrorMsg] = useState('')
  const [selectedDokterData, setSelectedDokterData] = useState<any>(null)
  const [filterStatus, setFilterStatus] = useState(user?.role === 'ketua_remunerasi' ? 'menunggu_verifikasi' : 'Semua')

  const [ringkasan, setRingkasan] = useState<any>(null)

  useEffect(() => {
    if (!urlStep) {
      navigate(`/Remunerasi/${urlPaths[step]}`, { replace: true })
    } else if (stepMap[urlStep] && stepMap[urlStep] !== step) {
      setStep(stepMap[urlStep])
    }
  }, [urlStep, navigate, step])

  useEffect(() => {
    const fetchRingkasan = async () => {
      try {
        const result = await DataRemunerasi.getAllRemunerasi()
        setRingkasan(result.ringkasan_status)
      } catch (error) {
        console.error("Gagal mengambil ringkasan status", error)
      }
    }
    fetchRingkasan()
  }, [])

  const changeStep = (newStep: number) => {
    setStep(newStep)
    navigate(`/Remunerasi/${urlPaths[newStep]}`)
  }

  const handleDetailPerubahan = (dataDokter: any) => {
    setSelectedDokterData(dataDokter)
    changeStep(9)
  }

  const dummyDokter = [
    { id: 1, nama: 'dr. Andi Pratama', nik: '32•••••••••0001', profesi: 'Dokter Umum', status: 'Terverifikasi', rjUmum: { pasien: 15, tarif: 'Rp20.000', total: 'Rp300.000' }, riUmum: { pasien: 8, tarif: 'Rp25.000', total: 'Rp200.000' }, riBpjs: { pasien: 12, tarif: 'Rp18.000', total: 'Rp216.000' }, rjBpjs: { pasien: 20, tarif: 'Rp15.000', total: 'Rp300.000' }, raberIcu: { pasien: 5, tarif: 'Rp75.000', total: 'Rp375.000' }, raber: { pasien: 7, tarif: 'Rp50.000', total: 'Rp350.000' } }
  ]

  const initialForm = dummyDokter.reduce((acc, dokter) => {
    acc[`dokter_${dokter.id}`] = { shiftIgd: '0', kondisiJaga: 'Ada internship', anestesi: '0', eracs: '0', xray: '0', usg: '0', patologi: '0', ekokardiografi: '0', operasiMata: '0', jasaAwal: '0', minProfesi: '0', penyesuaianNominal: '0', penyesuaianAlasan: '', penguranganJasa: '0' }
    return acc
  }, {} as any)

  const [formManual, setFormManual] = useState<any>(initialForm)

  const handleFormChange = (e: React.ChangeEvent<HTMLInputElement | HTMLSelectElement>, dokterId: number) => {
    const { name, value } = e.target
    
    // Validasi: hanya izinkan angka (0-9) dan kosong
    if (name !== 'penyesuaianAlasan' && value !== '' && !/^\d*$/.test(value)) {
      return
    }

    setFormManual((prev: any) => ({ ...prev, [`dokter_${dokterId}`]: { ...prev[`dokter_${dokterId}`], [name]: value } }))
    setErrorMsg('')
  }

  const handleImportSuccess = (files: File[]) => { setImportedFiles(files); changeStep(2) }

  const handleDetailClick = (id: number) => {
    setSelectedDokterId(id)
    changeStep(6)
  }

  const handleCalculate = () => {
    // Validasi dihapus karena 0 dan kosong diperbolehkan
    setErrorMsg('')
    changeStep(4)
  }

  const stepsArray = user?.role === 'super_admin' 
    ? ['Upload Excel', 'Preview Import', 'Input Manual', 'Validasi Data', 'Verifikasi'] 
    : ['Preview Import', 'Input Manual', 'Validasi Data', 'Verifikasi']

  const currentStep = user?.role === 'super_admin' ? step : step - 1

  const pageInfo = [
    { title: 'Data Remunerasi', desc: 'Kelola data remunerasi berdasarkan status pengajuan dan verifikasi.' },
    { title: 'Preview Data Import', desc: 'Tinjau nama dokter, NIK, profesi, kategori sheet, jumlah tindakan, tarif, dan total harga dari sumber Excel.' },
    { title: 'Input Manual & Preview Hasil', desc: 'Input manual untuk seluruh dokter dalam satu tabel. Identitas dan data import dibaca dari sumber yang sama; input manual diisi langsung di sel tabel.' },
    { title: 'Validasi Data Tidak Valid', desc: 'Perbaiki input yang belum lengkap. Data import dan rincian manual tetap dipertahankan.' },
    { title: 'Perhitungan Berhasil & Perlu Verifikasi', desc: 'Contoh tampilan setelah perhitungan: tinjau hasil per dokter dalam satu baris, lalu periksa daftar tenaga medis untuk verifikasi.' },
    { title: 'Detail Verifikasi', desc: 'Tinjau detail perhitungan remunerasi dokter dalam mode baca-saja (read-only).' },
    { title: 'Reset Remunerasi' },
    { title: 'Perubahan Pengajuan', desc:'Daftar pengajuan yang memerlukan perubahan.' },
    { title: 'Riwayat Perubahan Remunerasi', desc:'Daftar log perubahan dan penyesuaian nominal remunerasi untuk tenaga medis terpilih.'}
  ]

  const currentInfo = pageInfo[step - 1] || pageInfo[0]

  return (
    <div className='mx-7'>
      <Navbar />
      <div className='mt-5'>
        <div><Label namaLabel={currentInfo.title} classname='font-jakarta font-extrabold text-[30px] text-[#0F172A]' /><Label namaLabel={currentInfo.desc} classname='font-jakarta text-[14px] text-[#64748B]' /></div>
        
        {step !== 9 && (
          <div className='bg-[#F8FAFC] border border-[#E2E8F0] rounded-lg mt-10'>
            <div className=''>
              <div className='flex gap-3 m-2 p cursor-pointer'>
                {user?.role !== 'ketua_remunerasi' && (
                  <CardStatusRemun namaCard='Belum Diajukan' dataCard={ringkasan?.belum_diajukan ?? 0} warnaBg='bg-[#16B5A8]' warnaText='text-white' border='border-[#16B5A8]' isActive={step === 8 && filterStatus === 'belum_diajukan'} onClick={() => { setFilterStatus('belum_diajukan'); changeStep(8) }} />
                )}
                
                <CardStatusRemun namaCard='Menunggu Verifikasi' dataCard={ringkasan?.menunggu_verifikasi ?? 0} warnaBg='bg-[#EFF6FF]' warnaText='text-[#1D4ED8]' border='border-[#BFDBFE]' onClick={() => { setFilterStatus('menunggu_verifikasi'); changeStep(8) }} isActive={step === 8 && filterStatus === 'menunggu_verifikasi'} />
                
                <CardStatusRemun namaCard='Terverifikasi' dataCard={ringkasan?.terverifikasi ?? 0} warnaBg='bg-[#ECFDF5]' warnaText='text-[#047857]' border='border-[#A7F3D0]' onClick={() => { setFilterStatus('terverifikasi'); changeStep(8) }} isActive={step === 8 && filterStatus === 'terverifikasi'} />
                
                <CardStatusRemun namaCard='Riwayat Perubahan' dataCard={ringkasan?.perubahan_pengajuan ?? 0} warnaBg='bg-[#FCE7F3]' warnaText='text-[#9D356B]' border='border-[#FDE68A]' onClick={() => { setFilterStatus('Semua'); changeStep(8) }} isActive={step === 8 && filterStatus === 'Semua'} hideLabel={true} />
              </div>
            </div>
          </div>
        )}

        {step === 1 && (
          <div className='mt-5'>
            <RemunerasiStep currentStep={currentStep} steps={stepsArray} />
            <UploadExcel onImportSuccess={handleImportSuccess} />
          </div>
        )}

        {step === 2 && (
          <div className='mt-5'>
            <RemunerasiStep currentStep={currentStep} steps={stepsArray} />
            <div><SumberImportCard files={importedFiles} /></div>
            <div><CardDataImport dataDokter={dummyDokter} onCancel={() => changeStep(1)} onCalculate={() => changeStep(3)} /></div>
          </div>
        )}

        {step === 3 && (
          <div className='mt-5'>
            <RemunerasiStep currentStep={currentStep} steps={stepsArray} />
            <CardInputManual form={formManual} handleChange={handleFormChange} dataDokter={dummyDokter} onCancel={() => changeStep(2)} onCalculate={handleCalculate} />
          </div>
        )}

        {step === 4 && (
          <div className='mt-5'>
            <RemunerasiStep currentStep={currentStep} steps={stepsArray} />
            {errorMsg && (
              <div className='mb-5 flex items-center gap-3 bg-[#FEF2F2] border border-[#FECACA] text-[#DC2626] px-4 py-3 rounded-lg mt-5'>
                <Icon icon={'mdi:alert-circle-outline'} className='text-xl' />
                <span className='text-[13px] font-medium'>{errorMsg}</span>
              </div>
            )}
            <CardInputManual form={formManual} handleChange={handleFormChange} dataDokter={dummyDokter} onCancel={() => changeStep(3)} onCalculate={() => changeStep(5)} isReadOnly={!!errorMsg} />
          </div>
        )}

        {step === 5 && (
          <div className='mt-5'>
            <RemunerasiStep currentStep={currentStep} steps={stepsArray} />
            <Verifikasi dataDokter={dummyDokter} onCancel={() => changeStep(4)} onClick={handleDetailClick} onRemunerasi={() => changeStep(1)}/>
          </div>
        )}

        {step === 6 && (
          <div className='mt-5'>
            <RemunerasiStep currentStep={currentStep} steps={stepsArray} />
            <DetailVerifikasi formManual={formManual} dataDokter={dummyDokter} selectedDokterId={selectedDokterId || 0} onCancel={() => changeStep(5)} onReset={() => changeStep(7)} />
          </div>
        )}

        {step === 7 && (
          <div className='mt-5'>
            <RemunerasiStep currentStep={currentStep} steps={stepsArray} />
            <CardResetRemun dataDokter={dummyDokter} selectedDokterId={selectedDokterId || 0} onCancel={() => changeStep(6)} />
          </div>
        )}

        {step === 8 && (
          <div className='mt-5'>
            <PerubahanPengajuan onDetail={handleDetailPerubahan} filterStatus={filterStatus} />
          </div>
        )}

        {step === 9 && (
          <div>
            <RiwayatPerubahanRemunerasi dataDokter={selectedDokterData} onCancel={() => changeStep(8)}/>
          </div>
        )}

        {step === 10 && (
          <div>
          </div>
        )}
      </div>
    </div>
  )
}
export default Remunerasi