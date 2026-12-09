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

  const handleLihatSlipGaji = () => {
    if (!id_periode) return;
    navigate(`/Pegawai/Slip-gaji/${id_periode}`);
  };

  return (
    <div className="mx-4 sm:mx-7 font-jakarta min-w-0 overflow-x-clip">
      <Navbar />
      <div className="mt-4 sm:mt-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3 min-w-0">
        <div className="min-w-0">
          <Label
            namaLabel="Rincian Remunerasi"
            classname="font-bold text-[20px] sm:text-[24px] text-[#0F172A] leading-snug break-words"
          />
          <Label
            namaLabel={`Riwayat remunerasi Anda untuk periode ${namaPeriode}.`}
            classname="font-inter text-[12px] sm:text-[14px] text-[#64748B] leading-snug break-words mt-0.5"
          />
        </div>
        <div className="w-full sm:w-auto shrink-0">
          <Button
            namaBtn="Lihat Slip Gaji"
            bg="bg-[#14B8A6]"
            classname="w-full sm:w-auto"
            onClick={handleLihatSlipGaji}
            disabled={!id_periode}
          />
        </div>
      </div>
      <div className="mt-4 sm:mt-5 min-w-0">
        {isLoading ? (
          <div className="flex justify-center p-8 sm:p-10">
            <Label namaLabel="Memuat data remunerasi..." classname="text-[#64748B] text-[13px] sm:text-[14px]" />
          </div>
        ) : detailData ? (
          <div className="min-w-0">
            <CardProfilDokter data={detailData} />
            <RincianRemunerasi data={detailData} />
            <div className="mt-4 sm:mt-5 mb-8 sm:mb-10">
              <Button
                namaBtn="Kembali"
                icon="akar-icons:arrow-left"
                bg="bg-white"
                classname="border border-[#0F766E] w-full sm:w-auto"
                textColor="text-[#0F766E]"
                onClick={() => navigate('/riwayat-remunerasi')}
              />
            </div>
          </div>
        ) : (
          <div className="flex flex-col justify-center items-center p-8 sm:p-10 gap-3 min-w-0">
            <Label
              namaLabel={errorMsg || 'Data remunerasi tidak ditemukan.'}
              classname="text-red-500 text-[13px] sm:text-[14px] text-center break-words"
            />
            <Button
              namaBtn="Kembali"
              bg="bg-white"
              classname="border border-red-500 w-full sm:w-auto"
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