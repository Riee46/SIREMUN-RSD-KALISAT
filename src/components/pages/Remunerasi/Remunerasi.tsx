import React, { useState, useEffect } from 'react'
import { createPortal } from 'react-dom'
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
import Button from '../../ui/atoms/Button'
import PerubahanPengajuan from '../../ui/molecules/Remunerasi/Card Perubahan Pengajuan/PerubahanPengajuan'
import RiwayatPerubahanRemunerasi from '../../ui/molecules/Remunerasi/Card Perubahan Pengajuan/RiwayatPerubahanRemunerasi'
import { DataRemunerasi } from '../../../services/RemunerasiService'

const STEP_MAP: Record<string, number> = {
  upload: 1,
  preview: 2,
  'input-manual': 3,
  validasi: 4,
  verifikasi: 5,
  detail: 6,
  reset: 7,
  'Perubahan-Pengajuan': 8,
  'Riwayat-Perubahan': 9,
  'detail-input-manual': 10,
}

const URL_PATHS: Record<number, string> = {
  1: 'upload',
  2: 'preview',
  3: 'input-manual',
  4: 'validasi',
  5: 'verifikasi',
  6: 'detail',
  7: 'reset',
  8: 'Perubahan-Pengajuan',
  9: 'Riwayat-Perubahan',
  10: 'detail-input-manual',
}

const Remunerasi = () => {
  const { user } = useAuth()
  const navigate = useNavigate()
  const { step: urlStep } = useParams()

  const defaultStep =
    user?.role === 'super_admin'
      ? 1
      : user?.role === 'ketua_remunerasi'
        ? 8
        : 2

  const step = urlStep ? (STEP_MAP[urlStep] || defaultStep) : defaultStep

  const [importedFiles, setImportedFiles] = useState<File[]>([])
  const [selectedDokterId, setSelectedDokterId] = useState<any>(null)
  const [errorMsg, setErrorMsg] = useState('')
  const [successActionMsg, setSuccessActionMsg] = useState('')
  const [selectedDokterData, setSelectedDokterData] = useState<any>(null)
  const [filterStatus, setFilterStatus] = useState(
    user?.role === 'ketua_remunerasi' ? 'menunggu_verifikasi' : 'Semua'
  )
  const [ringkasan, setRingkasan] = useState<any>(null)
  const [dataPreview, setDataPreview] = useState<any[]>([])
  const [dataVerifikasi, setDataVerifikasi] = useState<any[]>([])
  const [sumberFiles, setSumberFiles] = useState<any[]>([])
  const [isLoadingPreview, setIsLoadingPreview] = useState(false)
  const [idPeriode, setIdPeriode] = useState<number>(0)
  const [isSubmittingAll, setIsSubmittingAll] = useState(false)
  const [isActionLoading, setIsActionLoading] = useState(false)
  const [isTolakModalOpen, setIsTolakModalOpen] = useState(false)
  const [catatanRevisiInput, setCatatanRevisiInput] = useState('')

  const changeStep = (newStep: number) => {
    const targetPath = URL_PATHS[newStep] || URL_PATHS[defaultStep]
    navigate(`/Remunerasi/${targetPath}`)
  }

  useEffect(() => {
    if (!urlStep) {
      navigate(`/Remunerasi/${URL_PATHS[defaultStep]}`, { replace: true })
    }
  }, [urlStep, defaultStep, navigate])

  useEffect(() => {
    if (user?.role === 'ketua_remunerasi') {
      setFilterStatus('menunggu_verifikasi')
      if (!urlStep || urlStep === 'upload') {
        navigate(`/Remunerasi/${URL_PATHS[8]}`, { replace: true })
      }
    } else if (user?.role === 'super_admin' && !urlStep) {
      navigate(`/Remunerasi/${URL_PATHS[1]}`, { replace: true })
    }
  }, [user?.role, urlStep, navigate])

  const fetchStatusVerifikasi = async (periodeId?: number) => {
    try {
      const activeIdPeriode = periodeId || idPeriode
      const result = await DataRemunerasi.getAllRemunerasi(
        activeIdPeriode || undefined
      )
      setRingkasan(result.ringkasan_status)
      if (result.periode?.id_periode) {
        setIdPeriode(result.periode.id_periode)
      }
      if (result.daftar_status) {
        const mappedVerifikasi = result.daftar_status.map((item: any) => ({
          ...item,
          id: item.id_pegawai,
          nama: item.nama_pegawai,
        }))
        setDataVerifikasi(mappedVerifikasi)
      }
    } catch (error) {
      console.error('Gagal mengambil ringkasan status', error)
    }
  }

  useEffect(() => {
    fetchStatusVerifikasi()
  }, [])

  const handleKirimSemuaVerifikasi = async () => {
    if (!idPeriode) {
      alert('Periode remunerasi belum tersedia.')
      return
    }
    if (
      !window.confirm(
        'Kirim seluruh perhitungan remunerasi yang sudah siap ke Ketua Remunerasi untuk diverifikasi?'
      )
    ) {
      return
    }
    setIsSubmittingAll(true)
    setErrorMsg('')
    try {
      const res = await DataRemunerasi.kirimSemuaVerifikasi(idPeriode)
      setSuccessActionMsg(
        res.message ||
          'Hasil perhitungan berhasil dikirimkan ke Ketua Remunerasi.'
      )
      await fetchStatusVerifikasi(idPeriode)
      setTimeout(() => setSuccessActionMsg(''), 4000)
    } catch (err: any) {
      setErrorMsg(
        err.response?.data?.message ||
          'Gagal mengirimkan pengajuan ke Ketua Remunerasi.'
      )
    } finally {
      setIsSubmittingAll(false)
    }
  }

  const handleAjukanVerifikasi = async () => {
    const id =
      selectedDokterId || selectedDokterData?.id_pegawai || selectedDokterData?.id
    if (!id) return

    setIsActionLoading(true)
    setErrorMsg('')

    try {
      await DataRemunerasi.ajukanVerifikasi(String(id), idPeriode)
      setSuccessActionMsg('Pengajuan verifikasi berhasil dikirim ke Ketua Remunerasi!')
      await fetchStatusVerifikasi(idPeriode)
      setTimeout(() => {
        setSuccessActionMsg('')
        changeStep(8)
      }, 1500)
    } catch (err: any) {
      setErrorMsg(err.response?.data?.message || 'Gagal mengajukan verifikasi.')
    } finally {
      setIsActionLoading(false)
    }
  }

  const handleKetuaVerifikasi = async () => {
    const id =
      selectedDokterId || selectedDokterData?.id_pegawai || selectedDokterData?.id
    if (!id) return
    setIsActionLoading(true)
    setErrorMsg('')
    try {
      await DataRemunerasi.verifikasi(id, { id_periode: idPeriode })
      setSuccessActionMsg('Remunerasi berhasil diverifikasi dan disetujui!')
      await fetchStatusVerifikasi(idPeriode)
      setTimeout(() => {
        setSuccessActionMsg('')
        changeStep(8)
      }, 1500)
    } catch (err: any) {
      setErrorMsg(
        err.response?.data?.message || 'Gagal memverifikasi remunerasi.'
      )
    } finally {
      setIsActionLoading(false)
    }
  }

  const handleKetuaTolakSubmit = async () => {
    const id =
      selectedDokterId || selectedDokterData?.id_pegawai || selectedDokterData?.id
    if (!id) return
    if (!catatanRevisiInput || catatanRevisiInput.trim().length < 5) {
      alert(
        'Catatan revisi wajib diisi minimal 5 karakter agar Super Admin mengetahui bagian yang perlu diperbaiki.'
      )
      return
    }
    setIsActionLoading(true)
    setErrorMsg('')
    try {
      await DataRemunerasi.tolakVerifikasi(id, {
        id_periode: idPeriode,
        catatan_revisi: catatanRevisiInput.trim(),
      })
      setIsTolakModalOpen(false)
      setCatatanRevisiInput('')
      setSuccessActionMsg(
        'Pengajuan remunerasi berhasil dikembalikan ke Super Admin untuk direvisi.'
      )
      await fetchStatusVerifikasi(idPeriode)
      setTimeout(() => {
        setSuccessActionMsg('')
        changeStep(8)
      }, 1500)
    } catch (err: any) {
      setErrorMsg(
        err.response?.data?.message || 'Gagal mengembalikan pengajuan.'
      )
    } finally {
      setIsActionLoading(false)
    }
  }

  const fetchPreviewData = async () => {
    setIsLoadingPreview(true)
    try {
      const responseData = await DataRemunerasi.getPreviewImport()
      if (responseData) {
        setIdPeriode(responseData.periode?.id_periode || 0)
        if (responseData.data_import) {
          const mappedData = responseData.data_import.map((item: any) => {
            const formatRp = (angka: number) =>
              new Intl.NumberFormat('id-ID', {
                style: 'currency',
                currency: 'IDR',
                minimumFractionDigits: 0,
              }).format(angka || 0)
            return {
              id: item.id_pegawai,
              id_pegawai: item.id_pegawai,
              nama: item.nama_dokter,
              nik: item.nik,
              profesi: item.profesi,
              status_verifikasi: 'belum_diajukan',
              rjUmum: {
                pasien: item.kategori?.rj_umum?.pasien || 0,
                tarif: formatRp(item.kategori?.rj_umum?.total_tarif || 0),
                total: formatRp(item.kategori?.rj_umum?.nominal_jasa || 0),
              },
              riUmum: {
                pasien: item.kategori?.ri_umum?.pasien || 0,
                tarif: formatRp(item.kategori?.ri_umum?.total_tarif || 0),
                total: formatRp(item.kategori?.ri_umum?.nominal_jasa || 0),
              },
              riBpjs: {
                pasien: item.kategori?.ri_bpjs?.pasien || 0,
                tarif: formatRp(item.kategori?.ri_bpjs?.total_tarif || 0),
                total: formatRp(item.kategori?.ri_bpjs?.nominal_jasa || 0),
              },
              rjBpjs: {
                pasien: item.kategori?.rj_bpjs?.pasien || 0,
                tarif: formatRp(item.kategori?.rj_bpjs?.total_tarif || 0),
                total: formatRp(item.kategori?.rj_bpjs?.nominal_jasa || 0),
              },
              raberIcu: {
                pasien: item.kategori?.raber_icu?.pasien || 0,
                tarif: formatRp(item.kategori?.raber_icu?.total_tarif || 0),
                total: formatRp(item.kategori?.raber_icu?.nominal_jasa || 0),
              },
              raber: {
                pasien: item.kategori?.raber?.pasien || 0,
                tarif: formatRp(item.kategori?.raber?.total_tarif || 0),
                total: formatRp(item.kategori?.raber?.nominal_jasa || 0),
              },
              ok: {
                pasien: item.kategori?.ok?.pasien || 0,
                tarif: formatRp(item.kategori?.ok?.total_tarif || 0),
                total: formatRp(item.kategori?.ok?.nominal_jasa || 0),
              },
            }
          })
          setDataPreview(mappedData)
        }
        if (responseData.ringkasan_import?.sumber_files) {
          setSumberFiles(responseData.ringkasan_import.sumber_files)
        }
      }
    } catch (error) {
      console.error('Gagal mengambil data preview', error)
      setErrorMsg('Gagal mengambil data preview dari server.')
    } finally {
      setIsLoadingPreview(false)
    }
  }

  useEffect(() => {
    if (step === 2) {
      fetchPreviewData()
    }
    if (step === 5) {
      fetchStatusVerifikasi(idPeriode)
    }
  }, [step])

  const handleDetailPerubahan = (dataDokter: any) => {
    setSelectedDokterData(dataDokter)
    const id = dataDokter.id_pegawai ?? dataDokter.id

    if (filterStatus === 'Semua') {
      changeStep(9)
    } else {
      setSelectedDokterId(id)
      setFormManual((prev: any) => ({
        ...prev,
        [`dokter_${id}`]: prev[`dokter_${id}`] || {
          shiftIgd: '0',
          kondisiJaga: 'Ada internship',
          anestesi: '0',
          eracs: '0',
          xray: '0',
          usg: '0',
          patologi: '0',
          ekokardiografi: '0',
          operasiMata: '0',
          operasi: '0',
          jasaAwal: '0',
          minProfesi: '0',
          penyesuaianNominal: '0',
          penyesuaianAlasan: '',
          penguranganJasa: '0',
        },
      }))
      changeStep(6)
    }
  }

  const [formManual, setFormManual] = useState<any>({})

  useEffect(() => {
    if (dataPreview.length > 0) {
      const initialForm = dataPreview.reduce((acc, dokter) => {
        acc[`dokter_${dokter.id}`] = {
          shiftIgd: '0',
          kondisiJaga: 'Ada internship',
          anestesi: '0',
          eracs: '0',
          xray: '0',
          usg: '0',
          patologi: '0',
          ekokardiografi: '0',
          operasiMata: '0',
          operasi: '0',
          jasaAwal: '0',
          minProfesi: '0',
          penyesuaianNominal: '0',
          penyesuaianAlasan: '',
          penguranganJasa: '0',
        }
        return acc
      }, {} as any)

      setFormManual((prev: any) => ({ ...initialForm, ...prev }))
    }
  }, [dataPreview])

  const handleFormChange = (
    e: React.ChangeEvent<HTMLInputElement | HTMLSelectElement>,
    dokterId: number | string
  ) => {
    const { name, value } = e.target
    if (
      name !== 'penyesuaianAlasan' &&
      value !== '' &&
      !/^\d*$/.test(value)
    ) {
      return
    }
    setFormManual((prev: any) => ({
      ...prev,
      [`dokter_${dokterId}`]: {
        ...prev[`dokter_${dokterId}`],
        [name]: value,
      },
    }))
    setErrorMsg('')
  }

  const handleImportSuccess = (files: File[]) => {
    setImportedFiles(files)
    changeStep(2)
  }

  const handleDetailClick = (id: number | string) => {
    const targetId = String(id)
    const dokterData = dataVerifikasi.find(
      (d) => String(d.id_pegawai) === targetId || String(d.id) === targetId
    )
    if (dokterData) {
      setSelectedDokterId(targetId)
      setSelectedDokterData(dokterData)
      changeStep(6)
    } else {
      alert('Data dokter tidak ditemukan, silakan refresh halaman.')
    }
  }

  const handleCalculate = () => {
    setErrorMsg('')
    changeStep(4)
  }

  const stepsArray =
    user?.role === 'super_admin'
      ? [
          'Upload Excel',
          'Preview Import',
          'Input Manual',
          'Validasi Data',
          'Verifikasi',
        ]
      : ['Preview Import', 'Input Manual', 'Validasi Data', 'Verifikasi']

  const currentStep = user?.role === 'super_admin' ? step : step - 1

  const pageInfo = [
    {
      title: 'Data Remunerasi',
      desc: 'Kelola data remunerasi berdasarkan status pengajuan dan verifikasi.',
    },
    {
      title: 'Preview Data Import',
      desc: 'Tinjau nama dokter, NIK, profesi, kategori sheet, jumlah tindakan, tarif, dan total harga dari sumber Excel.',
    },
    {
      title: 'Input Manual & Preview Hasil',
      desc: 'Input manual untuk seluruh dokter dalam satu tabel. Identitas dan data import dibaca dari sumber yang sama; input manual diisi langsung di sel tabel.',
    },
    {
      title: 'Validasi Data Tidak Valid',
      desc: 'Perbaiki input yang belum lengkap. Data import dan rincian manual tetap dipertahankan.',
    },
    {
      title: 'Perhitungan Berhasil & Perlu Verifikasi',
      desc: 'Contoh tampilan setelah perhitungan: tinjau hasil per dokter dalam satu baris, lalu periksa daftar tenaga medis untuk verifikasi.',
    },
    {
      title: 'Detail Verifikasi',
      desc: 'Tinjau detail perhitungan remunerasi dokter dalam mode baca-saja (read-only).',
    },
    { title: 'Reset Remunerasi' },
    {
      title: 'Perubahan Pengajuan',
      desc: 'Daftar pengajuan yang memerlukan perubahan.',
    },
    {
      title: 'Riwayat Perubahan Remunerasi',
      desc: 'Daftar log perubahan dan penyesuaian nominal remunerasi untuk tenaga medis terpilih.',
    },
    {
      title: 'Detail Input Manual',
      desc: 'Tinjau dan sesuaikan input manual remunerasi dokter terpilih.',
    },
  ]

  const currentInfo = pageInfo[step - 1] || pageInfo[0]

  return (
    <div className='mx-3 sm:mx-7 pb-8 sm:pb-0 min-w-0'>
      <Navbar />
      <div className='mt-3 sm:mt-5 min-w-0'>
        <div className='min-w-0'>
          <Label
            namaLabel={currentInfo.title}
            classname='font-jakarta font-extrabold text-[22px] sm:text-[30px] text-[#0F172A] leading-tight break-words'
          />
          <Label
            namaLabel={currentInfo.desc}
            classname='font-jakarta text-[12px] sm:text-[14px] text-[#64748B] mt-1 sm:mt-0'
          />
        </div>

        {step !== 9 && step !== 10 && (
          <div className='bg-[#F8FAFC] border border-[#E2E8F0] rounded-lg mt-5 sm:mt-10 min-w-0'>
            <div>
              <div className='grid grid-cols-1 sm:grid-cols-2 lg:flex gap-2.5 sm:gap-3 m-2.5 sm:m-2 cursor-pointer'>
                {user?.role !== 'ketua_remunerasi' && (
                  <CardStatusRemun
                    namaCard='Belum Diajukan'
                    dataCard={ringkasan?.belum_diajukan ?? 0}
                    warnaBg='bg-[#16B5A8]'
                    warnaText='text-white'
                    border='border-[#16B5A8]'
                    isActive={step === 8 && filterStatus === 'belum_diajukan'}
                    onClick={() => {
                      setFilterStatus('belum_diajukan')
                      changeStep(8)
                    }}
                  />
                )}
                <CardStatusRemun
                  namaCard='Menunggu Verifikasi'
                  dataCard={ringkasan?.menunggu_verifikasi ?? 0}
                  warnaBg='bg-[#EFF6FF]'
                  warnaText='text-[#1D4ED8]'
                  border='border-[#BFDBFE]'
                  onClick={() => {
                    setFilterStatus('menunggu_verifikasi')
                    changeStep(8)
                  }}
                  isActive={step === 8 && filterStatus === 'menunggu_verifikasi'}
                />
                <CardStatusRemun
                  namaCard='Terverifikasi'
                  dataCard={ringkasan?.terverifikasi ?? 0}
                  warnaBg='bg-[#ECFDF5]'
                  warnaText='text-[#047857]'
                  border='border-[#A7F3D0]'
                  onClick={() => {
                    setFilterStatus('terverifikasi')
                    changeStep(8)
                  }}
                  isActive={step === 8 && filterStatus === 'terverifikasi'}
                />
                <CardStatusRemun
                  namaCard='Riwayat Perubahan'
                  dataCard={ringkasan?.perubahan_pengajuan ?? 0}
                  warnaBg='bg-[#FCE7F3]'
                  warnaText='text-[#9D356B]'
                  border='border-[#FDE68A]'
                  onClick={() => {
                    setFilterStatus('Semua')
                    changeStep(8)
                  }}
                  isActive={step === 8 && filterStatus === 'Semua'}
                  hideLabel={true}
                />
              </div>
            </div>
          </div>
        )}

        {step === 1 && (
          <div className='mt-4 sm:mt-5 min-w-0'>
            <RemunerasiStep currentStep={currentStep} steps={stepsArray} />
            <UploadExcel
              onImportSuccess={handleImportSuccess}
              idPeriode={idPeriode}
            />
          </div>
        )}

        {step === 2 && (
          <div className='mt-4 sm:mt-5 min-w-0'>
            <RemunerasiStep currentStep={currentStep} steps={stepsArray} />
            <div className='min-w-0'>
              <SumberImportCard
                files={importedFiles.length > 0 ? importedFiles : sumberFiles}
              />
            </div>
            {isLoadingPreview ? (
              <div className='flex flex-col justify-center items-center py-14 sm:py-20 gap-3 sm:gap-4 mt-4 sm:mt-5'>
                <Icon
                  icon={'svg-spinners:ring-resolver'}
                  className='text-[#16B5A8] w-8 h-8 sm:w-10 sm:h-10'
                />
                <Label
                  namaLabel='Memuat Data Preview...'
                  classname='text-[#64748B] text-[13px] sm:text-[14px] font-medium animate-pulse'
                />
              </div>
            ) : (
              <div className='min-w-0'>
                <CardDataImport
                  dataDokter={dataPreview}
                  onCancel={() => changeStep(1)}
                  onCalculate={() => changeStep(3)}
                />
              </div>
            )}
          </div>
        )}

        {step === 3 && (
          <div className='mt-4 sm:mt-5 min-w-0'>
            <RemunerasiStep currentStep={currentStep} steps={stepsArray} />
            <CardInputManual
              form={formManual}
              handleChange={handleFormChange}
              dataDokter={dataPreview}
              onCancel={() => changeStep(2)}
              onCalculate={handleCalculate}
            />
          </div>
        )}

        {step === 4 && (
          <div className='mt-4 sm:mt-5 min-w-0'>
            <RemunerasiStep currentStep={currentStep} steps={stepsArray} />
            {errorMsg && (
              <div className='mb-4 sm:mb-5 flex items-start sm:items-center gap-2.5 sm:gap-3 bg-[#FEF2F2] border border-[#FECACA] text-[#DC2626] px-3.5 sm:px-4 py-2.5 sm:py-3 rounded-lg mt-4 sm:mt-5'>
                <Icon icon={'mdi:alert-circle-outline'} className='text-lg sm:text-xl shrink-0 mt-0.5 sm:mt-0' />
                <span className='text-[12px] sm:text-[13px] font-medium min-w-0 break-words'>{errorMsg}</span>
              </div>
            )}
            <CardInputManual
              form={formManual}
              handleChange={handleFormChange}
              dataDokter={dataPreview}
              onCancel={() => changeStep(3)}
              onCalculate={() => changeStep(5)}
              isReadOnly={!!errorMsg}
            />
          </div>
        )}

        {step === 5 && (
          <div className='mt-4 sm:mt-5 min-w-0'>
            <RemunerasiStep currentStep={currentStep} steps={stepsArray} />
            <Verifikasi
              dataDokter={dataVerifikasi}
              onCancel={() => changeStep(4)}
              onClick={handleDetailClick}
              onRemunerasi={() => changeStep(1)}
              onKirimSemua={handleKirimSemuaVerifikasi}
              isSubmittingAll={isSubmittingAll}
            />
          </div>
        )}

        {step === 6 && (
          <div className='mt-4 sm:mt-5 min-w-0'>
            <DetailVerifikasi
              formManual={formManual}
              dataDokter={selectedDokterData ? [selectedDokterData] : []}
              selectedDokterId={selectedDokterId || 0}
              idPeriode={idPeriode}
              onCancel={() => {
                if (user?.role === 'ketua_remunerasi') changeStep(8)
                else changeStep(5)
              }}
              onReset={() => changeStep(7)}
              onVerif={
                user?.role === 'ketua_remunerasi'
                  ? handleKetuaVerifikasi
                  : handleAjukanVerifikasi
              }
              onSuccess={() => {
                fetchStatusVerifikasi(idPeriode)
                changeStep(8)
              }}
            />
          </div>
        )}

        {step === 7 && (
          <div className='mt-4 sm:mt-5 min-w-0'>
            <RemunerasiStep currentStep={currentStep} steps={stepsArray} />
            <CardResetRemun
              dataDokter={selectedDokterData ? [selectedDokterData] : []}
              selectedDokterId={selectedDokterId || 0}
              idPeriode={idPeriode}
              onCancel={() => {
                if (user?.role === 'ketua_remunerasi') changeStep(8)
                else changeStep(6)
              }}
              onSuccess={() => {
                fetchStatusVerifikasi(idPeriode)
                if (user?.role === 'ketua_remunerasi') {
                  const dokterData = dataVerifikasi.find(
                    (d) =>
                      String(d.id_pegawai) === String(selectedDokterId) ||
                      String(d.id) === String(selectedDokterId)
                  )
                  if (dokterData) setSelectedDokterData(dokterData)
                  changeStep(9)
                } else {
                  changeStep(6)
                }
              }}
            />
          </div>
        )}

        {step === 8 && (
          <div className='mt-4 sm:mt-5 min-w-0'>
            <PerubahanPengajuan
              onDetail={handleDetailPerubahan}
              filterStatus={filterStatus}
              onRefreshParent={() => fetchStatusVerifikasi(idPeriode)}
              onCancel={() =>
                changeStep(user?.role === 'super_admin' ? 1 : 8)
              }
            />
          </div>
        )}

        {step === 9 && (
          <div className='min-w-0'>
            <RiwayatPerubahanRemunerasi
              dataDokter={selectedDokterData}
              idPeriode={idPeriode}
              onCancel={() => changeStep(8)}
            />
          </div>
        )}

        {step === 10 && selectedDokterData && (
          <div className='mt-4 sm:mt-5 min-w-0'>
            <CardInputManual
              form={formManual}
              handleChange={handleFormChange}
              dataDokter={[
                {
                  ...selectedDokterData,
                  id: selectedDokterData.id_pegawai ?? selectedDokterData.id,
                },
              ]}
              onCancel={() => {
                setSelectedDokterData(null)
                changeStep(8)
              }}
              onCalculate={() => {
                setSelectedDokterData(null)
                changeStep(8)
              }}
              isReadOnly={true}
              statusVerifikasi={selectedDokterData?.status_verifikasi}
              catatanPenyesuaian={selectedDokterData?.catatan_penyesuaian}
              onVerifikasi={handleKetuaVerifikasi}
              onClick={() => changeStep(7)}
              isActionLoading={isActionLoading}
            />
          </div>
        )}
      </div>

      {successActionMsg && (
        <div className='fixed top-3 left-3 right-3 sm:left-auto sm:top-5 sm:right-5 sm:max-w-md z-50 bg-[#ECFDF5] border border-[#A7F3D0] text-[#047857] px-4 sm:px-5 py-2.5 sm:py-3 rounded-lg shadow-lg flex items-center gap-2.5 sm:gap-3 font-jakarta'>
          <Icon icon={'codicon:pass-filled'} className='text-lg sm:text-xl shrink-0' />
          <span className='font-semibold text-[12px] sm:text-[14px] min-w-0 break-words'>{successActionMsg}</span>
        </div>
      )}

      {isTolakModalOpen &&
        createPortal(
          <div
            onClick={() => setIsTolakModalOpen(false)}
            className='fixed inset-0 bg-black/40 z-[100] flex items-center justify-center p-3 sm:p-4'
          >
            <div
              onClick={(e) => e.stopPropagation()}
              className='bg-white rounded-xl p-4 sm:p-6 shadow-2xl max-w-[340px] sm:max-w-lg w-full font-jakarta min-w-0'
            >
              <div className='flex items-start sm:items-center gap-3 mb-4 min-w-0'>
                <div className='w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-red-100 flex items-center justify-center text-red-600 shrink-0'>
                  <Icon icon={'mdi:alert-circle-outline'} className='text-xl sm:text-2xl' />
                </div>
                <div className='min-w-0'>
                  <h3 className='font-bold text-[15px] sm:text-[17px] text-gray-900 leading-snug'>
                    Kembalikan untuk Revisi
                  </h3>
                  <p className='text-[11px] sm:text-[12px] text-gray-500 mt-0.5 leading-relaxed'>
                    Berikan catatan perbaikan yang wajib ditinjau ulang oleh Super
                    Admin.
                  </p>
                </div>
              </div>
              <div className='mb-4'>
                <label className='block text-[11px] sm:text-[12px] font-bold text-gray-700 mb-1'>
                  Catatan Alasan Revisi (Minimal 5 karakter) *
                </label>
                <textarea
                  className='w-full border border-gray-300 rounded-lg p-2.5 sm:p-3 text-[12px] sm:text-[13px] outline-none focus:border-red-500 focus:ring-1 focus:ring-red-500 h-24 sm:h-28'
                  placeholder='Contoh: Mohon periksa kembali rincian IGD dan tindakan anestesi...'
                  value={catatanRevisiInput}
                  onChange={(e) => setCatatanRevisiInput(e.target.value)}
                />
              </div>
              <div className='flex flex-col-reverse sm:flex-row sm:justify-end gap-2 sm:gap-3'>
                <Button
                  namaBtn='Batal'
                  bg='bg-white border border-gray-300'
                  textColor='text-gray-700'
                  classname='w-full sm:w-auto'
                  onClick={() => setIsTolakModalOpen(false)}
                  disabled={isActionLoading}
                />
                <Button
                  namaBtn={isActionLoading ? 'Mengirim...' : 'Kembalikan Pengajuan'}
                  bg='bg-red-600'
                  textColor='text-white'
                  classname='w-full sm:w-auto'
                  onClick={handleKetuaTolakSubmit}
                  disabled={isActionLoading}
                />
              </div>
            </div>
          </div>,
          document.body
        )}
    </div>
  )
}

export default Remunerasi