import React, { useEffect, useState } from 'react'
import { DataRemunerasi, type ResponseStatusRemunerasi } from '../../../../../services/RemunerasiService'
import TabelDataRemun from '../Tabel Status/Tabel';
import { useAuth } from '../../../../../contexts/AuthContext';

interface PerubahanPEngajuanProps { 
  onDetail?: (item: any) => void; 
  filterStatus?: string;
}

const PerubahanPengajuan = ({ onDetail, filterStatus }: PerubahanPEngajuanProps) => {
  const { user } = useAuth()
  const [data, setData] = useState<ResponseStatusRemunerasi | null>(null)
  const [isLoading, setIsLoading] = useState(true)

  useEffect(() => {
    const fetch = async () => {
        setIsLoading(true)
        try {
            const result = await DataRemunerasi.getAllRemunerasi()
            setData(result)
        } catch (error) {
            console.error('Gagal Mengambil Data')
        } finally {
            setIsLoading(false)
        }
    }
    fetch()
  }, [])

  return (
    <div className='font-jakarta bg-white py-5 rounded-xl border border-[#E2E8F0]'>
        <TabelDataRemun 
          data={data?.daftar_status || []} 
          isLoading={isLoading} 
          onDetail={onDetail} 
          defaultFilter={filterStatus}
          userRole={user?.role}
        />
    </div>
  )
}
export default PerubahanPengajuan