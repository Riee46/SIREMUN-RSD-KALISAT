import React, { useEffect, useState } from 'react'
import { useNavigate } from 'react-router-dom'
import Navbar from '../../../ui/molecules/Navbar/Navbar'
import CardRiwayat from '../../../ui/molecules/Remunerasi/Riwayat Remunerasi/CardRiwayat'
import type { PegawaiItem } from '../../../../services/PegawaiService'
import { remunerasiService } from '../../../../services/RemunerasiService'
import Label from '../../../ui/atoms/Label'
import { Icon } from '@iconify/react'

interface RiwayatRemunerasiProps {
  pegawai?: PegawaiItem | null;
  onBack?: () => void;
  onRincian?: (id_periode: number) => void;
}

const RiwayatRemunerasi = ({ pegawai, onBack, onRincian }: RiwayatRemunerasiProps) => {
  const navigate = useNavigate();

  const [daftarTahun, setDaftarTahun] = useState<any[]>([])
  const [totalPeriode, setTotalPeriode] = useState<number>(0)
  const [pegawaiInfo, setPegawaiInfo] = useState<any>(null)
  const [isLoading, setIsLoading] = useState(false)
  const [errorMsg, setErrorMsg] = useState('')

  useEffect(() => {
    const fetchRiwayat = async () => {
      setIsLoading(true)
      setErrorMsg('')
      
      try {
        let res;
        if (pegawai?.id_pegawai) {
          res = await remunerasiService.getRiwayatPeriode({ id_pegawai: pegawai.id_pegawai });
        } else {
          res = await remunerasiService.getRiwayatSayaKhususUser();
        }
        
        const payload = res?.data ?? res;
        const tahunList = Array.isArray(payload?.daftar_tahun) ? payload.daftar_tahun : []
        
        setDaftarTahun(tahunList)
        setTotalPeriode(Number(payload?.total_periode) || 0)
        setPegawaiInfo(payload?.pegawai || null)
      } catch (error: any) {
        console.error("Gagal mengambil riwayat periode:", error)
        setErrorMsg(
          error?.response?.data?.message ||
          'Gagal mengambil data riwayat periode. Silakan coba lagi.'
        )
      } finally {
        setIsLoading(false)
      }
    }
    fetchRiwayat()
  }, [pegawai])

  const handleBack = () => {
    if (onBack) onBack();
    else navigate('/');
  };

  const handleRincianClick = (id_periode: number) => {
    if (onRincian) {
      onRincian(id_periode);
    } else {
      navigate(`/riwayat-remunerasi/detail/${id_periode}`);
    }
  };

  return (
    <div className='mx-4 md:mx-7 font-jakarta'>
      <Navbar />
      <div className='mt-4 md:mt-5'>
        {errorMsg && (
          <div className='mb-4 flex items-center gap-2 bg-[#FEF2F2] border border-[#FECACA] text-[#DC2626] px-4 py-3 rounded-lg'>
            <Icon icon="mdi:alert-circle-outline" className='w-5 h-5 flex-shrink-0' />
            <span className='text-[13px] font-medium'>{errorMsg}</span>
          </div>
        )}

        {isLoading ? (
          <div className='flex flex-col justify-center items-center py-20 gap-4'>
            <Icon icon={'svg-spinners:ring-resolver'} className='text-[#16B5A8] w-10 h-10' />
            <Label namaLabel='Memuat data periode...' classname='text-[#64748B] text-[14px] font-medium animate-pulse' />
          </div>
        ) : (
          <CardRiwayat
            daftarTahun={daftarTahun}
            totalPeriode={totalPeriode}
            pegawaiInfo={pegawaiInfo}
            onCancel={handleBack}
            onRincian={handleRincianClick}
          />
        )}
      </div>
    </div>
  )
}

export default RiwayatRemunerasi