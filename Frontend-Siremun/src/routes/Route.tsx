import React, { lazy, Suspense } from 'react'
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
import Remunerasi from '../components/pages/Remunerasi/Remunerasi';
import RiwayatTenagaMedis from '../components/pages/Riwayat Remunerasi/User/RiwayatTenagaMedis';
import DetailRiwayatTenagaMedis from '../components/pages/Riwayat Remunerasi/User/DetailRiwayatTenagaMEdis';
import ManajemenAkun from '../components/pages/Manajemen Akun/ManajemenAkun';
import DetailAkun from '../components/pages/Manajemen Akun/DetailAkun';
import UbahAkun from '../components/pages/Manajemen Akun/UbahAkun';
import TambahAkun from '../components/pages/Manajemen Akun/TambahAkun';
import SlipGaji from '../components/pages/Pegawai/SlipGaji';
import DetailLaporan from '../components/pages/Laporan/DetailLaporan';
import RincianRemunerasi from '../components/pages/Dashboard Templates/Dashboard User/RincianRemunerasi';
import DetailTindakan from '../components/pages/Dashboard Templates/Dashboard User/DetailTindakan';

const Login = lazy(() => import('../components/pages/Form Login/HalFormLogin'))

const RouteFallback = () => (
    <div className='min-h-screen w-full flex items-center justify-center bg-[#F8FAFC] px-4 font-jakarta text-[13px] sm:text-[14px] text-[#64748B]'>
        Memuat halaman...
    </div>
)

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
                    },
                    {
                        path:"Pegawai/:step/:substep?",
                        element:<Pegawai/>
                    },
                    {
                        path:"riwayat-remunerasi",
                        element:<RiwayatTenagaMedis/>
                    },
                    {
                        path:"riwayat-remunerasi/detail/:id_periode",
                        element:<DetailRiwayatTenagaMedis/>
                    },
                    {
                        path:"Manajemen-akun",
                        element:<ManajemenAkun/>
                    },
                    {
                        path:"Manajemen-akun/detail/:id_akun",
                        element:<DetailAkun/>
                    },
                    {
                        path:"Ubah-akun/:id_akun",
                        element:<UbahAkun/>
                    },
                    {
                        path:"Tambah-akun",
                        element:<TambahAkun/>
                    },
                    {
                        path:"Pegawai/Slip-gaji/:id_periode",
                        element:<SlipGaji/>
                    },
                    {
                        path:"Laporan/detail",
                        element:<DetailLaporan/>
                    },
                    {
                        path:"rincian-remunerasi",
                        element:<RincianRemunerasi/>
                    },
                    {
                        path:"detail-tindakan",
                        element:<DetailTindakan/>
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
                element:(
                    <Suspense fallback={<RouteFallback/>}>
                        <Login/>
                    </Suspense>
                )
            },
            {
                path:"/reset-pass",
                element:<ResetPass/>
            }
        ]
    }
]

export default routes;