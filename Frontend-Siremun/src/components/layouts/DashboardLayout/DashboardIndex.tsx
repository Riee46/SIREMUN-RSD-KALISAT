import React from 'react'
import { useAuth } from '../../../contexts/AuthContext'
import DashboardAdmin from '../../pages/Dashboard Templates/DashboardAdmin'
import DashboardKetua from '../../pages/Dashboard Templates/DashboardKetua'
import DashboardUser from '../../pages/Dashboard Templates/Dashboard User/DashboardUser'

const DashboardIndex = () => {
    const { user } = useAuth();
    const userRole = user?.role || 'user';

    const DASHBOARD_MAP = {
        user: <DashboardUser/>,
        ketua_remunerasi:<DashboardKetua/>,
        super_admin:<DashboardAdmin/>
    }as const;

  return DASHBOARD_MAP[userRole as keyof typeof DASHBOARD_MAP] ?? <DashboardUser />;
}

export default DashboardIndex