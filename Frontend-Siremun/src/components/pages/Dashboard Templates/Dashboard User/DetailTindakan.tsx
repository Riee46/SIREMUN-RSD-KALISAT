import React, { useEffect, useState } from 'react'
import { useNavigate } from 'react-router-dom'
import { Icon } from '@iconify/react'
import Navbar from '../../../ui/molecules/Navbar/Navbar'
import Label from '../../../ui/atoms/Label'
import Button from '../../../ui/atoms/Button'
import CardInformasiTenagaMedis from '../../../ui/molecules/Dashboard User/Detail Tindakan/CardInformasiTenagaMedis'
import { useAuth } from '../../../../contexts/AuthContext'
import RingkasanTindakan from '../../../ui/molecules/Dashboard User/Detail Tindakan/RingkasanTindakan'
import {
  dashboardService,
  type DetailTindakanUserData,
} from '../../../../services/Dashboard'

const DetailTindakan = () => {
  const navigate = useNavigate()
  const { user } = useAuth()
  const [detailTindakan, setDetailTindakan] =
    useState<DetailTindakanUserData | null>(null)
  const [isLoading, setIsLoading] = useState<boolean>(true)
  const [errorMsg, setErrorMsg] = useState<string>('')

  useEffect(() => {
    let isMounted = true

    const fetchDetailTindakan = async () => {
      setIsLoading(true)
      setErrorMsg('')

      try {
        const res = await dashboardService.getDetailTindakan()
        if (!isMounted) return
        setDetailTindakan(res ?? null)
      } catch (error: any) {
        if (!isMounted) return
        console.error('Gagal mengambil detail tindakan:', error)
        setErrorMsg(
          error?.response?.data?.message ||
            'Gagal memuat rincian tindakan dari server.'
        )
      } finally {
        if (isMounted) {
          setIsLoading(false)
        }
      }
    }

    fetchDetailTindakan()

    return () => {
      isMounted = false
    }
  }, [])

  const namaPeriode =
    detailTindakan?.periode?.nama_periode ||
    detailTindakan?.nama_periode ||
    'Periode berjalan'

  const infoTenagaMedis = detailTindakan?.pegawai
    ? {
        ...user,
        ...detailTindakan.pegawai,
        nama: detailTindakan.pegawai.nama_pegawai || user?.nama,
        nama_pegawai: detailTindakan.pegawai.nama_pegawai || user?.nama,
      }
    : user

  const kategoriItems =
    detailTindakan?.rincian_kategori ?? detailTindakan?.items ?? []

  return (
    <div className='mx-4 md:mx-7 pb-10 font-jakarta'>
      <Navbar />
      <div>
        <div className='flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3 mt-4 md:mt-5'>
          <div>
            <Label
              namaLabel='Detail Tindakan'
              classname='font-semibold text-[20px] md:text-[24px] text-[#111C2D]'
            />
            <Label
              namaLabel='Rincian tindakan Anda untuk periode berjalan.'
              classname='text-[13px] md:text-[14px] text-[#3C4947]'
            />
          </div>
          <div className='bg-[#E6F5F3] px-3 py-2 rounded-lg shrink-0'>
            <Label
              namaLabel={`Periode berjalan · ${namaPeriode}`}
              classname='font-semibold text-[12px] text-[#006A62]'
            />
          </div>
        </div>

        <div className='mt-5'>
          <CardInformasiTenagaMedis data={infoTenagaMedis} />
        </div>

        {errorMsg && (
          <div className='mt-5 flex items-center gap-2.5 bg-[#FEF2F2] border border-[#FECACA] text-[#DC2626] px-4 py-3 rounded-xl text-[13px]'>
            <Icon icon='mdi:alert-circle-outline' className='text-lg shrink-0' />
            <span>{errorMsg}</span>
          </div>
        )}

        <div className='mt-5'>
          {isLoading ? (
            <div className='bg-white border border-[#E2E8F0] rounded-xl p-8 flex flex-col items-center justify-center gap-3'>
              <Icon
                icon='svg-spinners:ring-resolver'
                className='text-[#16B5A8] w-8 h-8'
              />
              <span className='text-[13px] text-[#64748B]'>
                Memuat rincian tindakan...
              </span>
            </div>
          ) : (
            <RingkasanTindakan
              data={detailTindakan}
              items={kategoriItems}
              totalTindakan={
                detailTindakan?.total_tindakan ?? detailTindakan?.totalTindakan
              }
              totalPasien={detailTindakan?.total_pasien}
              isContoh={
                detailTindakan?.is_contoh ?? detailTindakan?.isContoh ?? false
              }
            />
          )}
        </div>

        <div className='mt-5'>
          <Button
            namaBtn='Kembali'
            icon='akar-icons:arrow-left'
            bg='bg-white'
            classname='border border-[#0F766E] w-full sm:w-auto justify-center'
            textColor='text-[#0F766E]'
            onClick={() => navigate('/')}
          />
        </div>
      </div>
    </div>
  )
}

export default DetailTindakan