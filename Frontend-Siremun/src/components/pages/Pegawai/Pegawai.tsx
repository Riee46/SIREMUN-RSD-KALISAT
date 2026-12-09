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
    return <DetailPegawai pegawai={selectedPegawai} onBack={handleBack} />
  }

  if (step === 'Riwayat' && substep === 'Rincian' && selectedPegawai) {
    return <DetailRiwayat pegawai={selectedPegawai} onBack={handleBackToRiwayat} />
  }

  if (step === 'Riwayat' && selectedPegawai) {
    return (
      <RiwayatRemunerasi 
        pegawai={selectedPegawai} 
        onBack={handleBack} 
        onRincian={handleDetailRiwayatClick} 
      />
    )
  }

  return (
    <DataPegawai 
      onDetailClick={handleDetailClick} 
      onRiwayatClick={handleRiwayatClick} 
    />
  )
}

export default Pegawai