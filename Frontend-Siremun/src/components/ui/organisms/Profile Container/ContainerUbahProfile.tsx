import React, { useEffect, useState } from 'react'
import { Icon } from '@iconify/react'
import Label from '../../atoms/Label'
import { useAuth } from '../../../../contexts/AuthContext'
import Formfield from '../../molecules/FormField/Formfield'
import Button from '../../atoms/Button'
import { authService } from '../../../../services/AuthService'
import ProfileBox from '../../molecules/ProfileBox/ProfileBox'

interface ContainerUbahProfileProps {
  onSuccess?: () => void;
  onCancel?: () => void;
}

const ContainerUbahProfile = ({ onSuccess, onCancel }: ContainerUbahProfileProps) => {
  const { user, setUser } = useAuth();

  const [email, setEmail] = useState('');
  const [nomorWhatsapp, setNomorWhatsapp] = useState('');
  const [passwordLama, setPasswordLama] = useState('');
  const [passwordBaru, setPasswordBaru] = useState('');
  const [konfirmasiPassword, setKonfirmasiPassword] = useState('');

  const [isSubmitting, setIsSubmitting] = useState(false);
  const [errorMsg, setErrorMsg] = useState('');
  const [successMsg, setSuccessMsg] = useState('');

  useEffect(() => {
    if (user) {
      setEmail(user.email || '');
      setNomorWhatsapp(user.nomor_whatsapp || '');
    }
  }, [user]);

  const handleSubmit = async () => {
    setErrorMsg('');
    setSuccessMsg('');

    if (!passwordLama) {
      setErrorMsg('Password lama wajib diisi untuk konfirmasi.');
      return;
    }

    if (passwordBaru && passwordBaru !== konfirmasiPassword) {
      setErrorMsg('Password baru dan konfirmasi password tidak sama.');
      return;
    }

    if((!nomorWhatsapp && !email) || !nomorWhatsapp || !email) {
      setErrorMsg('Data tidak boleh kosong!');
      return;
    }

    if (!passwordBaru && konfirmasiPassword) {
      setErrorMsg('Isi password baru terlebih dahulu.');
      return;
    }

    try {
      setIsSubmitting(true);

      const payload: any = {
        email,
        nomor_whatsapp: nomorWhatsapp,
        password_lama: passwordLama,   
      };

      if (passwordBaru) {
        payload.password_baru = passwordBaru;
        payload.password_baru_confirmation = konfirmasiPassword;
      }

      const result = await authService.updateProfile(payload);

      if (setUser && user) {
        const updatedUser = {
          ...user,
          email: result.email,
          nomor_whatsapp: result.nomor_whatsapp,
        };
        setUser(updatedUser);
        localStorage.setItem('user', JSON.stringify(updatedUser));
      }

      setPasswordLama('');
      setPasswordBaru('');
      setKonfirmasiPassword('');
      setSuccessMsg('Profil berhasil diperbarui.');

      onSuccess?.();
    } catch (err: any) {
      setErrorMsg(err.response?.data?.message || 'Gagal memperbarui profil.');
    } finally {
      setIsSubmitting(false);
    }
  };

  const handleReset = () => {
    if (user) {
      setEmail(user.email || '');
      setNomorWhatsapp(user.nomor_whatsapp || '');
    }
    setPasswordLama('');
    setPasswordBaru('');
    setKonfirmasiPassword('');
    setErrorMsg('');
    setSuccessMsg('');
  };

  const handleCancel = () => {
    handleReset();
    onCancel?.();
  };

  return (
    <div className='min-w-0'>
      <div className='my-4 sm:my-5'>
        <h1 className='font-jakarta font-bold text-[20px] sm:text-[24px]'>Ubah Profil</h1>
        <h4 className='font-inter text-[13px] sm:text-[14px] text-[#64748B]'>
          Perbarui informasi kontak dan password akun Anda
        </h4>
      </div>

      <div className='bg-[#FFFFFF] rounded-2xl p-4 sm:p-6 border border-[#F1F5F9] min-w-0'>
        <div className='flex flex-col lg:flex-row gap-6 sm:gap-8'>
          <div className='w-full lg:w-1/2 pr-0 lg:pr-8 min-w-0'>
            <div className='flex gap-3 items-center border-b pb-3.5 sm:pb-4 border-[#F1F5F9]'>
              <div className='bg-[#99F6E480]/50 p-2 rounded-xl border-[#99F6E480] shrink-0'>
                <Icon icon={"bi:lock"} className='w-5 h-5'/>
              </div>
              <div className='min-w-0'>
                <Label namaLabel="Read Only" classname='font-bold font-jakarta text-[15px] sm:text-[16px]'/>
                <h4 className='text-[#64748B] font-inter text-[11px] sm:text-[12px]'>Data kepegawaian berikut tidak dapat diubah pada halaman ini</h4>
              </div>
            </div>
            <div className='space-y-4 sm:space-y-5 mt-4 sm:mt-5'>
              <ProfileBox namaLabel='Nama' dataLabel={user?.nama} icon='bx:id-card'/>
              <ProfileBox namaLabel='NIP' dataLabel={user?.nip} icon='basil:lock-outline'/>
              <ProfileBox namaLabel='Profesi' dataLabel={user?.profesi} icon='map:doctor'/>
              <ProfileBox namaLabel='NIK' dataLabel={user?.nik}/>
              <ProfileBox namaLabel='Role Akun' dataLabel={user?.role}/>
            </div>
          </div>

          <div className='w-full lg:w-1/2 flex flex-col justify-between min-w-0'>
            <div>
              <div className='flex gap-3 items-center mb-4 border-b pb-4 sm:pb-5 border-[#F1F5F9]'>
                <div className='bg-[#99F6E480]/50 p-2 rounded-xl border-[#99F6E480] shrink-0'>
                  <Icon icon={"keyline-icons:square-pen-fill"} className='w-5 h-5'/>
                </div>
                <Label namaLabel="Informasi yang Dapat Diubah" classname='font-jakarta font-bold text-[15px] sm:text-[16px]' />
              </div>

              <div className='space-y-4 sm:space-y-5 mt-4 sm:mt-5'>
                <Formfield
                  namaLabel='Email'
                  value={email}
                  onChange={(e) => setEmail(e.target.value)}
                  classname='border-[#E2E8F0]'
                  icon='bx:id-card'
                />
                <Formfield
                  namaLabel='Nomor WhatsApp'
                  value={nomorWhatsapp}
                  onChange={(e) => setNomorWhatsapp(e.target.value)}
                  classname='border-[#E2E8F0]'
                />
                <div className='mt-3 sm:mt-4'>
                  <Formfield
                    namaLabel='Password Lama *'
                    type='password'
                    value={passwordLama}
                    onChange={(e) => setPasswordLama(e.target.value)}
                    classname='border-[#E2E8F0]'
                  />
                  <p className='text-[10px] text-[#5D6665] mt-1'>
- Wajib diisi untuk konfirmasi perubahan.
                  </p>
                </div>
                <div>
                  <Formfield
                    namaLabel='Password Baru'
                    type='password'
                    value={passwordBaru}
                    onChange={(e) => setPasswordBaru(e.target.value)}
                    classname='border-[#E2E8F0]'
                  />
                  <p className='text-[10px] text-[#5D6665]'>
                    Boleh kosong jika tak ada perubahan
                  </p>
                </div>
                <Formfield
                  namaLabel='Konfirmasi Password'
                  type='password'
                  value={konfirmasiPassword}
                  onChange={(e) => setKonfirmasiPassword(e.target.value)}
                  classname='border-[#E2E8F0]'
                />
              </div>

              {errorMsg && (
                <p className='mt-3 text-[12px] text-red-700 font-medium'>
                  {errorMsg}
                </p>
              )}
              {successMsg && (
                <p className='mt-3 text-[12px] text-green-700 font-medium'>
                  {successMsg}
                </p>
              )}
            </div>

            <div className='flex flex-col-reverse sm:flex-row justify-end gap-2.5 sm:gap-3 mt-6 sm:mt-8'>
              <Button
                namaBtn='Batal'
                bg='bg-[#D85557]'
                textColor='text-white'
                type='button'
                classname='w-full sm:w-auto'
                onClick={handleCancel}
              />
              <Button
                namaBtn={isSubmitting ? 'Menyimpan...' : 'Simpan'}
                icon='boxicons:save'
                bg='bg-[#0D9488]'
                textColor='text-white'
                type='button'
                disabled={isSubmitting}
                classname='w-full sm:w-auto'
                onClick={handleSubmit}
              />
            </div>
          </div>
        </div>
      </div>
    </div>
  )
}

export default ContainerUbahProfile