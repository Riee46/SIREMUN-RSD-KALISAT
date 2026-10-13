import React, { Suspense } from 'react'
import Sidebar from '../../ui/organisms/Sidebar/Sidebar'
import { Outlet } from 'react-router-dom'
import PageLoader from '../../ui/atoms/PageLoader/PageLoader'
import { useSidebar } from '../../../contexts/SidebarContext'

const DashboardLayout = () => {
  const { isOpen, closeSidebar } = useSidebar();

  return (
    <div className='flex h-screen w-screen overflow-hidden bg-gray-50'>
        <Sidebar/>
        {isOpen && (
          <div
            onClick={closeSidebar}
            className='fixed inset-0 bg-black/30 z-30 md:hidden'
          />
        )}
      <div className={`flex-1 h-full overflow-y-auto p-6 transition-all duration-300  ${isOpen ? 'md:ml-[350px]' : 'ml-0'}`}>
        <Suspense fallback={<PageLoader/>}>
          <Outlet/>
        </Suspense>
      </div>
    </div>
  )
}

export default DashboardLayout