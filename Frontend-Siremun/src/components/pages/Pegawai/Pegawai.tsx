import React, { useState } from 'react'
import DetailPegawai from './DetailPegawai';
import DataPegawai from './DataPegawai';

const Pegawai = () => {
    const [step, setStep] = useState<'data-pegawai' | 'detail-pegawai'>('data-pegawai');
    const [selectedPegawai, setSelectedPegawai] = useState<any>(null); 

    const handleDetail = (pegawai: any) => {
        setSelectedPegawai(pegawai);
        setStep('detail-pegawai');
    };

    return (
    <div>
        {
            step === 'data-pegawai' ? (
                <DataPegawai onDetailClick={handleDetail}/>
            ) : (
                <DetailPegawai pegawai={selectedPegawai} onBack={() => setStep('data-pegawai')}/>
            )
        }
    </div>
  )
}

export default Pegawai