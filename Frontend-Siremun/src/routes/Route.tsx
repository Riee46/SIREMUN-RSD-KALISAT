import React, { Children } from 'react'
import type { RouteObject } from 'react-router-dom'
import { PublicRoute, ProtectedRoute } from './ProtectedRoute'
import HalFormLogin from '../components/pages/Form Login/HalFormLogin';
import ResetPass from '../components/pages/Reset Password/FormResetPassword';
import Homepage from '../components/pages/Homepage';
import DashboardLayout from '../components/layouts/DashboardLayout/DashboardLayout';

const routes: RouteObject[] = [
    {
        element:<ProtectedRoute/>,
        children:[
            {
                path:"/",
                element:<DashboardLayout/>,
                children:[
                    {
                        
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