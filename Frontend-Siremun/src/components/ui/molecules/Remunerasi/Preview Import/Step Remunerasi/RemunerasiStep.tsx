import React from 'react'
import { NavLink } from 'react-router-dom';

interface StepperProps {
  currentStep: number;
  steps: string[];
  onStepClick?: (stepNumber: number) => void;
}

const Stepper = ({ currentStep, steps, onStepClick }: StepperProps) => {
  return (
    <div className='flex flex-col sm:flex-row items-stretch sm:items-center bg-white border border-[#E2E8F0] rounded-xl p-2 gap-2 sm:gap-0 w-full font-jakarta'>
      {steps.map((step, index) => {
        const stepNumber = index + 1;
        const isActive = stepNumber === currentStep;
        const isClickable = typeof onStepClick === 'function';

        return (
          <div 
            key={index}
            onClick={isClickable ? () => onStepClick(stepNumber) : undefined}
            role={isClickable ? 'button' : undefined}
            tabIndex={isClickable ? 0 : undefined}
            onKeyDown={
              isClickable
                ? (e) => {
                    if (e.key === 'Enter' || e.key === ' ') {
                      e.preventDefault();
                      onStepClick(stepNumber);
                    }
                  }
                : undefined
            }
            className={`flex-1 flex justify-start sm:justify-center items-center px-3 sm:px-0 py-2.5 sm:py-3 text-[13px] md:text-[14px] font-semibold transition-colors rounded-lg ${isActive ? 'bg-[#16B5A8] text-white shadow-sm' : isClickable ? 'bg-[#F8FAFC] text-[#64748B] hover:bg-[#F0FDFA] hover:text-[#0F766E]' : 'bg-[#F8FAFC] text-[#64748B]'} ${isClickable ? 'cursor-pointer select-none' : ''} ${index !== steps.length - 1 ? 'sm:mr-2' : ''}`}
          >
            {stepNumber}. {step}
          </div>
        );
      })}
    </div>
  )
}

export default Stepper