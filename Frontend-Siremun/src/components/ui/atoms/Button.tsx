import React from 'react';
import type { ReactNode } from 'react';
import { Icon } from '@iconify/react';

interface ButtonProps {
  namaBtn?: ReactNode;
  bg?: string;
  textColor?: string;
  type?: "button" | "submit" | "reset";
  disabled?: boolean;
  onClick?: () => void;
  classname?: string;
  icon?: string;
  loading?: boolean;
  loadingText?: string;
  spinnerIcon?: string;
}

const Button = ({
  namaBtn,
  classname,
  icon,
  bg = 'bg-[#17633E]',
  textColor = 'text-white',
  type = 'button',
  disabled = false,
  loading = false,
  loadingText = 'Menyimpan...',
  spinnerIcon = 'svg-spinners:180-ring',
  onClick,
}: ButtonProps) => {
  const isDisabled = disabled || loading;

  return (
    <button
      type={type}
      disabled={isDisabled}
      onClick={onClick}
      className={`${classname ?? ''} ${bg} ${textColor}
                  w-full flex items-center justify-center gap-2
                  h-[38px] px-4 font-semibold rounded-lg border
                  text-[12px] cursor-pointer transition-opacity
                  disabled:opacity-60 disabled:cursor-not-allowed`}
    >
      {loading ? (
        <>
          <Icon icon={spinnerIcon} className='animate-spin text-base' />
          <span>{loadingText}</span>
        </>
      ) : (
        <>
          {icon && <Icon icon={icon} className='text-base' />}
          <span>{namaBtn}</span>
        </>
      )}
    </button>
  );
};

export default Button;