import React, { useRef, useState } from 'react'
import { Icon } from '@iconify/react'
import Label from '../../atoms/Label'
import Button from '../../atoms/Button'
import { DataRemunerasi } from '../../../../services/RemunerasiService'

interface UploadExcelProps {
  onImportSuccess: (files: File[]) => void;
  idPeriode?: number;
  isUploadLocked?: boolean;
  isAllVerified?: boolean;
  namaPeriode?: string;
  onGoToPreview?: () => void;
  onGoToVerifikasi?: () => void;
}

const UploadExcel = ({
  onImportSuccess,
  idPeriode,
  isUploadLocked = false,
  isAllVerified = false,
  namaPeriode,
  onGoToPreview,
  onGoToVerifikasi,
}: UploadExcelProps) => {
  const [selectedFiles, setSelectedFiles] = useState<File[]>([])
  const [isDragOver, setIsDragOver] = useState(false)
  const [errorMsg, setErrorMsg] = useState('')
  const [isLoading, setIsLoading] = useState(false)
  const fileInputRef = useRef<HTMLInputElement>(null)

  const validateFiles = (files: FileList) => {
    const validFiles: File[] = []
    let error = ''
    for (let i = 0; i < files.length; i++) {
      const file = files[i]
      const ext = file.name.substring(file.name.lastIndexOf('.')).toLowerCase()
      if (!['.xlsx', '.xls'].includes(ext)) {
        error = 'Format file tidak valid. Silakan periksa kembali file Excel yang diunggah.'
        continue
      }
      validFiles.push(file)
    }
    setErrorMsg(error)
    return validFiles
  }

  const handleImport = async () => {
    if (isUploadLocked || selectedFiles.length === 0) return

    setIsLoading(true)
    setErrorMsg('')
    
    try {
      await DataRemunerasi.importExcel(selectedFiles, idPeriode)
      onImportSuccess(selectedFiles) 
    } catch (error: any) {
      console.error("Error upload:", error)
    
      let errorMessage = 'Gagal mengimport file. Pastikan format Excel sesuai.';
      
      if (error.response) {
        if (error.response.data?.message) {
          errorMessage = error.response.data.message;
        } else if (error.response.data?.errors) {
          const firstErrorKey = Object.keys(error.response.data.errors)[0];
          errorMessage = error.response.data.errors[firstErrorKey][0];
        }
      } else if (error.message) {
        errorMessage = error.message;
      }

      setErrorMsg(errorMessage);
    } finally {
      setIsLoading(false)
    }
  }

  const handleFileChange = (e: React.ChangeEvent<HTMLInputElement>) => {
    if (isUploadLocked) return
    if (e.target.files && e.target.files.length > 0) {
      const validFiles = validateFiles(e.target.files)
      if (validFiles.length > 0) {
        setSelectedFiles((prev) => [...prev, ...validFiles])
      }
    }
    if (fileInputRef.current) fileInputRef.current.value = ''
  }

  const handleDragOver = (e: React.DragEvent<HTMLLabelElement>) => {
    e.preventDefault()
    if (!isUploadLocked) setIsDragOver(true)
  }

  const handleDragLeave = (e: React.DragEvent<HTMLLabelElement>) => {
    e.preventDefault()
    setIsDragOver(false)
  }

  const handleDrop = (e: React.DragEvent<HTMLLabelElement>) => {
    e.preventDefault()
    setIsDragOver(false)
    if (isUploadLocked) return
    if (e.dataTransfer.files && e.dataTransfer.files.length > 0) {
      const validFiles = validateFiles(e.dataTransfer.files)
      if (validFiles.length > 0) {
        setSelectedFiles((prev) => [...prev, ...validFiles])
      }
    }
  }

  const removeFile = (indexToRemove: number) => {
    setSelectedFiles((prev) => prev.filter((_, index) => index !== indexToRemove))
  }

  const formatBytes = (bytes: number) => {
    if (bytes === 0) return '0 Bytes'
    const k = 1024
    const sizes = ['Bytes', 'KB', 'MB', 'GB']
    const i = Math.floor(Math.log(bytes) / Math.log(k))
    return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i]
  }

  return (
    <div className='bg-[#FFFFFF] border border-[#E2E8F0E5] mt-6 md:mt-8 rounded-xl p-4 sm:p-6'>
      <div className='mb-4 sm:mb-6'>
        <Label namaLabel='Upload Excel' classname='font-jakarta font-bold text-[16px] sm:text-[18px]' />
        <Label namaLabel='Unggah file Excel untuk menambahkan data remunerasi.' classname='text-[#64748B] text-[13px] sm:text-[14px]' />
      </div>
      
      {isUploadLocked && (
        <div className='bg-[#FFFBEB] border border-[#FDE68A] text-[#92400E] px-4 py-4 rounded-xl mb-4 flex flex-col gap-3'>
          <div className='flex items-start gap-2.5'>
            <Icon icon="mdi:lock-outline" className='w-5 h-5 flex-shrink-0 mt-0.5' />
            <div className='text-[13px] leading-relaxed'>
              <p className='font-bold'>Upload Excel Sedang Terkunci</p>
              <p className='mt-0.5'>
                {isAllVerified
                  ? `Seluruh pegawai pada periode ${namaPeriode || 'aktif'} sudah terverifikasi. Silakan buka halaman Verifikasi dan klik tombol Remunerasi Baru untuk memulai periode baru sebelum mengunggah Excel lagi.`
                  : `File Excel untuk periode ${namaPeriode || 'aktif'} sudah diunggah. Anda tidak dapat mengunggah Excel lagi sampai seluruh pegawai berstatus terverifikasi dan menekan tombol Remunerasi Baru.`}
              </p>
            </div>
          </div>
          <div className='flex flex-wrap gap-2 pl-7'>
            {onGoToPreview && (
              <Button
                type='button'
                namaBtn='Lihat Preview Import'
                bg='bg-white'
                textColor='text-[#0F766E]'
                classname='!h-8 !py-0 px-3 text-[12px] border border-[#16B5A8]'
                onClick={onGoToPreview}
              />
            )}
            {onGoToVerifikasi && (
              <Button
                type='button'
                namaBtn='Ke Halaman Verifikasi'
                bg='bg-[#16B5A8]'
                textColor='text-white'
                classname='!h-8 !py-0 px-3 text-[12px]'
                onClick={onGoToVerifikasi}
              />
            )}
          </div>
        </div>
      )}

      {errorMsg && (
        <div className='flex items-center gap-2 w-full bg-[#FEF2F2] border border-[#FECACA] text-[#DC2626] px-4 py-3 rounded-lg mb-4'>
          <Icon icon="mdi:alert-circle-outline" className='w-5 h-5 flex-shrink-0' />
          <span className='text-[13px] font-medium'>{errorMsg}</span>
        </div>
      )}

      <label
        htmlFor={isUploadLocked ? undefined : "file-upload"}
        onDragOver={handleDragOver}
        onDragLeave={handleDragLeave}
        onDrop={handleDrop}
        className={`flex flex-col items-center justify-center w-full min-h-[220px] sm:h-[280px] px-4 text-center border-2 border-dashed rounded-xl transition-colors duration-200 ${
          isUploadLocked
            ? 'border-[#CBD5E1] bg-[#F1F5F9] cursor-not-allowed opacity-70'
            : isDragOver
              ? 'border-[#16B5A8] bg-[#F0FDFA] cursor-pointer'
              : 'border-[#16B5A8] bg-[#F8FAFC] cursor-pointer'
        }`}
      >
        <div className='flex flex-col items-center justify-center py-5 sm:pt-5 sm:pb-6'>
          <div className={`mb-3 sm:mb-4 ${isUploadLocked ? 'text-[#94A3B8]' : 'text-[#16B5A8]'}`}>
            <Icon icon="akar-icons:cloud-upload" className='w-10 h-10 sm:w-12 sm:h-12' />
          </div>
          <p className='mb-1.5 sm:mb-2 text-[13px] sm:text-[14px] text-[#0F172A]'>
            <span className='font-bold'>Pilih file Excel (.xlsx / .xls)</span> atau tarik file ke sini
          </p>
          <p className='text-[11px] sm:text-[12px] text-[#64748B] mb-4'>Format file yang didukung: .xlsx dan .xls • Bisa memilih lebih dari satu file</p>
          <div className={`px-5 sm:px-6 py-2 border rounded-lg text-[12px] sm:text-[13px] font-semibold bg-white ${isUploadLocked ? 'border-[#CBD5E1] text-[#94A3B8]' : 'border-[#16B5A8] text-[#16B5A8]'}`}>
            {isUploadLocked ? 'Upload Terkunci' : 'Pilih File Excel'}
          </div>
        </div>
        <input id="file-upload" type="file" accept=".xlsx, .xls" className="hidden" ref={fileInputRef} onChange={handleFileChange} multiple disabled={isUploadLocked} />
      </label>

      {selectedFiles.length > 0 && (
        <div className='mt-6'>
          <p className='text-[13px] text-[#475569] font-medium mb-3'>{selectedFiles.length} file dipilih</p>
          <div className='flex flex-col gap-3'>
            {selectedFiles.map((file, index) => (
              <div key={index} className='flex items-center justify-between gap-2 p-3 border border-[#E2E8F0] bg-[#F8FAFC] rounded-xl'>
                <div className='flex items-center gap-3 min-w-0'>
                  <Icon icon="mdi:file-excel" className='w-8 h-8 text-[#16B5A8] shrink-0' />
                  <div className='flex flex-col min-w-0'>
                    <span className='text-[13px] font-semibold text-[#1E293B] truncate'>{file.name}</span>
                    <span className='text-[11px] text-[#64748B]'>{file.name.substring(file.name.lastIndexOf('.')).toLowerCase()} • {formatBytes(file.size)}</span>
                  </div>
                </div>
                <button onClick={() => removeFile(index)} className='p-2 text-red-500 hover:bg-red-50 rounded-lg transition-colors cursor-pointer shrink-0' title="Hapus file">
                  <Icon icon="mdi:trash-can-outline" className='w-5 h-5' />
                </button>
              </div>
            ))}
          </div>
        </div>
      )}

      <div className='mt-5 flex justify-end'>
        <Button 
          namaBtn='Import' 
          disabled={isUploadLocked || selectedFiles.length === 0 || isLoading} 
          onClick={handleImport} 
          bg={!isUploadLocked && selectedFiles.length > 0 && !isLoading ? 'bg-[#16B5A8]' : 'bg-[#E2E8F0]'} 
          textColor={!isUploadLocked && selectedFiles.length > 0 && !isLoading ? 'text-white' : 'text-[#94A3B8]'} 
          classname='w-full sm:w-auto justify-center'
          loading={isLoading} 
          loadingText='Memproses...'
        />
      </div>
    </div>
  )
}

export default UploadExcel