import React, { useEffect, useState } from 'react';
import { useNavigate } from 'react-router-dom';
import Navbar from '../../../ui/molecules/Navbar/Navbar';
import CardRiwayat from '../../../ui/molecules/Remunerasi/Riwayat Remunerasi/CardRiwayat';
import { useAuth } from '../../../../contexts/AuthContext';
import { remunerasiService } from '../../../../services/RemunerasiService';
import Label from '../../../ui/atoms/Label';

const RiwayatTenagaMedis = () => {
  const navigate = useNavigate();
  const { user } = useAuth();
  const [daftarTahun, setDaftarTahun] = useState<any[]>([]);
  const [totalPeriode, setTotalPeriode] = useState<number | undefined>(undefined);
  const [isLoading, setIsLoading] = useState(false);
  const [errorMsg, setErrorMsg] = useState('');

  useEffect(() => {
    const fetchRiwayat = async () => {
      setIsLoading(true);
      setErrorMsg('');

      const resolvedIdPegawai =
        user?.id_pegawai ??
        user?.pegawai?.id_pegawai ??
        user?.pegawai_id ??
        user?.id;

      try {
        const res = await remunerasiService.getRiwayatPeriode(
          resolvedIdPegawai ? { id_pegawai: String(resolvedIdPegawai) } : undefined
        );

        const payload = res?.data ?? res;

        if (Array.isArray(payload)) {
          setDaftarTahun(payload);
        } else if (Array.isArray(payload?.daftar_tahun)) {
          setDaftarTahun(payload.daftar_tahun);
          if (typeof payload.total_periode === 'number') {
            setTotalPeriode(payload.total_periode);
          }
        } else if (Array.isArray(payload?.riwayat)) {
          setDaftarTahun(payload.riwayat);
        } else if (Array.isArray(payload?.periode)) {
          setDaftarTahun([
            {
              tahun: new Date().getFullYear(),
              daftar_periode: payload.periode,
            },
          ]);
        } else {
          setDaftarTahun([]);
        }
      } catch (error: any) {
        console.error('Gagal mengambil riwayat periode:', error);
        setDaftarTahun([]);
        setErrorMsg(
          error?.response?.data?.message || 'Gagal memuat riwayat periode remunerasi.'
        );
      } finally {
        setIsLoading(false);
      }
    };

    fetchRiwayat();
  }, [user]);

  const handleBack = () => {
    navigate('/');
  };

  const handleRincian = (id_periode: number) => {
    navigate(`/riwayat-remunerasi/detail/${id_periode}`);
  };

  return (
    <div className="mx-3 sm:mx-7 pb-8 sm:pb-0 min-w-0">
      <Navbar />
      <div className="mt-3 sm:mt-5 min-w-0">
        {isLoading ? (
          <div className="flex justify-center p-6 sm:p-10">
            <Label namaLabel="Memuat data periode..." classname="text-[#64748B] text-[13px] sm:text-[14px]" />
          </div>
        ) : errorMsg ? (
          <div className="flex flex-col items-center justify-center p-6 sm:p-10 gap-3 text-center">
            <Label namaLabel={errorMsg} classname="text-red-500 text-[13px] sm:text-[14px] break-words" />
            <button
              type="button"
              onClick={handleBack}
              className="px-4 py-2 rounded border border-[#0F766E] text-[#0F766E] bg-white text-sm cursor-pointer"
            >
              Kembali
            </button>
          </div>
        ) : (
          <CardRiwayat
            daftarTahun={daftarTahun}
            totalPeriode={totalPeriode}
            pegawaiInfo={user}
            onCancel={handleBack}
            onRincian={handleRincian}
          />
        )}
      </div>
    </div>
  );
};

export default RiwayatTenagaMedis;