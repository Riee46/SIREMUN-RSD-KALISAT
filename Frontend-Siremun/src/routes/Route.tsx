import React, { Children, lazy } from 'react'
import type { RouteObject } from 'react-router-dom'
import { PublicRoute, ProtectedRoute } from './ProtectedRoute'
import HalFormLogin from '../components/pages/Form Login/HalFormLogin';
import ResetPass from '../components/pages/Reset Password/FormResetPassword';
import Homepage from '../components/pages/Homepage/Homepage';
import DashboardLayout from '../components/layouts/DashboardLayout/DashboardLayout';
import Profile from '../components/pages/Profile/Profile';
import DashboardIndex from '../components/layouts/DashboardLayout/DashboardIndex';
import Riwayat from '../components/pages/Riwayat/Riwayat';
import Laporan from '../components/pages/Laporan/Laporan';
import Pegawai from '../components/pages/Pegawai/Pegawai';
import DetailPegawai from '../components/pages/Pegawai/DetailPegawai';
import Remunerasi from '../components/pages/Remunerasi/Remunerasi';

const Login = lazy(() => import('../components/pages/Form Login/HalFormLogin'))

const routes: RouteObject[] = [
    {
        element:<ProtectedRoute/>,
        children:[
            {
                path:"/",
                element:<DashboardLayout/>,
                children:[
                    {
                        index: true,
                        element: <DashboardIndex/>
                    },
                    {
                        path:"Profile",
                        element:<Profile/>
                    },
                    {
                        path:"Riwayat",
                        element:<Riwayat/>
                    },
                    {
                        path:"Laporan",
                        element:<Laporan/>
                    },
                    {
                        path:"Pegawai",
                        element:<Pegawai/>
                    },
                    {
                        path:"Remunerasi",
                        element:<Remunerasi/>
                    },
                    {
                        path:"Remunerasi/:step",
                        element:<Remunerasi/>
                    }
                ]
            }
        ]
    },
    {
        element:<PublicRoute/>,
        children:[
            {
                path:"/home",
                element:<Homepage/>
            },
            {
                path:"/login",
                element:<Login/>
            },
            {
                path:"/reset-pass",
                element:<ResetPass/>
            }
        ]
    }
]

export default routes;