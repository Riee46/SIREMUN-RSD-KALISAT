import React, { useEffect, useState } from 'react';
import { useParams, useNavigate } from 'react-router-dom';
import { remunerasiService } from '../../../../services/RemunerasiService';
import { useAuth } from '../../../../contexts/AuthContext';
import Navbar from '../../../ui/molecules/Navbar/Navbar';
import CardProfilDokter from '../../../ui/molecules/Remunerasi/Riwayat Remunerasi/CardProfilDokter';
import Label from '../../../ui/atoms/Label';
import RincianRemunerasi from '../../../ui/molecules/Remunerasi/Riwayat Remunerasi/RincianRemunerasi';
import Button from '../../../ui/atoms/Button';

const DetailRiwayatTenagaMedis = () => {
  const { id_periode } = useParams();
  const navigate = useNavigate();
  const { user } = useAuth();

  const [detailData, setDetailData] = useState<any>(null);
  const [isLoading, setIsLoading] = useState(false);
  const [errorMsg, setErrorMsg] = useState('');

  useEffect(() => {
    const fetchDetail = async () => {
      if (!id_periode) {
        setErrorMsg('ID Periode tidak valid di URL.');
        return;
      }

      setIsLoading(true);
      setErrorMsg('');
      setDetailData(null);

      try {
        const res = await remunerasiService.getRincianRiwayat(
          id_periode,
          user?.id_pegawai ? { id_pegawai: String(user.id_pegawai) } : undefined
        );

        const payload = res?.data ?? res;

        if (payload && typeof payload === 'object' && Object.keys(payload).length > 0) {
          setDetailData(payload);
        } else {
          setErrorMsg('Data rincian remunerasi tidak ditemukan.');
        }
      } catch (error: any) {
        console.error('Gagal mengambil detail remunerasi:', error);
        setErrorMsg(
          error?.response?.data?.message || 'Terjadi kesalahan saat mengambil data.'
        );
      } finally {
        setIsLoading(false);
      }
    };

    fetchDetail();
  }, [id_periode, user]);

  const namaPeriode =
    detailData?.header?.periode ??
    detailData?.periode?.nama_periode ??
    detailData?.nama_periode ??
    '...';

  const targetPeriodeId =
    id_periode ||
    detailData?.header?.id_periode ||
    detailData?.id_periode ||
    detailData?.periode?.id_periode;

  const handleLihatSlipGaji = () => {
    if (!targetPeriodeId) return;
    navigate(`/Pegawai/Slip-gaji/${targetPeriodeId}`);
  };

  return (
    <div className="mx-4 md:mx-7 font-jakarta">
      <Navbar />
      <div className="mt-4 md:mt-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
          <Label
            namaLabel="Rincian Remunerasi"
            classname="font-bold text-[20px] md:text-[24px] text-[#0F172A]"
          />
          <Label
            namaLabel={`Riwayat remunerasi Anda untuk periode ${namaPeriode}.`}
            classname="font-inter text-[13px] md:text-[14px] text-[#64748B]"
          />
        </div>
        <div className="w-full sm:w-auto shrink-0">
          <Button
            namaBtn="Lihat Slip Gaji"
            bg="bg-[#14B8A6]"
            classname="w-full sm:w-auto justify-center"
            onClick={handleLihatSlipGaji}
            disabled={!targetPeriodeId}
          />
        </div>
      </div>
      <div className="mt-5">
        {isLoading ? (
          <div className="flex justify-center p-8 md:p-10">
            <Label namaLabel="Memuat data remunerasi..." classname="text-[#64748B]" />
          </div>
        ) : detailData ? (
          <div>
            <CardProfilDokter data={detailData} />
            <RincianRemunerasi data={detailData} />
            <div className="mt-5 mb-10">
              <Button
                namaBtn="Kembali"
                icon="akar-icons:arrow-left"
                bg="bg-white"
                classname="border border-[#0F766E] w-full sm:w-auto justify-center"
                textColor="text-[#0F766E]"
                onClick={() => navigate('/riwayat-remunerasi')}
              />
            </div>
          </div>
        ) : (
          <div className="flex flex-col justify-center items-center p-8 md:p-10 gap-3 text-center">
            <Label
              namaLabel={errorMsg || 'Data remunerasi tidak ditemukan.'}
              classname="text-red-500 text-[13px] md:text-[14px]"
            />
            <Button
              namaBtn="Kembali"
              bg="bg-white"
              classname="border border-red-500 w-full sm:w-auto justify-center"
              textColor="text-red-500"
              onClick={() => navigate('/riwayat-remunerasi')}
            />
          </div>
        )}
      </div>
    </div>
  );
};

export default DetailRiwayatTenagaMedis;