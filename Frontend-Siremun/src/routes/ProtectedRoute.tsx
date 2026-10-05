import React, { useState } from 'react'
import { Suspense } from 'react'
import { Navigate, Outlet } from 'react-router-dom'
import PageLoader from '../components/ui/atoms/PageLoader/PageLoader'

export const ProtectedRoute = () => {
    const user = true; 
    const isLoading = false;
    // const { user, isLoading } = useAuth();

    if(isLoading) {
        return <PageLoader/>;
    }

    if(!user) {
        return<Navigate to="/login" replace/>;
    }
    return(
        <Suspense fallback={<PageLoader/>}>
            <Outlet/>
        </Suspense>
    )
}

export const PublicRoute = () => {
    const user = false; 
    const isLoading = false;

    if (isLoading) {
        return null;
    }

    if (user) {
        return <Navigate to="/" replace/>;
    }

    return (
        <Suspense fallback={<PageLoader/>}>
            <Outlet/>
        </Suspense>
    )
}

export default ProtectedRoute