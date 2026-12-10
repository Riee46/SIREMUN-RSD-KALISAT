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

const DetailVerifikasi = ({
  onCancel,
  formManual,
  dataDokter,
  selectedDokterId,
  idPeriode,
  onReset,
  onSuccess,
  onVerif,
}: DetailVerifikasiProps) => {
  const [isSuccess, setIsSuccess] = useState(false)
  const [isLoading, setIsLoading] = useState(false)
  const [isConfirmOpen, setIsConfirmOpen] = useState(false)
  const dummyHandleChange = () => {}

  const { user } = useAuth()
  const roleNormal = (user?.role || '').toLowerCase().trim()

  const dokterTerpilih =
    dataDokter?.find(
      (dokter) =>
        String(dokter.id) === String(selectedDokterId) ||
        String(dokter.id_pegawai) === String(selectedDokterId)
    ) || dataDokter?.[0]

  const handleSimpan = async () => {
    if (!dokterTerpilih) return;
    setIsLoading(true)

    try {
      const currentForm =
        formManual[`dokter_${selectedDokterId}`] ||
        formManual[`dokter_${dokterTerpilih.id}`] ||
        {}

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
      setIsConfirmOpen(false)

      if (onSuccess) onSuccess()
    } catch (error) {
      console.error("Gagal menyimpan perhitungan", error)
      alert("Gagal memproses. Silakan coba lagi.")
    } finally {
      setIsLoading(false)
    }
  }

  const handleVerifClick = () => {
    setIsConfirmOpen(true);
  }

  const handleConfirmAction = () => {
    if (onVerif) {
      onVerif();
      setIsConfirmOpen(false);
    } else {
      handleSimpan();
    }
  }

  const statusDokter = String(
    dokterTerpilih?.status_verifikasi || dokterTerpilih?.status || ''
  )
    .toLowerCase()
    .trim()

  return (
    <div className='min-w-0'>
      <CardProfileDokter dokter={dokterTerpilih} />
      {isSuccess && (
        <div className='bg-[#16B5A8]/5 border border-[#16B5A8]/20 p-3.5 sm:p-4 mt-4 sm:mt-5 rounded-xl'>
          <div className='font-jakarta flex gap-2.5 sm:gap-3 items-center'>
            <Icon icon={'octicon:verified-24'} className='text-[#16B5A8] text-lg sm:text-xl shrink-0' />
            <Label
              namaLabel='Proses Berhasil'
              classname='text-[#16B5A8] font-bold text-[13px] sm:text-[14px]'
            />
          </div>
          <Label
            namaLabel={
              roleNormal === 'ketua_remunerasi'
                ? 'Remunerasi telah diverifikasi.'
                : 'Menunggu di verifikasi oleh ketua remunerasi'
            }
            classname='text-[#0F766E] text-[12px] sm:text-[13px] mt-1 pl-7 sm:pl-8 break-words'
          />
        </div>
      )}

      <CardInputManual
        form={formManual}
        handleChange={dummyHandleChange}
        isReadOnly={true}
        dataDokter={dokterTerpilih ? [dokterTerpilih] : []}
        onCancel={onCancel}
        onReset={onReset}
        onVerifikasi={handleVerifClick}
        statusVerifikasi={statusDokter}
        isActionLoading={isLoading}
        showActionButtons={true}
        showSubmitActions={true}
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