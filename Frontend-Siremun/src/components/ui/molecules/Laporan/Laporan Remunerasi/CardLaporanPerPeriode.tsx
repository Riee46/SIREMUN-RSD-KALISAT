import React, { useMemo } from 'react'
import Label from '../../../atoms/Label'
import { Icon } from '@iconify/react'
import Tautan from '../../../atoms/Tautan'

interface CardLaporanPerPeriodeProps {
  dataLaporan: any[];
  tahunAktif?: string;
  onDetailClick: (id_periode: number) => void;
}

const formatRp = (val: number) => {
  return new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    minimumFractionDigits: 0,
  }).format(Number(val) || 0)
}

const pisahkanBulanDanTahun = (namaPeriode: string, fallbackTahun: string) => {
  const parts = String(namaPeriode || '').trim().split(/\s+/)
  if (parts.length >= 2) {
    const tahunDariNama = parts[parts.length - 1]
    const bulanDariNama = parts.slice(0, -1).join(' ')
    if (/^\d{4}$/.test(tahunDariNama)) {
      return { bulan: bulanDariNama, tahun: tahunDariNama }
    }
  }
  return {
    bulan: namaPeriode || '-',
    tahun: fallbackTahun || '-',
  }
}

const CardLaporanPerPeriode = ({
  dataLaporan = [],
  tahunAktif = '2026',
  onDetailClick,
}: CardLaporanPerPeriodeProps) => {
  const rowsPeriode = useMemo(() => {
    if (!Array.isArray(dataLaporan) || dataLaporan.length === 0) return []

    const grouped = new Map<
      string,
      {
        id_periode: number
        nama_periode: string
        jumlah_tenaga_medis: number
        total_diterima: number
        total_diterima_format?: string
      }
    >()

    for (const item of dataLaporan) {
      const idPeriode = Number(item?.id_periode ?? item?.id ?? 0)
      const namaPeriode = item?.nama_periode ?? item?.periode?.nama_periode ?? item?.bulan ?? '-'
      const key = `${idPeriode}-${namaPeriode}`

      if (!grouped.has(key)) {
        const jumlahAwal =
          typeof item?.jumlah_tenaga_medis === 'number'
            ? item.jumlah_tenaga_medis
            : typeof item?.tenaga_medis === 'number'
            ? item.tenaga_medis
            : 0

        const totalAwal =
          typeof item?.total_diterima === 'number'
            ? item.total_diterima
            : typeof item?.total_remunerasi === 'number'
            ? item.total_remunerasi
            : 0

        grouped.set(key, {
          id_periode: idPeriode,
          nama_periode: namaPeriode,
          jumlah_tenaga_medis: jumlahAwal > 0 ? jumlahAwal : 1,
          total_diterima: totalAwal,
          total_diterima_format:
            item?.total_diterima_format || item?.total_remunerasi_format,
        })
      } else {
        const existing = grouped.get(key)!
        if (typeof item?.jumlah_tenaga_medis !== 'number' && typeof item?.tenaga_medis !== 'number') {
          existing.jumlah_tenaga_medis += 1
        }
        const tambahan =
          typeof item?.total_diterima === 'number'
            ? item.total_diterima
            : typeof item?.total_remunerasi === 'number'
            ? item.total_remunerasi
            : 0
        existing.total_diterima += tambahan
        existing.total_diterima_format = undefined
      }
    }

    return Array.from(grouped.values())
  }, [dataLaporan])

  if (rowsPeriode.length === 0) {
    return (
      <div className='font-jakarta bg-white rounded-xl mt-5 border border-[#E2E8F0] p-6 sm:p-10 text-center'>
        <Label namaLabel='Tidak ada data laporan untuk periode ini.' classname='text-[#64748B]' />
      </div>
    )
  }

  return (
    <div className='font-jakarta bg-white rounded-xl mt-5 border border-[#E2E8F0]'>
      <div className='mx-4 md:mx-5 py-4 md:py-5'>
        <div className='flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3 sm:gap-0'>
          <div>
            <Label namaLabel='Laporan per periode' classname='font-bold text-[16px] text-[#0F172A]' />
            <Label
              namaLabel={`Tahun ${tahunAktif} · ${rowsPeriode.length} periode tersedia`}
              classname='text-[12px] text-[#64748B]'
            />
          </div>
          <div className='text-[#007F75] flex items-center gap-2 bg-[#E7F7F5] px-3.5 md:px-4 py-1.5 md:py-2 rounded-lg border border-[#99F6E4] shrink-0'>
            <Icon icon={'clarity:date-line'} className='text-lg' />
            <Label namaLabel={tahunAktif} classname='font-semibold text-[13px]' />
          </div>
        </div>
      </div>

      <div className='w-full overflow-x-auto'>
        <table className='w-full text-left border-collapse min-w-[640px]'>
          <thead>
            <tr className='bg-[#F8FAFC] border-y border-[#E2E8F0] text-[11px] font-bold text-[#475569] uppercase'>
              <th className='px-4 md:px-6 py-3.5 md:py-4 w-16'>NO</th>
              <th className='px-4 md:px-6 py-3.5 md:py-4'>BULAN</th>
              <th className='px-4 md:px-6 py-3.5 md:py-4'>TAHUN</th>
              <th className='px-4 md:px-6 py-3.5 md:py-4'>TENAGA MEDIS</th>
              <th className='px-4 md:px-6 py-3.5 md:py-4'>TOTAL REMUNERASI</th>
              <th className='px-4 md:px-6 py-3.5 md:py-4 text-center'>AKSI</th>
            </tr>
          </thead>
          <tbody className='text-[13px] text-[#1E293B]'>
            {rowsPeriode.map((row, index) => {
              const { bulan, tahun } = pisahkanBulanDanTahun(row.nama_periode, tahunAktif)
              const nomorUrut = String(index + 1).padStart(2, '0')

              return (
                <tr
                  key={`${row.id_periode}-${index}`}
                  className='border-b border-[#E2E8F0] hover:bg-[#F8FAFC] transition-colors'
                >
                  <td className='px-4 md:px-6 py-3.5 md:py-4 text-[#64748B]'>{nomorUrut}</td>
                  <td className='px-4 md:px-6 py-3.5 md:py-4 font-semibold'>{bulan}</td>
                  <td className='px-4 md:px-6 py-3.5 md:py-4 text-[#64748B]'>{tahun}</td>
                  <td className='px-4 md:px-6 py-3.5 md:py-4'>{row.jumlah_tenaga_medis} orang</td>
                  <td className='px-4 md:px-6 py-3.5 md:py-4 font-semibold text-[#0F766E]'>
                    {row.total_diterima_format || formatRp(row.total_diterima)}
                  </td>
                  <td className='px-4 md:px-6 py-3.5 md:py-4 text-center whitespace-nowrap'>
                    <Tautan
                      namaTautan='Lihat detail >'
                      classname='font-semibold text-[12px] text-[#007F75] cursor-pointer'
                      onClick={() => onDetailClick(row.id_periode)}
                    />
                  </td>
                </tr>
              )
            })}
          </tbody>
        </table>
      </div>

      <div className='px-4 md:px-6 py-4 text-[12px] text-[#64748B]'>
        Menampilkan {rowsPeriode.length} dari {rowsPeriode.length} periode
      </div>
    </div>
  )
}

export default CardLaporanPerPeriode