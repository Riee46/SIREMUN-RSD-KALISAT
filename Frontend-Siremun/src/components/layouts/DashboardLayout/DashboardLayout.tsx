import React, { Suspense } from 'react'
import Sidebar from '../../ui/organisms/Sidebar/Sidebar'
import { Outlet } from 'react-router-dom'
import PageLoader from '../../ui/atoms/PageLoader/PageLoader'

const DashboardLayout = () => {
  return (
    <div className='flex h-screen w-screen overflow-hidden bg-gray-50'>
      <div className='h-full flex-shrink-0'>
        <Sidebar/>
      </div>
      <div className='flex-1 h-full overflow-y-auto p-6'>
        <Suspense fallback={<PageLoader/>}>
          <Outlet/>
        </Suspense>
      </div>
    </div>
  )
}

export default DashboardLayout