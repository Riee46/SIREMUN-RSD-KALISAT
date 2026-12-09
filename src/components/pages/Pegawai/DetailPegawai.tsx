import React from 'react'
import Navbar from '../../ui/molecules/Navbar/Navbar'
import Label from '../../ui/atoms/Label'
import { Icon } from '@iconify/react'
import ProfileBox from '../../ui/molecules/ProfileBox/ProfileBox'
import Button from '../../ui/atoms/Button'
import type { PegawaiItem } from '../../../services/PegawaiService'

interface DetailPegawaiProps {
  pegawai: PegawaiItem | null;
  onBack: () => void;
}

const DetailPegawai = ({ pegawai, onBack }: DetailPegawaiProps) => {
  return (
    <div className='mx-3 sm:mx-7 pb-8 sm:pb-0 min-w-0'>
        <Navbar/>
        <div className='mt-3 min-w-0'>
            <Label namaLabel='Detail Pegawai' classname='font-jakarta font-bold text-[#0F172A] text-[20px] sm:text-[24px]'/>
            <Label namaLabel='Informasi lengkap pegawai RSD Kalisat Jember. Data hanya dapat dilihat.' classname='font-inter text-[12px] sm:text-[14px] text-[#64748B]'/>
        </div>
        <div className='min-w-0'>
            <div className='bg-white border rounded-xl rounded-b border-[#F1F5F9] mt-5 sm:mt-8 min-w-0'>
                <div className='mx-4 sm:mx-5 py-3.5 sm:py-4'>
                    <div className='flex gap-3 sm:gap-4 items-center min-w-0'>
                        <div className='bg-[#99F6E480] w-10 h-10 flex items-center justify-center rounded-xl shrink-0'>
                            <Icon icon={'material-symbols-light:perm-contact-calendar'} className='w-5 h-5'/>
                        </div>
                        <div className='min-w-0'>
                            <Label namaLabel='Data Pribadi' classname='font-bold font-jakarta text-[15px] sm:text-[16px]'/>
                            <Label namaLabel='Identitas dan informasi pribadi pegawai' classname='font-inter text-[11px] sm:text-[12px] text-[#64748B]'/>
                        </div>
                    </div>
                </div>
            </div>
            <div className='bg-white border-x border-b border-[#F1F5F9] rounded-t rounded-xl pb-4 sm:pb-5 min-w-0'>
                <div className='grid grid-cols-1 sm:grid-cols-2 sm:grid-rows-5 gap-3 sm:gap-4 mx-4 sm:mx-5 pt-4 sm:pt-5'>
                    <ProfileBox namaLabel='Nama Lengkap' dataLabel={pegawai?.nama_pegawai || '-'}/>
                    <ProfileBox namaLabel='Email' dataLabel={pegawai?.akun?.email || '-'}/>
                    <ProfileBox namaLabel='NIK' dataLabel={pegawai?.nik || '-'}/>
                    <ProfileBox namaLabel='NIP' dataLabel={pegawai?.nip || '-'}/>
                    <ProfileBox namaLabel='Nomor WhatsApp' dataLabel={pegawai?.akun?.nomor_whatsapp || '-'}/>
                    <ProfileBox namaLabel='Tanggal Lahir' dataLabel='-'/>
                    <ProfileBox namaLabel='Jenis Kelamin' dataLabel='-'/>
                    <ProfileBox namaLabel='Agama' dataLabel='-'/>
                    <ProfileBox namaLabel='Status Pernikahan' dataLabel='-'/>
                    <ProfileBox namaLabel='Pendidikan Terakhir' dataLabel='-'/>
                </div>
                <div className='mx-4 sm:mx-5 pt-3 sm:pt-4'>
                    <ProfileBox namaLabel='Alamat' dataLabel='-'/>
                </div>
            </div>
        </div>

        <div className='min-w-0'>
            <div className='bg-white border rounded-xl rounded-b border-[#F1F5F9] mt-5 sm:mt-8 min-w-0'>
                <div className='mx-4 sm:mx-5 py-3.5 sm:py-4'>
                    <div className='flex gap-3 sm:gap-4 items-center min-w-0'>
                        <div className='bg-[#99F6E480] w-10 h-10 flex items-center justify-center rounded-xl shrink-0'>
                            <Icon icon={'famicons:bag-add-sharp'} className='w-5 h-5'/>
                        </div>
                        <div className='min-w-0'>
                            <Label namaLabel='Data Kepegawaian' classname='font-bold font-jakarta text-[15px] sm:text-[16px]'/>
                            <Label namaLabel='Jabatan, penempatan, dan riwayat kepegawaian' classname='font-inter text-[11px] sm:text-[12px] text-[#64748B]'/>
                        </div>
                    </div>
                </div>
            </div>
            <div className='bg-white border-x border-b border-[#F1F5F9] rounded-t rounded-xl pb-4 sm:pb-5 min-w-0'>
                <div className='grid grid-cols-1 sm:grid-cols-2 sm:grid-rows-5 gap-3 sm:gap-4 mx-4 sm:mx-5 pt-4 sm:pt-5'>
                    <ProfileBox namaLabel='Jabatan' dataLabel={pegawai?.jabatan || '-'}/>
                    <ProfileBox namaLabel='Profesi' dataLabel={pegawai?.profesi || '-'}/>
                    <ProfileBox namaLabel='Pangkat Sekarang' dataLabel='-'/>
                    <ProfileBox namaLabel='Golongan Ruang' dataLabel='-'/>
                    <ProfileBox namaLabel='Unit Kerja' dataLabel={pegawai?.unit_kerja || '-'}/>
                    <ProfileBox namaLabel='Jenis Pegawai' dataLabel='-'/>
                    <ProfileBox namaLabel='Tanggal Masuk' dataLabel='-'/>
                    <ProfileBox namaLabel='Masa Kerja' dataLabel='-'/>
                    <ProfileBox namaLabel='TMT CPNS' dataLabel='-'/>
                    <ProfileBox namaLabel='TMT PNS' dataLabel='-'/>
                </div>
                <div className='mx-4 sm:mx-5 pt-3 sm:pt-4'>
                    <ProfileBox namaLabel='TMT Pangkat Terakhir' dataLabel='-'/>
                </div>
            </div>
            <div className='start-end mt-4 sm:mt-5'>
                <Button onClick={onBack} namaBtn='Kembali' classname='font-inter w-full sm:w-auto' bg='bg-[#14B8A6]'/>
            </div>
        </div>
    </div>
  )
}

export default DetailPegawai