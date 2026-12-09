import React from 'react';
import { Icon } from '@iconify/react';

export interface DropdownOption {
  label: string;
  value: string | number;
}

interface DropdownProps {
  options: DropdownOption[];
  value?: string | number;
  onChange?: (value: string | number) => void;
  classname?: string;
  disabled?: boolean;
}

const Dropdown = ({
  options,
  value,
  onChange,
  classname = '',
  disabled = false,
}: DropdownProps) => {
  return (
    <div className='relative inline-block'>
      <select
        value={value}
        disabled={disabled}
        onChange={(e) => onChange?.(e.target.value)}
        className={`bg-[#F8FAFC] text-black text-[13px] font-medium rounded-lg
                    pl-4 pr-8 py-1 border border-[#E2E8F0]
                    outline-none cursor-pointer appearance-none
                    disabled:opacity-50 disabled:cursor-not-allowed
                    ${classname}`}
      >
        {options.map((opt) => (
          <option key={opt.value} value={opt.value}>
            {opt.label}
          </option>
        ))}
      </select>
      <Icon
        icon='eva:arrow-down-outline'
        className='absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none text-black text-[14px]'
      />
    </div>
  );
};

export default Dropdown;