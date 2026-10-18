import React, { useEffect, useMemo, useState } from 'react';
import Label from '../../atoms/Label';
import Dropdown from '../../atoms/Dropdown/Dropdown';
import type { DropdownOption } from '../../atoms/Dropdown/Dropdown';

interface PeriodeFilterProps {
  namaPeriode: string;                       // "September 2026"
  onChange?: (idPeriode: number) => void;    // ⬅️ kirim id_periode
  disabled?: boolean;
  classname?: string;
}

const BULAN_LIST = [
  'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
  'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
];

const TAHUN_LIST = ['2026', '2027'];

// ⬇️ MAPPING: (bulan, tahun) → id_periode
// sesuaikan dengan data dari backend kamu
const PERIODE_MAP: Record<string, number> = {
  'Juli 2026': 1,
  'Agustus 2026': 2,
  'September 2026': 3,
  // tambah sesuai backend
};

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

  const [bulan, setBulan] = useState(bulanAwal);
  const [tahun, setTahun] = useState(tahunAwal);

  useEffect(() => {
    setBulan(bulanAwal);
    setTahun(tahunAwal);
  }, [bulanAwal, tahunAwal]);

  const bulanOptions: DropdownOption[] = BULAN_LIST.map((b) => ({ label: b, value: b }));
  const tahunOptions: DropdownOption[] = TAHUN_LIST.map((t) => ({ label: t, value: t }));

  const handleBulanChange = (val: string | number) => {
    const newBulan = String(val);
    setBulan(newBulan);

    // cari id_periode dari mapping
    const key = `${newBulan} ${tahun}`;
    const id = PERIODE_MAP[key];
    if (id !== undefined) onChange?.(id);
    else console.warn(`Periode "${key}" tidak ada di mapping`);
  };

  const handleTahunChange = (val: string | number) => {
    const newTahun = String(val);
    setTahun(newTahun);

    const key = `${bulan} ${newTahun}`;
    const id = PERIODE_MAP[key];
    if (id !== undefined) onChange?.(id);
    else console.warn(`Periode "${key}" tidak ada di mapping`);
  };

  return (
    <div className={`flex items-center gap-3 ${classname} bg-white p-3 rounded-xl border-[#CCFBF1]`}>
      <Label namaLabel="Periode: " classname='font-bold text-[12px] text-[#64748B]' />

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