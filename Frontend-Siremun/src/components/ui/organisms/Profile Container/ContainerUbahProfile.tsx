import React, { useEffect, useState } from 'react'
import { Icon } from '@iconify/react'
import Label from '../../atoms/Label'
import { useAuth } from '../../../../contexts/AuthContext'
import ProfileBox2 from '../../molecules/ProfileBox/ProfileBox2'
import Formfield from '../../molecules/FormField/Formfield'
import Button from '../../atoms/Button'
import { authService } from '../../../../services/AuthService'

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
    <div>
      <div className='my-5'>
        <h1 className='font-bold text-[26px]'>Ubah Profil</h1>
        <h4 className='text-[11px] text-[#5D6665]'>
          Perbarui informasi kontak dan password akun Anda.
        </h4>
      </div>

      <div className='bg-[#EE9BD9] rounded-2xl p-6 border'>
        <div className='flex flex-col lg:flex-row gap-8'>
          <div className='w-full lg:w-1/2 pr-0 lg:pr-8 lg:border-r border-[#d482bf]'>
            <div className='flex gap-3 items-center'>
              <Icon icon={"bi:lock"} className='w-5 h-5' />
              <Label namaLabel="Informasi Read-only" classname='font-semibold text-base' />
            </div>
            <Label
              namaLabel="Data kepegawaian berikut tidak dapat diubah pada halaman ini."
              classname='text-[11px] text-[#5D6665] mt-1 mb-4'
            />

            <div className='space-y-3'>
              <ProfileBox2 namaLabel='Nama' dataLabel={user?.nama} />
              <ProfileBox2 namaLabel='NIP' dataLabel={user?.nip} />
              <ProfileBox2 namaLabel='Jabatan / Profesi' dataLabel={user?.jabatan} />
              <ProfileBox2 namaLabel='Role Akun' dataLabel={user?.role} />
            </div>
          </div>

          <div className='w-full lg:w-1/2 flex flex-col justify-between'>
            <div>
              <div className='flex gap-3 items-center mb-4'>
                <Icon icon={"keyline-icons:square-pen-fill"} className='w-5 h-5' />
                <Label namaLabel="Informasi yang Dapat Diubah" classname='font-semibold text-base' />
              </div>

              <div className='grid grid-cols-1 md:grid-cols-2 gap-4'>
                <Formfield
                  namaLabel='Email'
                  value={email}
                  onChange={(e) => setEmail(e.target.value)}
                />
                <div>
                  <Formfield
                    namaLabel='Password Baru'
                    type='password'
                    value={passwordBaru}
                    onChange={(e) => setPasswordBaru(e.target.value)}
                  />
                  <p className='text-[10px] text-[#5D6665]'>
                    Boleh kosong jika tak ada perubahan
                  </p>
                </div>
                <Formfield
                  namaLabel='Nomor WhatsApp'
                  value={nomorWhatsapp}
                  onChange={(e) => setNomorWhatsapp(e.target.value)}
                />
                <Formfield
                  namaLabel='Konfirmasi Password'
                  type='password'
                  value={konfirmasiPassword}
                  onChange={(e) => setKonfirmasiPassword(e.target.value)}
                />
              </div>

              <div className='mt-4'>
                <Formfield
                  namaLabel='Password Lama *'
                  type='password'
                  value={passwordLama}
                  onChange={(e) => setPasswordLama(e.target.value)}
                />
                <p className='text-[10px] text-[#5D6665] mt-1'>
                  * Wajib diisi untuk konfirmasi perubahan.
                </p>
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

            <div className='flex justify-end gap-3 mt-8'>
              <Button
                namaBtn='Batal'
                bg='bg-white'
                textColor='text-black'
                type='button'
                onClick={handleCancel}
              />
              <Button
                namaBtn={isSubmitting ? 'Menyimpan...' : 'Simpan'}
                icon='boxicons:save'
                bg='bg-[#16B5A8]'
                textColor='text-black'
                type='button'
                disabled={isSubmitting}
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