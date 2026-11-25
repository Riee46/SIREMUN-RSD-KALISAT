import React, { useEffect, useState } from 'react'
import { useNavigate } from 'react-router-dom'
import Navbar from '../../../ui/molecules/Navbar/Navbar'
import CardRiwayat from '../../../ui/molecules/Remunerasi/Riwayat Remunerasi/CardRiwayat'
import { useAuth } from '../../../../contexts/AuthContext'
import { remunerasiService } from '../../../../services/RemunerasiService'
import Label from '../../../ui/atoms/Label'

const RiwayatTenagaMedis = () => {
  const navigate = useNavigate();
  const { user } = useAuth();
  const [periodeList, setPeriodeList] = useState<any[]>([])
  const [isLoading, setIsLoading] = useState(false)

  useEffect(() => {
    const fetchRiwayat = async () => {
      if (!user?.id_pegawai) return;
      setIsLoading(true)
      try {
        const res = await remunerasiService.getRiwayatPeriode(user.id_pegawai)
        setPeriodeList(res)
      } catch (error) {
        console.error("Gagal mengambil riwayat periode:", error)
      } finally {
        setIsLoading(false)
      }
    }
    fetchRiwayat()
  }, [user])

  const handleBack = () => {
    navigate('/');
  };

  const handleRincian = (id_periode: number) => {
    navigate(`/riwayat-remunerasi/detail/${id_periode}`);
  };

  return (
    <div className='mx-7'>
      <Navbar />
      <div className='mt-5'>
        {isLoading ? (
          <div className='flex justify-center p-10'>
            <Label namaLabel='Memuat data periode...' classname='text-[#64748B]'/>
          </div>
        ) : (
          <CardRiwayat 
            dataPeriode={periodeList}
            onCancel={handleBack} 
            onRincian={handleRincian} 
          />
        )}
      </div>
    </div>
  )
}

export default RiwayatTenagaMedis