import React, { useEffect, useState } from 'react'
import Navbar from '../../ui/molecules/Navbar/Navbar'
import ContainerDB from '../../ui/molecules/ContainerDB/ContainerDB'
import Label from '../../ui/atoms/Label'
import ContainerPelayanan from '../../ui/molecules/ContainerDB/Ketua Remunerasi/ContainerPelayanan'
import { dashboardService } from '../../../services/Dashboard'
import type { DashboardKetuaData } from '../../../services/Dashboard';
import AdminKetuaDB from '../../ui/organisms/Dashboard AdminKetua/AdminKetuaDB'

const DashboardKetua = () => {
  return (
    <AdminKetuaDB role='ketua'/>
  )
}

export default DashboardKetua