import React, { Children, lazy } from 'react'
import type { RouteObject } from 'react-router-dom'
import { PublicRoute, ProtectedRoute } from './ProtectedRoute'
import HalFormLogin from '../components/pages/Form Login/HalFormLogin';
import ResetPass from '../components/pages/Reset Password/FormResetPassword';
import Homepage from '../components/pages/Homepage';
import DashboardLayout from '../components/layouts/DashboardLayout/DashboardLayout';
import Profile from '../components/pages/Profile/Profile';
import DashboardIndex from '../components/layouts/DashboardLayout/DashboardIndex';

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
                element:<HalFormLogin/>
            },
            {
                path:"/reset-pass",
                element:<ResetPass/>
            },
            {
                path:"/Dashboard",
                element:<DashboardLayout/>
            }
        ]
    }
]

export default routes;