import React, { useEffect, useMemo, useState } from 'react'
import CardInputManual from '../Input Manual/Card Input Manual/CardInputManual';
import CardProfileDokter from './CardProfileDokter';
import { Icon } from '@iconify/react';
import Label from '../../../atoms/Label';
import {
  DataRemunerasi,
  buildSimpanPerhitunganItem,
  remunerasiService,
  extractManualFormAndDokterFromDetail,
} from '../../../../../services/RemunerasiService';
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
  const [isFetchingDetail, setIsFetchingDetail] = useState(false)
  const [detailPayload, setDetailPayload] = useState<any>(null)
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

  const targetPegawaiId =
    dokterTerpilih?.id_pegawai || dokterTerpilih?.id || selectedDokterId

  useEffect(() => {
    let isMounted = true
    const fetchSavedDetail = async () => {
      if (!targetPegawaiId || String(targetPegawaiId) === '0') return
      setIsFetchingDetail(true)
      try {
        const res = await remunerasiService.getRemunerasiById(
          String(targetPegawaiId),
          idPeriode && idPeriode > 0 ? idPeriode : undefined
        )
        if (isMounted && res) {
          setDetailPayload(res)
        }
      } catch (err) {
        console.warn('Detail perhitungan belum tersedia di server, menggunakan form lokal:', err)
      } finally {
        if (isMounted) {
          setIsFetchingDetail(false)
        }
      }
    }

    setDetailPayload(null)
    void fetchSavedDetail()
    return () => {
      isMounted = false
    }
  }, [targetPegawaiId, idPeriode])

  const { resolvedDokter, resolvedFormManual } = useMemo(() => {
    const keyPrimary = `dokter_${targetPegawaiId}`
    const keySelected = `dokter_${selectedDokterId}`

    if (!detailPayload) {
      return {
        resolvedDokter: dokterTerpilih,
        resolvedFormManual: formManual || {},
      }
    }

    const { hydratedForm, enrichedDokter } = extractManualFormAndDokterFromDetail(
      detailPayload,
      dokterTerpilih || {}
    )

    return {
      resolvedDokter: enrichedDokter,
      resolvedFormManual: {
        ...(formManual || {}),
        [keyPrimary]: hydratedForm,
        [keySelected]: hydratedForm,
      },
    }
  }, [detailPayload, dokterTerpilih, formManual, targetPegawaiId, selectedDokterId])

  const handleSimpan = async () => {
    if (!resolvedDokter) return;
    setIsLoading(true)

    try {
      const currentForm =
        resolvedFormManual[`dokter_${selectedDokterId}`] ||
        resolvedFormManual[`dokter_${resolvedDokter.id}`] ||
        resolvedFormManual[`dokter_${resolvedDokter.id_pegawai}`] ||
        {}

      const payload = {
        id_periode: idPeriode,
        ajukan_langsung: true,
        items: [
          buildSimpanPerhitunganItem(
            resolvedDokter.id_pegawai || resolvedDokter.id,
            currentForm
          ),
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
    resolvedDokter?.status_verifikasi || resolvedDokter?.status || ''
  )
    .toLowerCase()
    .trim()

  return (
    <div className='min-w-0'>
      <CardProfileDokter dokter={resolvedDokter} />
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

      {isFetchingDetail ? (
        <div className='bg-white rounded-xl border border-[#E2E8F0] mt-5 py-12 flex flex-col items-center justify-center gap-3'>
          <Icon icon={'svg-spinners:ring-resolver'} className='text-[#16B5A8] w-8 h-8' />
          <Label
            namaLabel='Memuat rincian perhitungan remunerasi...'
            classname='text-[#64748B] text-[13px]'
          />
        </div>
      ) : (
        <CardInputManual
          form={resolvedFormManual}
          handleChange={dummyHandleChange}
          isReadOnly={true}
          dataDokter={resolvedDokter ? [resolvedDokter] : []}
          onCancel={onCancel}
          onReset={onReset}
          onVerifikasi={handleVerifClick}
          statusVerifikasi={statusDokter}
          catatanPenyesuaian={resolvedDokter?.catatan_penyesuaian || undefined}
          isActionLoading={isLoading}
          showActionButtons={true}
          showSubmitActions={true}
        />
      )}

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