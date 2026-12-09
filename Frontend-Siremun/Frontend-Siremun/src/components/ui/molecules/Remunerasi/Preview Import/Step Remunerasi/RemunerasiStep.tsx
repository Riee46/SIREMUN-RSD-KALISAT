import React from 'react'
import { NavLink } from 'react-router-dom';

interface StepperProps {
  currentStep: number;
  steps: string[];
}

const Stepper = ({ currentStep, steps }: StepperProps) => {
  return (
    <div className='flex items-center bg-white border border-[#E2E8F0] rounded-xl p-2 w-full font-jakarta'>
      {steps.map((step, index) => {
        const stepNumber = index + 1;
        const isActive = stepNumber === currentStep;

        return (
          <div key={index} className={`flex-1 flex justify-center items-center py-3 text-[14px] font-semibold transition-colors ${isActive ? 'bg-[#16B5A8] text-white rounded-lg shadow-sm' : 'bg-[#F8FAFC] text-[#64748B] rounded-lg'} ${index !== steps.length - 1 ? 'mr-2' : ''}`}>
            {stepNumber}. {step}
          </div>
        );
      })}
    </div>
  )
}

export default Stepper