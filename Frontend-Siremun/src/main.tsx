import { StrictMode } from 'react'
import { createRoot } from 'react-dom/client'
import './index.css'
import Gateway from './Gateway.tsx'
import { Router, RouterProvider, createBrowserRouter } from 'react-router-dom'
import routes from './routes/Route.tsx'
import { AuthProvider } from './contexts/AuthContext.tsx'
import { SidebarProvider } from './contexts/SidebarContext.tsx'

const router = createBrowserRouter(routes);

createRoot(document.getElementById('root')!).render(
  <StrictMode>
    <SidebarProvider>
      <AuthProvider>
        <RouterProvider router={router}/>
      </AuthProvider>
    </SidebarProvider>
  </StrictMode>
)
