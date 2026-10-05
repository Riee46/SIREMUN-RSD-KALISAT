import React, { Suspense } from 'react'
import Sidebar from '../../ui/organisms/Sidebar/Sidebar'
import { Outlet } from 'react-router-dom'
import PageLoader from '../../ui/atoms/PageLoader/PageLoader'

const DashboardLayout = () => {
  return (
    <div>
      <div className='sticky'>
        <Sidebar/>
      </div>
      <div>
        <Suspense fallback={<PageLoader/>}>
          <Outlet/>
        </Suspense>
      </div>
    </div>
  )
}

export default DashboardLayout