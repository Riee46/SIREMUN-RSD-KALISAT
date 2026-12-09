import React, { useState } from 'react'
import { useParams, useNavigate } from 'react-router-dom'
import DataPegawai from './DataPegawai'
import DetailPegawai from './DetailPegawai'
import RiwayatRemunerasi from '../Riwayat Remunerasi/Superadmin/RiwayatRemunerasi'
import type { PegawaiItem } from '../../../services/PegawaiService'
import DetailRiwayat from '../Riwayat Remunerasi/Superadmin/DetailRiwayat'

const Pegawai = () => {
  const { step, substep } = useParams()
  const navigate = useNavigate()

  const [selectedPegawai, setSelectedPegawai] = useState<PegawaiItem | null>(null)

  const handleDetailClick = (pegawai: PegawaiItem) => {
    setSelectedPegawai(pegawai)
    navigate('/Pegawai/Detail')
  }

  const handleRiwayatClick = (pegawai: PegawaiItem) => {
    setSelectedPegawai(pegawai)
    navigate('/Pegawai/Riwayat')
  }

  const handleDetailRiwayatClick = (id_periode: number) => {
    const idPegawai = selectedPegawai?.id_pegawai || '';
    navigate(`/Pegawai/Riwayat/Rincian?id_periode=${id_periode}&id_pegawai=${idPegawai}`)
  }

  const handleBack = () => {
    setSelectedPegawai(null)
    navigate('/Pegawai')
  }

  const handleBackToRiwayat = () => {
    navigate('/Pegawai/Riwayat')
  }

  if (step === 'Detail' && selectedPegawai) {
    return (
      <div className='w-full min-w-0'>
        <DetailPegawai pegawai={selectedPegawai} onBack={handleBack} />
      </div>
    )
  }

  if (step === 'Riwayat' && substep === 'Rincian' && selectedPegawai) {
    return (
      <div className='w-full min-w-0'>
        <DetailRiwayat pegawai={selectedPegawai} onBack={handleBackToRiwayat} />
      </div>
    )
  }

  if (step === 'Riwayat' && selectedPegawai) {
    return (
      <div className='w-full min-w-0'>
        <RiwayatRemunerasi 
          pegawai={selectedPegawai} 
          onBack={handleBack} 
          onRincian={handleDetailRiwayatClick} 
        />
      </div>
    )
  }

  return (
    <div className='w-full min-w-0'>
      <DataPegawai 
        onDetailClick={handleDetailClick} 
        onRiwayatClick={handleRiwayatClick} 
      />
    </div>
  )
}

export default Pegawai