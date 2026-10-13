import React, { useEffect, useState } from 'react'
import { dashboardService, type DashboardAdminData } from '../../../services/Dashboard';
import Navbar from '../../ui/molecules/Navbar/Navbar';
import Label from '../../ui/atoms/Label';
import ContainerDB from '../../ui/molecules/ContainerDB/ContainerDB';
import ContainerPelayanan from '../../ui/molecules/ContainerDB/Ketua Remunerasi/ContainerPelayanan';
import AdminKetuaDB from '../../ui/organisms/Dashboard AdminKetua/AdminKetuaDB';

const DashboardAdmin = () => {
  
    return (
      <AdminKetuaDB role='admin'/>
    )
}

export default DashboardAdmin