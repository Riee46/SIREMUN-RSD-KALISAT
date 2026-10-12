import React, { useEffect, useMemo, useState } from 'react';
import Label from '../../atoms/Label';
import Dropdown from '../../atoms/Dropdown/Dropdown';
import type { DropdownOption } from '../../atoms/Dropdown/Dropdown';

interface PeriodeFilterProps {
  namaPeriode: string;                       // "September 2026"
  onChange?: (bulan: string, tahun: string) => void;
  disabled?: boolean;
  classname?: string;
}

const BULAN_LIST = [
  'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
  'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
];

const TAHUN_LIST = ['2024', '2025', '2026', '2027'];

const PeriodeFilter = ({
  namaPeriode,
  onChange,
  disabled = false,
  classname = '',
}: PeriodeFilterProps) => {
  const [bulanAwal, tahunAwal] = useMemo(() => {
    const parts = (namaPeriode ?? '').trim().split(' ');
    return [parts[0] ?? 'September', parts[1] ?? '2026'];
  }, [namaPeriode]);

  // state lokal biar dropdown langsung update walau fetch belum selesai
  const [bulan, setBulan] = useState(bulanAwal);
  const [tahun, setTahun] = useState(tahunAwal);

  // sinkronkan kalau data dari API berubah
  useEffect(() => {
    setBulan(bulanAwal);
    setTahun(tahunAwal);
  }, [bulanAwal, tahunAwal]);

  const bulanOptions: DropdownOption[] = BULAN_LIST.map((b) => ({ label: b, value: b }));
  const tahunOptions: DropdownOption[] = TAHUN_LIST.map((t) => ({ label: t, value: t }));

  const handleBulanChange = (val: string | number) => {
    const newBulan = String(val);
    setBulan(newBulan);
    onChange?.(newBulan, tahun);
  };

  const handleTahunChange = (val: string | number) => {
    const newTahun = String(val);
    setTahun(newTahun);
    onChange?.(bulan, newTahun);
  };

  return (
    <div className={`flex items-center gap-3 ${classname}`}>
      <Label namaLabel="Periode : " classname='font-bold text-[14px]' />

      <Dropdown
        options={bulanOptions}
        value={bulan}
        onChange={handleBulanChange}
        disabled={disabled}
      />

      <Dropdown
        options={tahunOptions}
        value={tahun}
        onChange={handleTahunChange}
        disabled={disabled}
      />
    </div>
  );
};

export default PeriodeFilter;