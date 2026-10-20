import React from 'react'
import Navbar from '../../ui/molecules/Navbar/Navbar'
import Label from '../../ui/atoms/Label'
import { Icon } from '@iconify/react'
import ProfileBox from '../../ui/molecules/ProfileBox/ProfileBox'
import { useAuth } from '../../../contexts/AuthContext'
import Button from '../../ui/atoms/Button'

interface DetailPegawaiProps {
  pegawai: any;
  onBack: () => void;
}

const DetailPegawai = ({pegawai, onBack}: DetailPegawaiProps) => {

    const { user } = useAuth()
  return (
    <div className='mx-7'>
        <Navbar/>
        <div className='mt-3'>
            <Label namaLabel='Detail Pegawai' classname='font-jakarta font-bold text-[#0F172A] text-[24px]'/>
            <Label namaLabel='Informasi lengkap pegawai RSD Kalisat Jember. Data hanya dapat dilihat.' classname='font-inter text-[14px] text-[#64748B]'/>
        </div>
        <div>
            <div className='bg-white border rounded-xl rounded-b border-[#F1F5F9] mt-8'>
                <div className='mx-5 py-4'>
                    <div className='flex gap-4'>
                        <div className='bg-[#99F6E480] w-10 h-10 flex items-center justify-center rounded-xl'>
                            <Icon icon={'material-symbols-light:perm-contact-calendar'}/>
                        </div>
                        <div>
                            <Label namaLabel='Data Pribadi' classname='font-bold font-jakarta text-[16px]'/>
                            <Label namaLabel='Identitas dan informasi pribadi pegawai' classname='font-inter text-[12px] text-[#64748B]'/>
                        </div>
                    </div>
                </div>
            </div>
            <div className='bg-white border-x border-b border-[#F1F5F9] rounded-t rounded-xl pb-5 mt-'>
                <div className='grid grid-cols-2 grid-rows-5 gap-4 mx-5 pt-5'>
                    <ProfileBox namaLabel='Nama Lengkap' dataLabel={user?.nama}/>
                    <ProfileBox namaLabel='Email' dataLabel={user?.email}/>
                    <ProfileBox namaLabel='NIK' dataLabel={user?.nik}/>
                    <ProfileBox namaLabel='NIP' dataLabel={user?.nip}/>
                    <ProfileBox namaLabel='Nomor WhatsApp' dataLabel={user?.nomor_whatsapp}/>
                    <ProfileBox namaLabel='Tanggal Lahir' dataLabel='-'/>
                    <ProfileBox namaLabel='Jenis Kelamin' dataLabel='-'/>
                    <ProfileBox namaLabel='Agama' dataLabel='-'/>
                    <ProfileBox namaLabel='Status Pernikahan' dataLabel='-'/>
                    <ProfileBox namaLabel='Pendidikan Terakhir' dataLabel='-'/>
                </div>
                <div className='mx-5 pt-4'>
                    <ProfileBox namaLabel='Alamat' dataLabel='-'/>
                </div>
            </div>
        </div>

        <div>
            <div className='bg-white border rounded-xl rounded-b border-[#F1F5F9] mt-8'>
                <div className='mx-5 py-4'>
                    <div className='flex gap-4'>
                        <div className='bg-[#99F6E480] w-10 h-10 flex items-center justify-center rounded-xl'>
                            <Icon icon={'famicons:bag-add-sharp'}/>
                        </div>
                        <div>
                            <Label namaLabel='Data Kepegawaian' classname='font-bold font-jakarta text-[16px]'/>
                            <Label namaLabel='Jabatan, penempatan, dan riwayat kepegawaian' classname='font-inter text-[12px] text-[#64748B]'/>
                        </div>
                    </div>
                </div>
            </div>
            <div className='bg-white border-x border-b border-[#F1F5F9] rounded-t rounded-xl pb-5 mt-'>
                <div className='grid grid-cols-2 grid-rows-5 gap-4 mx-5 pt-5'>
                    <ProfileBox namaLabel='Jabatan' dataLabel={user?.jabatan}/>
                    <ProfileBox namaLabel='Profesi' dataLabel={user?.profesi}/>
                    <ProfileBox namaLabel='Pangkat Sekarang' dataLabel='-'/>
                    <ProfileBox namaLabel='Golongan Ruang' dataLabel='-'/>
                    <ProfileBox namaLabel='Unit Kerja' dataLabel='-'/>
                    <ProfileBox namaLabel='Jenis Pegawai' dataLabel='-'/>
                    <ProfileBox namaLabel='Tanggal Masuk' dataLabel='-'/>
                    <ProfileBox namaLabel='Masa Kerja' dataLabel='-'/>
                    <ProfileBox namaLabel='TMT CPNS' dataLabel='-'/>
                    <ProfileBox namaLabel='TMT PNS' dataLabel='-'/>
                </div>
                <div className='mx-5 pt-4'>
                    <ProfileBox namaLabel='TMT Pangkat Terakhir' dataLabel='-'/>
                </div>
            </div>
            <div className='start-end mt-5'>
                <Button onClick={onBack} namaBtn='Kembali' classname='font-inter' bg='bg-[#14B8A6]'/>
            </div>
        </div>
    </div>
  )
}

export default DetailPegawai