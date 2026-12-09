import React from 'react'
import { NavLink } from 'react-router-dom';

interface StepperProps {
  currentStep: number;
  steps: string[];
}

const Stepper = ({ currentStep, steps }: StepperProps) => {
  return (
    <div className='flex flex-col sm:flex-row items-stretch sm:items-center bg-white border border-[#E2E8F0] rounded-xl p-2 gap-2 sm:gap-0 w-full font-jakarta'>
      {steps.map((step, index) => {
        const stepNumber = index + 1;
        const isActive = stepNumber === currentStep;

        return (
          <div 
            key={index} 
            className={`flex-1 flex justify-start sm:justify-center items-center px-3 sm:px-0 py-2.5 sm:py-3 text-[13px] md:text-[14px] font-semibold transition-colors rounded-lg ${isActive ? 'bg-[#16B5A8] text-white shadow-sm' : 'bg-[#F8FAFC] text-[#64748B]'} ${index !== steps.length - 1 ? 'sm:mr-2' : ''}`}
          >
            {stepNumber}. {step}
          </div>
        );
      })}
    </div>
  )
}

export default Stepper