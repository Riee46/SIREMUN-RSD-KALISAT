import React from 'react'
import CardReset from '../../ui/organisms/cardResetPass/CardReset'
import bgkalisat from '../../../assets/bgkalisat.png'

const ResetPass = () => {
  return (
    <div className='bg-cover bg-center w-screen h-screen items-center flex justify-center' style={{backgroundImage: `url(${bgkalisat})`}}>
        <div className='bg-white w-[400px] flex flex-col items-center justify-center p-4 rounded-2xl'>
            <CardReset/>
        </div>
    </div>
  )
}

export default ResetPass