import React from 'react'

interface StepperProps {
  currentStep: number;
  steps: string[];
}

const Stepper = ({ currentStep, steps }: StepperProps) => {
  return (
    <div className='w-full min-w-0 max-w-full overflow-x-auto bg-white border border-[#E2E8F0] rounded-xl p-1.5 sm:p-2 font-jakarta'>
      <div className='flex items-stretch min-w-max sm:min-w-0 gap-1.5 sm:gap-2'>
        {steps.map((step, index) => {
          const stepNumber = index + 1;
          const isActive = stepNumber === currentStep;
          const isCompleted = stepNumber < currentStep;

          return (
            <div
              key={index}
              className={`shrink-0 sm:flex-1 sm:min-w-0 flex justify-center items-center px-3.5 sm:px-3 py-2.5 sm:py-3 text-[12px] sm:text-[14px] font-semibold whitespace-nowrap rounded-lg transition-colors ${
                isActive
                  ? 'bg-[#16B5A8] text-white shadow-sm'
                  : isCompleted
                  ? 'bg-[#F0FDFA] text-[#0F766E] border border-[#CCFBF1]'
                  : 'bg-[#F8FAFC] text-[#64748B]'
              }`}
            >
              <span className='truncate'>
                {stepNumber}. {step}
              </span>
            </div>
          );
        })}
      </div>
    </div>
  )
}

export default Stepper