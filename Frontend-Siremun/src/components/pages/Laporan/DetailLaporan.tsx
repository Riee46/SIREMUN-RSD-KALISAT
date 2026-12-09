import React, { useEffect, useState } from 'react'
import { useNavigate, useSearchParams } from 'react-router-dom'
import Navbar from '../../ui/molecules/Navbar/Navbar'
import Label from '../../ui/atoms/Label'
import Button from '../../ui/atoms/Button'
import CardData from '../../ui/molecules/Laporan/Detail Laporan Remunerasi/CardData'
import FilterPeriode from '../../ui/molecules/Laporan/Detail Laporan Remunerasi/FilterPeriode'
import CardDetailLaporan from '../../ui/molecules/Laporan/Detail Laporan Remunerasi/CardDetailLaporan'
import { LaporanService, type LaporanResponse } from '../../../services/LaporanService'

const DetailLaporan = () => {
  const [searchParams, setSearchParams] = useSearchParams()
  const id_periode = searchParams.get('id_periode')
  const navigate = useNavigate()

  const [dataLaporan, setDataLaporan] = useState<LaporanResponse | null>(null)
  const [profesi, setProfesi] = useState('Semua Profesi')
  const [isLoading, setIsLoading] = useState(false)
  const [isDownloading, setIsDownloading] = useState(false)
  const [errorMsg, setErrorMsg] = useState('')

  const fetchDetail = async (selectedProfesi: string = profesi) => {
    setIsLoading(true)
    setErrorMsg('')

    try {
      let targetPeriodeId = id_periode

      // Jika URL tidak punya ?id_periode=..., ambil periode pertama dari API
      if (!targetPeriodeId) {
        const initialRes = await LaporanService.getLaporan()
        const initialPayload = (initialRes as any)?.data ?? initialRes
        const firstPeriode =
          initialPayload?.filter_options?.periode?.[0]?.id_periode ??
          initialPayload?.rincian?.[0]?.id_periode

        if (!firstPeriode) {
          setErrorMsg('Data periode remunerasi belum tersedia.')
          setIsLoading(false)
          return
        }

        targetPeriodeId = String(firstPeriode)
        setSearchParams({ id_periode: targetPeriodeId }, { replace: true })
      }

      const res = await LaporanService.getLaporan({
        id_periode: targetPeriodeId,
        profesi: selectedProfesi !== 'Semua Profesi' ? selectedProfesi : undefined,
      })
      setDataLaporan(res)
    } catch (error: any) {
      console.error('Gagal load detail', error)
      setErrorMsg(
        error?.response?.data?.message || 'Gagal memuat detail laporan remunerasi.'
      )
    } finally {
      setIsLoading(false)
    }
  }

  useEffect(() => {
    setProfesi('Semua Profesi')
    fetchDetail('Semua Profesi')
  }, [id_periode])

  const handleTerapkan = () => {
    fetchDetail(profesi)
  }

  const handleReset = () => {
    setProfesi('Semua Profesi')
    fetchDetail('Semua Profesi')
  }

  const handleDownloadPdf = async () => {
    if (!id_periode) return
    setIsDownloading(true)
    try {
      await LaporanService.exportPdf({
        id_periode,
        profesi: profesi !== 'Semua Profesi' ? profesi : undefined,
        password: 'SIREMUN2026',
      })
    } catch (err) {
      console.error('Gagal download PDF', err)
    } finally {
      setIsDownloading(false)
    }
  }

  const payload = (dataLaporan as any)?.data ?? dataLaporan
  const ringkasan = payload?.ringkasan
  const rincianList = Array.isArray(payload?.rincian) ? payload.rincian : []

  const periodeCocok = Array.isArray(payload?.filter_options?.periode)
    ? payload.filter_options.periode.find(
        (p: any) => String(p.id_periode) === String(id_periode)
      )
    : undefined

  const namaPeriode =
    rincianList[0]?.nama_periode ||
    periodeCocok?.nama_periode ||
    ringkasan?.nama_periode ||
    `Periode ${id_periode || '-'}`

  const opsiProfesi: string[] =
    Array.isArray(payload?.list_profesi) && payload.list_profesi.length > 0
      ? payload.list_profesi
      : Array.isArray(payload?.filter_options?.profesi)
      ? payload.filter_options.profesi
      : []

  const jumlahTenagaMedis =
    typeof ringkasan?.jumlah_tenaga_medis === 'number'
      ? ringkasan.jumlah_tenaga_medis
      : rincianList.length

  return (
    <div className='mx-4 md:mx-7 font-jakarta pb-10'>
      <div>
        <Navbar />
        <div className='flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 mt-4 md:mt-5'>
          <div>
            <Label
              namaLabel='Detail Laporan Remunerasi'
              classname='font-bold text-[20px] md:text-[24px] text-[#0F172A]'
            />
            <Label
              namaLabel={`${namaPeriode} · RSD Kalisat Jember`}
              classname='text-[#64748B] text-[12px]'
            />
          </div>
          <div className='flex items-center gap-2.5 sm:gap-3 w-full sm:w-auto'>
            <Button
              namaBtn='Kembali'
              bg='bg-white'
              classname='border border-[#E2E8F0] flex-1 sm:flex-initial justify-center'
              textColor='text-[#0F766E]'
              onClick={() => navigate('/Laporan')}
            />
            <Button
              namaBtn={isDownloading ? 'Mengunduh...' : 'Unduh PDF'}
              icon='akar-icons:download'
              bg='bg-[#007F75]'
              classname='flex-1 sm:flex-initial justify-center'
              onClick={handleDownloadPdf}
              disabled={isDownloading}
            />
          </div>
        </div>

        {errorMsg ? (
          <div className='bg-white border border-[#E2E8F0] rounded-xl p-8 sm:p-10 mt-5 text-center'>
            <Label namaLabel={errorMsg} classname='text-red-500 font-medium' />
          </div>
        ) : (
          <>
            <div className='grid grid-cols-1 md:grid-cols-3 gap-4 mt-5'>
              <CardData namaLabel='Periode Remunerasi' dataLabel={namaPeriode} />
              <CardData
                namaLabel='Tenaga Medis'
                dataLabel={`${jumlahTenagaMedis} Orang`}
              />
              <CardData
                namaLabel='Total Remunerasi'
                dataLabel={ringkasan?.total_diterima_format || 'Rp 0'}
                classname='border-[#B9E7E1] bg-[#E7F7F5]'
                textColor='text-[#007F75]'
              />
            </div>

            <div className='mt-5'>
              <FilterPeriode
                selectedProfesi={profesi}
                setSelectedProfesi={setProfesi}
                onTerapkan={handleTerapkan}
                onReset={handleReset}
                opsiProfesi={opsiProfesi}
                totalTenagaMedis={jumlahTenagaMedis}
              />
            </div>

            <div className='mt-5'>
              <CardDetailLaporan data={dataLaporan} isLoading={isLoading} />
            </div>
          </>
        )}
      </div>
    </div>
  )
}

export default DetailLaporan