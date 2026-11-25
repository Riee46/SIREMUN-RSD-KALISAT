import React, { useState } from 'react'
import CardInputManual from '../Input Manual/Card Input Manual/CardInputManual';
import CardProfileDokter from './CardProfileDokter';
import { Icon } from '@iconify/react';
import Label from '../../../atoms/Label';
import { DataRemunerasi } from '../../../../../services/RemunerasiService';
import { useAuth } from '../../../../../contexts/AuthContext';
import KonfirmasiVerifikasiRemun from '../../Popup/KonfirmasiVerifikasiRemun';

interface DetailVerifikasiProps {
    onCancel: () => void;
    formManual: any;
    dataDokter: any[];
    selectedDokterId: number | string;
    idPeriode: number;
    onReset?: () => void;
    onSuccess?: () => void;
    onVerif?: () => void;
}

const DetailVerifikasi = ({onCancel, formManual, dataDokter, selectedDokterId, idPeriode, onReset, onSuccess, onVerif }: DetailVerifikasiProps) => {
  const [isSuccess, setIsSuccess] = useState(false)
  const [isLoading, setIsLoading] = useState(false)
  const [isConfirmOpen, setIsConfirmOpen] = useState(false) // State untuk modal
  const dummyHandleChange = () => {}

  const { user } = useAuth()
  const roleNormal = (user?.role || '').toLowerCase().trim()
  
  const dokterTerpilih = dataDokter?.[0] || dataDokter?.find((dokter) => dokter.id === selectedDokterId || dokter.id_pegawai === selectedDokterId)

  const handleSimpan = async () => {
    if (!dokterTerpilih) return;
    setIsLoading(true)

    try {
      const currentForm = formManual[`dokter_${selectedDokterId}`] || formManual[`dokter_${dokterTerpilih.id}`] || {}

      const payload = {
        id_periode: idPeriode,
        ajukan_langsung: true,
        items: [
          {
            id_pegawai: dokterTerpilih.id_pegawai || dokterTerpilih.id,
            igd_shift: Number(currentForm.shiftIgd) || 0,
            igd_ada_internsip: currentForm.kondisiJaga === 'Ada internship',
            eracs_tindakan: Number(currentForm.eracs) || 0,
            xray_pasien: Number(currentForm.xray) || 0,
            usg_pasien: Number(currentForm.usg) || 0,
            patologi_tindakan: Number(currentForm.patologi) || 0,
            eko_pasien: Number(currentForm.ekokardiografi) || 0,
            operasi_mata_tindakan: Number(currentForm.operasiMata) || 0,
            nominal_penyesuaian: Number(currentForm.penyesuaianNominal) || 0,
            alasan_penyesuaian: currentForm.penyesuaianAlasan || ""
          }
        ]
      }

      await DataRemunerasi.simpanPerhitungan(payload)
      setIsSuccess(true)
      
      // Tutup modal setelah sukses
      setIsConfirmOpen(false) 
      
      if (onSuccess) onSuccess()
    } catch (error) {
      console.error("Gagal menyimpan perhitungan", error)
      alert("Gagal memproses. Silakan coba lagi.")
    } finally {
      setIsLoading(false)
    }
  }

  // Fungsi saat tombol di CardInputManual diklik
  const handleVerifClick = () => {
    setIsConfirmOpen(true);
  }

  // Fungsi saat tombol di dalam Modal diklik (Konfirmasi)
  const handleConfirmAction = () => {
    if (onVerif) {
      onVerif(); // Panggil fungsi dari parent (handleKetuaVerifikasi / handleAjukanVerifikasi)
      setIsConfirmOpen(false); // Tutup modal
    } else {
      handleSimpan(); // Fallback jika tidak ada fungsi dari parent
    }
  }

  const statusDokter = String(dokterTerpilih?.status_verifikasi || dokterTerpilih?.status || '').toLowerCase().trim()

  return (
    <div>
      <CardProfileDokter dokter={dokterTerpilih}/>
      {isSuccess && (
        <div className='bg-[#16B5A8]/5 p-4 mt-5 rounded-xl'>
          <div className='font-jakarta flex gap-4 items-center'>
            <Icon icon={'octicon:verified-24'} className='text-[#16B5A8]'/>
            <Label namaLabel='Proses Berhasil' classname='text-[#16B5A8] font-bold text-[14px]'/>
          </div>
          <Label namaLabel={roleNormal === 'ketua_remunerasi' ? 'Remunerasi telah diverifikasi.' : 'Menunggu di verifikasi oleh ketua remunerasi'} classname='text-[#0F766E] text-[13px] mx-8'/>
        </div>
      )}

      <CardInputManual 
        form={formManual} 
        handleChange={dummyHandleChange} 
        isReadOnly={true} 
        dataDokter={dokterTerpilih ? [dokterTerpilih] : []} 
        onCancel={onCancel} 
        onReset={onReset}
        onVerifikasi={handleVerifClick} // <--- Panggil fungsi buka modal
        statusVerifikasi={statusDokter}
        isActionLoading={isLoading}
        showActionButtons={true}
      />

      <KonfirmasiVerifikasiRemun 
        isOpen={isConfirmOpen}
        onClose={() => setIsConfirmOpen(false)}
        onConfirm={handleConfirmAction}
        role={roleNormal}
        isLoading={isLoading}
      />
    </div>
  )
}
export default DetailVerifikasi