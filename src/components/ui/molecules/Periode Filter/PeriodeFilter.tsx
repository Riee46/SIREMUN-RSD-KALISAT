import React, { useEffect, useMemo, useState } from 'react';
import Label from '../../atoms/Label';
import Dropdown from '../../atoms/Dropdown/Dropdown';
import type { DropdownOption } from '../../atoms/Dropdown/Dropdown';
import { dashboardService } from '../../../../services/Dashboard';

interface PeriodeFilterProps {
  namaPeriode: string;                       // "September 2026"
  onChange?: (idPeriode: number | undefined) => void;    // ⬅️ kirim id_periode
  disabled?: boolean;
  classname?: string;
}

const BULAN_LIST = [
  'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
  'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
];

const TAHUN_LIST = ['2026', '2027'];

const PERIODE_MAP_DEFAULT: Record<string, number> = {
  'Juli 2026': 1,
  'Agustus 2026': 2,
  'September 2026': 3,
};

const PeriodeFilter = ({
  namaPeriode,
  onChange,
  disabled = false,
  classname = '',
}: PeriodeFilterProps) => {
  const [periodeMap, setPeriodeMap] = useState<Record<string, number>>(PERIODE_MAP_DEFAULT);

  useEffect(() => {
    dashboardService.getPeriodeList()
      .then((list) => {
        if (list && Array.isArray(list)) {
          const map: Record<string, number> = { ...PERIODE_MAP_DEFAULT };
          list.forEach((p) => {
            if (p.nama_periode && p.id_periode) {
              map[p.nama_periode.trim()] = p.id_periode;
            }
          });
          setPeriodeMap(map);
        }
      })
      .catch((err) => {
        console.error("Gagal memuat list periode:", err);
      });
  }, []);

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

    const key = `${newBulan} ${tahun}`;
    const id = periodeMap[key];
    onChange?.(id);
  };

  const handleTahunChange = (val: string | number) => {
    const newTahun = String(val);
    setTahun(newTahun);

    const key = `${bulan} ${newTahun}`;
    const id = periodeMap[key];
    onChange?.(id);
  };

  return (
    <div className={`flex flex-wrap sm:flex-nowrap items-center gap-2 sm:gap-3 ${classname} bg-white p-2.5 sm:p-3 rounded-xl border-[#CCFBF1] max-w-full min-w-0`}>
      <Label namaLabel="Periode: " classname='font-bold text-[11px] sm:text-[12px] text-[#64748B] shrink-0' />

      <div className='min-w-0 flex-1 sm:flex-initial'>
        <Dropdown
          options={bulanOptions}
          value={bulan}
          onChange={handleBulanChange}
          disabled={disabled}
        />
      </div>

      <div className='min-w-0 shrink-0'>
        <Dropdown
          options={tahunOptions}
          value={tahun}
          onChange={handleTahunChange}
          disabled={disabled}
        />
      </div>
    </div>
  );
};

export default PeriodeFilter;