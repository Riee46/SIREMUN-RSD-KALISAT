import React from 'react'
import Input from '../../../../atoms/Input'
import Button from '../../../../atoms/Button'
import { useAuth } from '../../../../../../contexts/AuthContext';
import { Icon } from '@iconify/react';

interface CardInputManualProps {
  onCancel?: () => void;
  onCalculate?: () => void;
  onClick?: () => void;
  form: any;
  handleChange: (e: React.ChangeEvent<HTMLInputElement | HTMLSelectElement>, dokterId: number | string) => void;
  isReadOnly?: boolean;
  dataDokter: any[];
  statusVerifikasi?: string;
  catatanPenyesuaian?: string;
  onVerifikasi?: () => void;
  isActionLoading?: boolean;
  onReset?: () => void;
  showActionButtons?: boolean;
  showSubmitActions?: boolean;
}

const CardInputManual = ({
  onCancel, onCalculate, form, handleChange,
  isReadOnly = false, dataDokter, statusVerifikasi,
  catatanPenyesuaian, onVerifikasi, isActionLoading, onReset,
  showActionButtons = true,
  showSubmitActions
}: CardInputManualProps) => {
  const formatRp = (angka: number) =>
    new Intl.NumberFormat('id-ID', {
      style: 'currency',
      currency: 'IDR',
      minimumFractionDigits: 0,
      maximumFractionDigits: 2,
    }).format(angka);

  const num = (val: string) => Number(val || 0);

  const parseRp = (val: string | number) => {
    if (val === null || val === undefined || val === '') return 0;
    if (typeof val === 'number') return Number.isFinite(val) ? val : 0;
    const cleaned = String(val)
      .replace(/rp/gi, '')
      .replace(/\s+/g, '')
      .replace(/\./g, '')
      .replace(',', '.');
    return Number(cleaned) || 0;
  };

  const { user } = useAuth();

  const dataExcel = ['RJ Umum', 'RI Umum', 'RI BPJS', 'RJ BPJS', 'Raber'];
  const dataManual = [
    'RJ BPJS',
    'RJ Umum',
    'RI BPJS',
    'RI Umum',
    'Raber',
    'IGD',
    'Anestesi',
    'ERACS',
    'Radiologi X-Ray',
    'Radiologi USG',
    'Patologi Klinik',
    'Ekokardiografi',
    'Operasi Mata',
    'Operasi',
    'Pengurangan Jasa Pelayanan',
  ];

  const manualKategoriPelayananConfig = [
    {
      label: 'RJ BPJS',
      nominalName: 'rjBpjsManual',
      pasienName: 'jumlahPasienRjBpjs',
      persen: 0.17,
      persenLabel: 'Dikalikan 17%',
      rumusLabel: 'Nominal × 17%',
      subtotalLabel: 'Subtotal RJ BPJS (17%)',
    },
    {
      label: 'RJ Umum',
      nominalName: 'rjUmumManual',
      pasienName: 'jumlahPasienRjUmum',
      persen: 0.17,
      persenLabel: 'Dikalikan 17%',
      rumusLabel: 'Nominal × 17%',
      subtotalLabel: 'Subtotal RJ Umum (17%)',
    },
    {
      label: 'RI BPJS',
      nominalName: 'riBpjsManual',
      pasienName: 'jumlahPasienRiBpjs',
      persen: 0.07,
      persenLabel: 'Dikalikan 7%',
      rumusLabel: 'Nominal × 7%',
      subtotalLabel: 'Subtotal RI BPJS (7%)',
    },
    {
      label: 'RI Umum',
      nominalName: 'riUmumManual',
      pasienName: 'jumlahPasienRiUmum',
      persen: 0.07,
      persenLabel: 'Dikalikan 7%',
      rumusLabel: 'Nominal × 7%',
      subtotalLabel: 'Subtotal RI Umum (7%)',
    },
    {
      label: 'Raber',
      nominalName: 'raberManual',
      pasienName: 'jumlahPasienRaber',
      persen: 1,
      persenLabel: 'Total langsung (tanpa %)',
      rumusLabel: 'Inputkan total langsung',
      subtotalLabel: 'Subtotal Raber',
    },
  ];

  const kategoriConfig = [
    { camel: 'rjUmum', snake: 'rj_umum' },
    { camel: 'riUmum', snake: 'ri_umum' },
    { camel: 'riBpjs', snake: 'ri_bpjs' },
    { camel: 'rjBpjs', snake: 'rj_bpjs' },
    { camel: 'raber', snake: 'raber' },
  ];

  const getKategoriData = (dokter: any, camel: string, snake: string) => {
    const src =
      dokter?.[camel] ??
      dokter?.kategori?.[snake] ??
      dokter?.kategori?.[camel] ??
      dokter?.[snake];

    if (!src) {
      return { pasien: 0, totalAngka: 0, totalTeks: 'Rp0' };
    }

    if (typeof src === 'object') {
      const pasien = Number(src.pasien ?? src.jumlah_pasien ?? 0) || 0;
      const rawTotal =
        src.total !== undefined
          ? parseRp(src.total)
          : src.total_tarif !== undefined && Number(src.total_tarif) > 0
            ? Number(src.total_tarif)
            : Number(src.nominal_jasa ?? src.tarif ?? 0) || 0;

      const totalTeks =
        typeof src.total === 'string' ? src.total : formatRp(rawTotal);

      return {
        pasien,
        totalAngka: rawTotal,
        totalTeks,
      };
    }

    const totalAngka = parseRp(src);
    return {
      pasien: 0,
      totalAngka,
      totalTeks: typeof src === 'string' ? src : formatRp(totalAngka),
    };
  };

  const roleNormal = (user?.role || '').toLowerCase().trim();
  const isKetua = roleNormal === 'ketua_remunerasi';
  const isSuperAdmin = roleNormal === 'super_admin';

  const statusClean = String(statusVerifikasi || '').toLowerCase().trim();
  const isTerverifikasi =
    statusClean.includes('terverifikasi') ||
    statusClean.includes('verified') ||
    statusClean.includes('disetujui');
  const isMenungguVerifikasi =
    statusClean.includes('menunggu') || statusClean.includes('perubahan');

  const tampilkanSubmitActions = showSubmitActions ?? isReadOnly;

  return (
    <div className='mb-10'>
      {!isReadOnly ? (
        <div className='flex flex-col-reverse sm:flex-row justify-between gap-3 sm:gap-0 mt-5'>
          <Button
            namaBtn='Kembali'
            icon='akar-icons:arrow-left'
            classname='w-full sm:!w-auto px-6 border justify-center'
            bg='bg-white'
            textColor='text-[#0F766E]'
            type='button'
            onClick={onCancel}
          />
          {!isKetua && !isTerverifikasi && !isMenungguVerifikasi && (
            <div className='w-full sm:w-auto'>
              <Button
                namaBtn='Hitung Remunerasi'
                icon='andrsrxn:calculator'
                bg='bg-white'
                textColor='text-[#0F766E]'
                classname='border w-full sm:!w-auto px-6 justify-center'
                type='button'
                onClick={onCalculate}
              />
            </div>
          )}
        </div>
      ) : (
        <div className='flex justify-start mt-5'>
          <Button
            namaBtn='Kembali'
            icon='akar-icons:arrow-left'
            classname='w-full sm:!w-auto px-6 border justify-center'
            bg='bg-white'
            textColor='text-[#0F766E]'
            type='button'
            onClick={onCancel}
          />
        </div>
      )}

      {catatanPenyesuaian && (
        <div className='mt-5 bg-red-50 border border-red-200 rounded-xl p-4 flex gap-3 text-red-800'>
          <Icon icon={'mdi:alert-circle-outline'} className='text-xl shrink-0 mt-0.5' />
          <div>
            <span className='font-bold text-[13px] block'>Catatan Revisi dari Ketua Remunerasi:</span>
            <span className='text-[13px]'>{catatanPenyesuaian}</span>
          </div>
        </div>
      )}

      <div className='w-full overflow-x-auto bg-white rounded-xl border border-[#E2E8F0] mt-5'>
        <table className='w-max table-fixed border-collapse text-left'>
          <colgroup>
            <col className='w-[190px]' />
            <col className='w-[140px]' />
            <col className='w-[125px]' />
            {dataExcel.map((col) => (
              <col key={col} className='w-[155px]' />
            ))}
            {dataManual.map((col) => (
              <col key={col} className='w-[185px]' />
            ))}
            <col className='w-[175px]' />
          </colgroup>

          <thead>
            <tr className='border-b border-[#E2E8F0] text-[11px] font-bold'>
              <th
                colSpan={3}
                className='bg-white px-4 py-2.5 border-r border-[#E2E8F0] text-[#475569]'
              >
                IDENTITAS DOKTER · READ ONLY
              </th>
              <th
                colSpan={dataExcel.length}
                className='bg-[#F8FAFC] px-4 py-2.5 border-r border-[#E2E8F0] text-[#2563EB]'
              >
                DATA EXCEL · READ ONLY
              </th>
              <th
                colSpan={dataManual.length}
                className='bg-[#FDF2F8] px-4 py-2.5 border-r border-[#E2E8F0] text-[#BE185D]'
              >
                TAMBAHAN MANUAL · ISI LANGSUNG DI SEL
              </th>
              <th className='bg-[#ECFDF5] px-4 py-2.5 text-[#047857] sticky right-0 z-20 border-l border-[#E2E8F0] shadow-[-4px_0_6px_-2px_rgba(0,0,0,0.05)]'>
                PREVIEW HASIL
              </th>
            </tr>

            <tr className='border-b border-[#E2E8F0] align-top bg-white'>
              <th className='px-4 py-3.5 border-r border-[#E2E8F0] bg-white'>
                <div className='font-jakarta font-bold text-[13px] text-[#0F172A]'>Nama Dokter</div>
              </th>
              <th className='px-4 py-3.5 border-r border-[#E2E8F0] bg-white'>
                <div className='font-jakarta font-bold text-[13px] text-[#0F172A]'>NIK</div>
              </th>
              <th className='px-4 py-3.5 border-r border-[#E2E8F0] bg-white'>
                <div className='font-jakarta font-bold text-[13px] text-[#0F172A]'>Profesi</div>
              </th>

              {dataExcel.map((col) => (
                <th
                  key={col}
                  className='px-4 py-3.5 border-r border-[#E2E8F0] bg-[#F8FAFC] font-normal'
                >
                  <div className='font-jakarta font-bold text-[13px] text-[#0F172A] leading-tight'>
                    {col}
                  </div>
                  <div className='font-jakarta text-[11px] text-[#94A3B8] mt-1'>
                    Nilai dari Excel
                  </div>
                </th>
              ))}

              {dataManual.map((col) => (
                <th
                  key={col}
                  className='px-4 py-3.5 border-r border-[#E2E8F0] bg-[#FDF2F8] font-normal'
                >
                  <div className='font-jakarta font-bold text-[12px] text-[#BE185D] leading-tight'>
                    {col}
                  </div>
                  <div className='font-jakarta text-[10px] text-[#64748B] mt-1'>
                    Keterangan
                  </div>
                </th>
              ))}

              <th className='px-4 py-3.5 bg-[#ECFDF5] font-normal sticky right-0 z-20 border-l border-[#E2E8F0] shadow-[-4px_0_6px_-2px_rgba(0,0,0,0.05)]'>
                <div className='font-jakarta font-bold text-[13px] text-[#047857]'>
                  Total Remunerasi
                </div>
                <div className='font-jakarta text-[11px] text-[#64748B] mt-1'>
                  Hasil akhir per dokter
                </div>
              </th>
            </tr>
          </thead>

          <tbody>
            {dataDokter.map((dokter, index) => {
              const dokterId = dokter.id || dokter.id_pegawai || index;
              const currentForm = form[`dokter_${dokterId}`] || {};

              const rjUmumData = getKategoriData(dokter, 'rjUmum', 'rj_umum');
              const riUmumData = getKategoriData(dokter, 'riUmum', 'ri_umum');
              const riBpjsData = getKategoriData(dokter, 'riBpjs', 'ri_bpjs');
              const rjBpjsData = getKategoriData(dokter, 'rjBpjs', 'rj_bpjs');

              const jasaRjUmum = rjUmumData.totalAngka * 0.17;
              const jasaRiUmum = riUmumData.totalAngka * 0.07;
              const jasaRjBpjs = rjBpjsData.totalAngka * 0.17;
              const jasaRiBpjs = riBpjsData.totalAngka * 0.07;

              // Nilai input manual RJ BPJS, RJ Umum, RI BPJS, RI Umum, & Raber
              // (jumlah pasien/tindakan murni informasional dan tidak masuk perkalian nominal)
              const nilaiManualRjBpjs = num(currentForm.rjBpjsManual) * 0.17;
              const nilaiManualRjUmum = num(currentForm.rjUmumManual) * 0.17;
              const nilaiManualRiBpjs = num(currentForm.riBpjsManual) * 0.07;
              const nilaiManualRiUmum = num(currentForm.riUmumManual) * 0.07;
              const nilaiManualRaber = num(currentForm.raberManual);

              const nilaiIgd = num(currentForm.shiftIgd) * 350000;
              const nilaiEracs = num(currentForm.eracs) * 100000;
              const nilaiPatologi = num(currentForm.patologi) * 2000;
              const nilaiXray = num(currentForm.xray) * 8000;
              const nilaiUsg = num(currentForm.usg) * 50000;
              const nilaiEcho = num(currentForm.ekokardiografi) * 75000;
              const nilaiOperasiMata = num(currentForm.operasiMata) * 260000;
              const nilaiPengurangan = num(currentForm.penguranganJasa);

              const inputAnestesi = num(currentForm.anestesi);
              const anestesi15Persen = inputAnestesi * 0.15;
              const nilaiAnestesi = anestesi15Persen * 0.4;

              const inputOperasi = num(currentForm.operasi);
              const nilaiOperasi15Persen = inputOperasi * 0.15;

              const totalManual =
                jasaRjUmum +
                jasaRiUmum +
                jasaRjBpjs +
                jasaRiBpjs +
                nilaiManualRjBpjs +
                nilaiManualRjUmum +
                nilaiManualRiBpjs +
                nilaiManualRiUmum +
                nilaiManualRaber +
                nilaiAnestesi +
                nilaiOperasi15Persen +
                nilaiIgd +
                nilaiEracs +
                nilaiPatologi +
                nilaiXray +
                nilaiUsg +
                nilaiEcho +
                nilaiOperasiMata -
                nilaiPengurangan;

              const backendTotal =
                dokter?.total_diterima !== undefined &&
                dokter?.total_diterima !== null &&
                Number(dokter.total_diterima) > 0
                  ? Number(dokter.total_diterima)
                  : null;

              const totalAkhir = backendTotal !== null ? backendTotal : totalManual;

              return (
                <tr key={dokterId} className='border-b border-[#E2E8F0] bg-white align-top'>
                  <td className='px-4 py-4 border-r border-[#E2E8F0] bg-white font-bold text-[13px] text-[#0F172A] break-words'>
                    {dokter.nama || dokter.nama_dokter || dokter.nama_pegawai || '-'}
                  </td>
                  <td className='px-4 py-4 border-r border-[#E2E8F0] bg-white text-[13px] text-[#475569] break-words'>
                    {dokter.nik || '-'}
                  </td>
                  <td className='px-4 py-4 border-r border-[#E2E8F0] bg-white text-[13px] text-[#475569] break-words'>
                    {dokter.profesi || '-'}
                  </td>

                  {kategoriConfig.map(({ camel, snake }) => {
                    const excelData = getKategoriData(dokter, camel, snake);
                    return (
                      <td
                        key={camel}
                        className='px-4 py-4 border-r border-[#E2E8F0] bg-white align-top'
                      >
                        <div className='flex flex-col gap-1'>
                          <span className='font-jakarta font-bold text-[13px] text-[#0F172A]'>
                            {excelData.pasien}{' '}
                            <span className='text-[10px] text-[#64748B] font-normal'>pasien</span>
                          </span>
                          <span className='font-jakarta text-[11px] text-[#475569]'>
                            Total: {excelData.totalTeks}
                          </span>
                          {camel === 'rjUmum' && (
                            <span className='font-jakarta text-[10px] font-semibold text-[#0F766E] mt-1'>
                              Hasil (17%): {formatRp(jasaRjUmum)}
                            </span>
                          )}
                          {camel === 'riUmum' && (
                            <span className='font-jakarta text-[10px] font-semibold text-[#0F766E] mt-1'>
                              Hasil (7%): {formatRp(jasaRiUmum)}
                            </span>
                          )}
                          {camel === 'rjBpjs' && (
                            <span className='font-jakarta text-[10px] font-semibold text-[#0F766E] mt-1'>
                              Hasil (17%): {formatRp(jasaRjBpjs)}
                            </span>
                          )}
                          {camel === 'riBpjs' && (
                            <span className='font-jakarta text-[10px] font-semibold text-[#0F766E] mt-1'>
                              Hasil (7%): {formatRp(jasaRiBpjs)}
                            </span>
                          )}
                        </div>
                      </td>
                    );
                  })}

                  {/* RJ BPJS, RJ Umum, RI BPJS, RI Umum, Raber (Manual + Jumlah Pasien/Tindakan Informasional) */}
                  {manualKategoriPelayananConfig.map((cfg) => {
                    const nilaiSubtotal = num(currentForm[cfg.nominalName]) * cfg.persen;
                    return (
                      <td key={cfg.nominalName} className='px-3 py-3 border-r border-[#E2E8F0] bg-[#FFFCFD]'>
                        <div className='flex flex-col gap-2 h-full'>
                          <div className='flex flex-col gap-1'>
                            <span className='text-[10px] text-[#64748B]'>
                              {cfg.persen === 1 ? 'Total Nominal (Rupiah)' : 'Nominal (Rupiah)'}
                            </span>
                            <Input
                              disabled={isReadOnly || isTerverifikasi}
                              name={cfg.nominalName}
                              value={currentForm[cfg.nominalName] || ''}
                              onChange={(e) => handleChange(e, dokterId)}
                              placeholder='0'
                              classname='h-[32px] text-[11px] px-2 py-1'
                            />
                          </div>
                          <div className='flex flex-col gap-1'>
                            <span className='text-[10px] text-[#64748B]'>Jumlah pasien / tindakan</span>
                            <Input
                              disabled={isReadOnly || isTerverifikasi}
                              name={cfg.pasienName}
                              value={currentForm[cfg.pasienName] || ''}
                              onChange={(e) => handleChange(e, dokterId)}
                              placeholder='0'
                              classname='h-[32px] text-[11px] px-2 py-1'
                            />
                          </div>
                          <span className='text-[10px] font-bold text-[#BE185D] mt-1'>
                            {cfg.persenLabel}
                          </span>
                          <span className='text-[9px] text-[#94A3B8] italic'>
                            {cfg.rumusLabel} • Jml pasien hanya info
                          </span>
                          <div className='mt-auto bg-[#F0FDFA] rounded p-2 mt-2'>
                            <span className='text-[9px] text-[#047857] block'>{cfg.subtotalLabel}</span>
                            <span className='text-[11px] font-bold text-[#0F766E]'>
                              {formatRp(nilaiSubtotal)}
                            </span>
                          </div>
                        </div>
                      </td>
                    );
                  })}

                  {/* IGD */}
                  <td className='px-3 py-3 border-r border-[#E2E8F0] bg-[#FFFCFD] h-full'>
                    <div className='flex flex-col gap-2 h-full'>
                      <div className='flex flex-col gap-1'>
                        <span className='text-[10px] text-[#64748B]'>Jumlah shift</span>
                        <Input
                          disabled={isReadOnly || isTerverifikasi}
                          name='shiftIgd'
                          value={currentForm.shiftIgd || ''}
                          onChange={(e) => handleChange(e, dokterId)}
                          placeholder='0'
                          classname='h-[32px] text-[11px] px-2 py-1'
                        />
                      </div>
                      <span className='text-[10px] font-bold text-[#BE185D] mt-1'>
                        Rp350.000 / shift
                      </span>
                      <span className='text-[9px] text-[#64748B]'>Persentase: — (tarif tetap)</span>
                      <span className='text-[10px] text-[#64748B]'>
                        {currentForm.shiftIgd || 0} × Rp350.000
                      </span>
                      <div className='mt-auto bg-[#F0FDFA] rounded p-2 pt-2'>
                        <span className='text-[9px] text-[#047857] block'>Subtotal IGD</span>
                        <span className='text-[11px] font-bold text-[#0F766E]'>
                          {formatRp(nilaiIgd)}
                        </span>
                      </div>
                    </div>
                  </td>

                  {/* Anestesi */}
                  <td className='px-3 py-3 border-r border-[#E2E8F0] bg-[#FFFCFD]'>
                    <div className='flex flex-col gap-2 h-full'>
                      <div className='flex flex-col gap-1'>
                        <span className='text-[10px] text-[#64748B]'>Nominal (Rupiah)</span>
                        <Input
                          disabled={isReadOnly || isTerverifikasi}
                          name='anestesi'
                          value={currentForm.anestesi || ''}
                          onChange={(e) => handleChange(e, dokterId)}
                          placeholder='0'
                          classname='h-[32px] text-[11px] px-2 py-1'
                        />
                      </div>
                      <div className='flex flex-col gap-1'>
                        <span className='text-[10px] text-[#64748B]'>Jumlah pasien / tindakan</span>
                        <Input
                          disabled={isReadOnly || isTerverifikasi}
                          name='jumlahPasienAnestesi'
                          value={currentForm.jumlahPasienAnestesi || ''}
                          onChange={(e) => handleChange(e, dokterId)}
                          placeholder='0'
                          classname='h-[32px] text-[11px] px-2 py-1'
                        />
                      </div>
                      <span className='text-[10px] text-[#64748B] mt-1'>
                        Total nilai operator: {formatRp(nilaiOperasi15Persen)}
                      </span>
                      <span className='text-[10px] font-bold text-[#BE185D]'>
                        Rumus: (Nominal × 15%) × 40%
                      </span>
                      <span className='text-[9px] text-[#94A3B8] italic'>
                        Hasil 15%: {formatRp(anestesi15Persen)} × 40% = {formatRp(nilaiAnestesi)} • Jml pasien hanya info
                      </span>
                      <div className='mt-auto bg-[#F0FDFA] rounded p-2 mt-2'>
                        <span className='text-[9px] text-[#047857] block'>Subtotal Anestesi</span>
                        <span className='text-[11px] font-bold text-[#0F766E]'>
                          {formatRp(nilaiAnestesi)}
                        </span>
                      </div>
                    </div>
                  </td>

                  {/* ERACS */}
                  <td className='px-3 py-3 border-r border-[#E2E8F0] bg-[#FFFCFD]'>
                    <div className='flex flex-col gap-2 h-full'>
                      <div className='flex flex-col gap-1'>
                        <span className='text-[10px] text-[#64748B]'>Nominal tambahan</span>
                        <Input
                          disabled={isReadOnly || isTerverifikasi}
                          name='eracs'
                          value={currentForm.eracs || ''}
                          onChange={(e) => handleChange(e, dokterId)}
                          placeholder='0'
                          classname='h-[32px] text-[11px] px-2 py-1'
                        />
                      </div>
                      <span className='text-[10px] font-bold text-[#BE185D] mt-1'>
                        Tarif: Rp100.000
                      </span>
                      <span className='text-[9px] text-[#94A3B8] italic'>
                        100.000 × jumlah eracs
                      </span>
                      <div className='mt-auto bg-[#F0FDFA] rounded p-2 mt-2'>
                        <span className='text-[9px] text-[#047857] block'>Subtotal ERACS</span>
                        <span className='text-[11px] font-bold text-[#0F766E]'>
                          {formatRp(nilaiEracs)}
                        </span>
                      </div>
                    </div>
                  </td>

                  {/* X-Ray */}
                  <td className='px-3 py-3 border-r border-[#E2E8F0] bg-[#FFFCFD]'>
                    <div className='flex flex-col gap-2 h-full'>
                      <div className='flex flex-col gap-1'>
                        <span className='text-[10px] text-[#64748B]'>Jumlah pasien</span>
                        <Input
                          disabled={isReadOnly || isTerverifikasi}
                          name='xray'
                          value={currentForm.xray || ''}
                          onChange={(e) => handleChange(e, dokterId)}
                          placeholder='0'
                          classname='h-[32px] text-[11px] px-2 py-1'
                        />
                      </div>
                      <span className='text-[10px] font-bold text-[#BE185D] mt-1'>
                        Tarif: Rp8.000 / pasien
                      </span>
                      <span className='text-[10px] text-[#64748B]'>
                        {currentForm.xray || 0} × Rp8.000
                      </span>
                      <div className='mt-auto bg-[#F0FDFA] rounded p-2 mt-2'>
                        <span className='text-[9px] text-[#047857] block'>Subtotal X-Ray</span>
                        <span className='text-[11px] font-bold text-[#0F766E]'>
                          {formatRp(nilaiXray)}
                        </span>
                      </div>
                    </div>
                  </td>

                  {/* USG */}
                  <td className='px-3 py-3 border-r border-[#E2E8F0] bg-[#FFFCFD]'>
                    <div className='flex flex-col gap-2 h-full'>
                      <div className='flex flex-col gap-1'>
                        <span className='text-[10px] text-[#64748B]'>Jumlah pasien</span>
                        <Input
                          disabled={isReadOnly || isTerverifikasi}
                          name='usg'
                          value={currentForm.usg || ''}
                          onChange={(e) => handleChange(e, dokterId)}
                          placeholder='0'
                          classname='h-[32px] text-[11px] px-2 py-1'
                        />
                      </div>
                      <span className='text-[10px] font-bold text-[#BE185D] mt-1'>
                        Tarif: Rp50.000 / pasien
                      </span>
                      <span className='text-[10px] text-[#64748B]'>
                        {currentForm.usg || 0} × Rp50.000
                      </span>
                      <span className='text-[9px] text-[#0F766E] font-semibold'>
                        Gabungan Radiologi:
                        <br />
                        {formatRp(nilaiXray)} + {formatRp(nilaiUsg)} = {formatRp(nilaiXray + nilaiUsg)}
                      </span>
                      <div className='mt-auto bg-[#F0FDFA] rounded p-2 mt-2'>
                        <span className='text-[9px] text-[#047857] block'>Subtotal USG</span>
                        <span className='text-[11px] font-bold text-[#0F766E]'>
                          {formatRp(nilaiUsg)}
                        </span>
                      </div>
                    </div>
                  </td>

                  {/* Patologi Klinik */}
                  <td className='px-3 py-3 border-r border-[#E2E8F0] bg-[#FFFCFD]'>
                    <div className='flex flex-col gap-2 h-full'>
                      <div className='flex flex-col gap-1'>
                        <span className='text-[10px] text-[#64748B]'>Jumlah tindakan</span>
                        <Input
                          disabled={isReadOnly || isTerverifikasi}
                          name='patologi'
                          value={currentForm.patologi || ''}
                          onChange={(e) => handleChange(e, dokterId)}
                          placeholder='0'
                          classname='h-[32px] text-[11px] px-2 py-1'
                        />
                      </div>
                      <span className='text-[10px] font-bold text-[#BE185D] mt-1'>
                        Tarif: Rp2.000 / tindakan
                      </span>
                      <span className='text-[10px] text-[#64748B]'>
                        {currentForm.patologi || 0} × Rp2.000
                      </span>
                      <div className='mt-auto bg-[#F0FDFA] rounded p-2 mt-2'>
                        <span className='text-[9px] text-[#047857] block'>Subtotal Patologi</span>
                        <span className='text-[11px] font-bold text-[#0F766E]'>
                          {formatRp(nilaiPatologi)}
                        </span>
                      </div>
                    </div>
                  </td>

                  {/* Ekokardiografi */}
                  <td className='px-3 py-3 border-r border-[#E2E8F0] bg-[#FFFCFD]'>
                    <div className='flex flex-col gap-2 h-full'>
                      <div className='flex flex-col gap-1'>
                        <span className='text-[10px] text-[#64748B]'>Jumlah pasien</span>
                        <Input
                          disabled={isReadOnly || isTerverifikasi}
                          name='ekokardiografi'
                          value={currentForm.ekokardiografi || ''}
                          onChange={(e) => handleChange(e, dokterId)}
                          placeholder='0'
                          classname='h-[32px] text-[11px] px-2 py-1'
                        />
                      </div>
                      <span className='text-[10px] font-bold text-[#BE185D] mt-1'>
                        Tarif: Rp75.000 / pasien
                      </span>
                      <span className='text-[10px] text-[#64748B]'>
                        {currentForm.ekokardiografi || 0} × Rp75.000
                      </span>
                      <div className='mt-auto bg-[#F0FDFA] rounded p-2 mt-2'>
                        <span className='text-[9px] text-[#047857] block'>Subtotal Ekokardiografi</span>
                        <span className='text-[11px] font-bold text-[#0F766E]'>
                          {formatRp(nilaiEcho)}
                        </span>
                      </div>
                    </div>
                  </td>

                  {/* Operasi Mata */}
                  <td className='px-3 py-3 border-r border-[#E2E8F0] bg-[#FFFCFD]'>
                    <div className='flex flex-col gap-2 h-full'>
                      <div className='flex flex-col gap-1'>
                        <span className='text-[10px] text-[#64748B]'>Nominal tambahan</span>
                        <Input
                          disabled={isReadOnly || isTerverifikasi}
                          name='operasiMata'
                          value={currentForm.operasiMata || ''}
                          onChange={(e) => handleChange(e, dokterId)}
                          placeholder='0'
                          classname='h-[32px] text-[11px] px-2 py-1'
                        />
                      </div>
                      <span className='text-[10px] font-bold text-[#BE185D] mt-1'>
                        Tarif: Rp260.000
                      </span>
                      <span className='text-[9px] text-[#94A3B8] italic'>
                        jumlah operator × 260.000
                      </span>
                      <div className='mt-auto bg-[#F0FDFA] rounded p-2 mt-2'>
                        <span className='text-[9px] text-[#047857] block'>Subtotal Operasi Mata</span>
                        <span className='text-[11px] font-bold text-[#0F766E]'>
                          {formatRp(nilaiOperasiMata)}
                        </span>
                      </div>
                    </div>
                  </td>

                  {/* Operasi */}
                  <td className='px-3 py-3 border-r border-[#E2E8F0] bg-[#FFFCFD]'>
                    <div className='flex flex-col gap-2 h-full'>
                      <div className='flex flex-col gap-1'>
                        <span className='text-[10px] text-[#64748B]'>Nominal (Rupiah)</span>
                        <Input
                          disabled={isReadOnly || isTerverifikasi}
                          name='operasi'
                          value={currentForm.operasi || ''}
                          onChange={(e) => handleChange(e, dokterId)}
                          placeholder='0'
                          classname='h-[32px] text-[11px] px-2 py-1'
                        />
                      </div>
                      <div className='flex flex-col gap-1'>
                        <span className='text-[10px] text-[#64748B]'>Jumlah pasien / tindakan</span>
                        <Input
                          disabled={isReadOnly || isTerverifikasi}
                          name='jumlahPasienOperasi'
                          value={currentForm.jumlahPasienOperasi || ''}
                          onChange={(e) => handleChange(e, dokterId)}
                          placeholder='0'
                          classname='h-[32px] text-[11px] px-2 py-1'
                        />
                      </div>
                      <span className='text-[10px] font-bold text-[#BE185D] mt-1'>
                        Dikalikan 15%
                      </span>
                      <span className='text-[9px] text-[#94A3B8] italic'>
                        Nominal × 15% • Jml pasien hanya info
                      </span>
                      <div className='mt-auto bg-[#F0FDFA] rounded p-2 mt-2'>
                        <span className='text-[9px] text-[#047857] block'>Subtotal Operasi (15%)</span>
                        <span className='text-[11px] font-bold text-[#0F766E]'>
                          {formatRp(nilaiOperasi15Persen)}
                        </span>
                      </div>
                    </div>
                  </td>

                  {/* Pengurangan Jasa Pelayanan */}
                  <td className='px-3 py-3 border-r border-[#E2E8F0] bg-[#FFFCFD]'>
                    <div className='flex flex-col gap-2 h-full'>
                      <div className='flex flex-col gap-1'>
                        <span className='text-[10px] text-[#64748B]'>Nominal pengurangan</span>
                        <Input
                          disabled={isReadOnly || isTerverifikasi}
                          name='penguranganJasa'
                          value={currentForm.penguranganJasa || ''}
                          onChange={(e) => handleChange(e, dokterId)}
                          placeholder='0'
                          classname='h-[32px] text-[11px] px-2 py-1'
                        />
                      </div>
                      <span className='text-[9px] text-[#94A3B8] italic mt-1'>
                        Nominal pengurangan jasa
                      </span>
                      <div className='mt-auto bg-[#F0FDFA] rounded p-2 mt-2'>
                        <span className='text-[9px] text-[#047857] block'>Subtotal Pengurangan</span>
                        <span className='text-[11px] font-bold text-[#0F766E]'>
                          {formatRp(nilaiPengurangan)}
                        </span>
                      </div>
                    </div>
                  </td>

                  {/* Preview Hasil (Sticky Right) */}
                  <td className='px-3 md:px-4 py-4 bg-[#ECFDF5] sticky right-0 z-20 border-l border-[#E2E8F0] shadow-[-4px_0_6px_-2px_rgba(0,0,0,0.05)]'>
                    <div className='flex flex-col gap-1'>
                      <span className='font-jakarta font-bold text-[13px] md:text-[15px] text-[#047857] break-words'>
                        {formatRp(totalAkhir)}
                      </span>
                      <span className='font-jakarta text-[10px] text-[#64748B]'>
                        Total Remunerasi
                      </span>
                    </div>
                  </td>
                </tr>
              );
            })}
          </tbody>
        </table>
      </div>

      {showActionButtons && tampilkanSubmitActions && (
        <div className='flex flex-col-reverse sm:flex-row items-stretch sm:items-center justify-end mt-5 gap-3'>
          {isTerverifikasi && (
            <Button
              namaBtn='Terverifikasi'
              bg='!bg-[#CBD5E1]'
              classname='!border !border-[#CBD5E1] cursor-not-allowed pointer-events-none w-full sm:w-auto justify-center'
              textColor='!text-[#64748B]'
              icon='akar-icons:check'
              disabled
            />
          )}

          {!isTerverifikasi && isMenungguVerifikasi && isKetua && (
            <>
              <Button
                namaBtn='Reset'
                icon='carbon:reset'
                bg='bg-white'
                classname='border border-[#0F766E] w-full sm:w-auto justify-center'
                textColor='text-[#0F766E]'
                onClick={onReset}
                disabled={isActionLoading}
              />
              <Button
                namaBtn={isActionLoading ? 'Memproses...' : 'Verifikasi'}
                bg='bg-[#16B5A8]'
                classname='border border-[#16B5A8] w-full sm:w-auto justify-center'
                textColor='text-white'
                icon='akar-icons:check'
                onClick={onVerifikasi}
                disabled={isActionLoading}
              />
            </>
          )}

          {!isTerverifikasi && !isMenungguVerifikasi && (
            <>
              <Button
                namaBtn='Reset'
                icon='carbon:reset'
                bg='bg-white'
                classname='border border-[#0F766E] w-full sm:w-auto justify-center'
                textColor='text-[#0F766E]'
                onClick={onReset}
                disabled={isActionLoading}
              />
              <Button
                namaBtn={isActionLoading ? 'Memproses...' : isSuperAdmin ? 'Ajukan Verifikasi' : 'Verifikasi'}
                bg='bg-[#16B5A8]'
                classname='border border-[#16B5A8] w-full sm:w-auto justify-center'
                textColor='text-white'
                icon={isSuperAdmin ? 'akar-icons:send' : 'akar-icons:check'}
                onClick={onVerifikasi}
                disabled={isActionLoading}
              />
            </>
          )}
        </div>
      )}
    </div>
  );
};

export default CardInputManual;