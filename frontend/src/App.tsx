import { BrowserRouter, Routes, Route, Outlet, Navigate } from 'react-router-dom'

import { AuthProvider } from './contexts/AuthContext'
import { WorkspaceProvider, useWorkspace } from './contexts/WorkspaceContext'

import MainLayout from './layouts/MainLayout'

import ProtectedRoute from './components/layout/ProtectedRoute'
import GuestRoute from './components/layout/GuestRoute'

import LoginPage from './pages/auth/LoginPage'
import RegisterPage from './pages/auth/RegisterPage'
import CompanyOnboardingPage from './pages/onboarding/CompanyOnboardingPage'

import DashboardPage from './pages/dashboard/DashboardPage'
import ProjectsPage from './pages/projects/ProjectsPage'
import DocumentsPage from './pages/documents/DocumentsPage'
import DrawingsPage from './pages/drawings/DrawingsPage'
import TasksPage from './pages/tasks/TasksPage'
import TeamPage from './pages/team/TeamPage'

import CreateProjectPage from './pages/projects/CreateProjectPage'


function WorkspaceRoutes() {
    return (
        <WorkspaceProvider>
            <Outlet />
        </WorkspaceProvider>
    )
}

function LoadingWorkspace() {
    return (
        <div className="flex min-h-screen items-center justify-center bg-[#F8F9FA]">
            <p className="text-sm font-medium text-[#0A143A]">
                Loading your workspace...
            </p>
        </div>
    )
}

function CompanyRequiredRoute() {
    const { selectedCompany, isLoading } = useWorkspace()

    if (isLoading) {
        return <LoadingWorkspace />
    }

    if (!selectedCompany) {
        return <Navigate to="/onboarding/company" replace />
    }

    return <MainLayout />
}

function CompanyOnboardingRoute() {
    const { selectedCompany, isLoading } = useWorkspace()

    if (isLoading) {
        return <LoadingWorkspace />
    }

    if (selectedCompany) {
        return <Navigate to="/dashboard" replace />
    }

    return <CompanyOnboardingPage />
}


function App() {
    return (
        <AuthProvider>
            <BrowserRouter>
                <Routes>

                    {/* Guest routes */}
                    <Route element={<GuestRoute />}>
                        <Route path="/login" element={<LoginPage />} />
                        <Route path="/register" element={<RegisterPage />} />
                    </Route>

                    {/* Protected routes */}
                    <Route element={<ProtectedRoute />}>
                        <Route element={<WorkspaceRoutes />}>

                            {/* Company onboarding */}
                            <Route
                                path="/onboarding/company"
                                element={<CompanyOnboardingRoute />}
                            />

                            {/* Company workspace routes */}
                            <Route element={<CompanyRequiredRoute />}>
                                <Route path="/" element={<DashboardPage />} />
                                <Route path="/dashboard" element={<DashboardPage />} />
                                <Route path="/projects" element={<ProjectsPage />} />
                                <Route path="/projects/create" element={<CreateProjectPage />} />
                                <Route path="/documents" element={<DocumentsPage />} />
                                <Route path="/drawings" element={<DrawingsPage />} />
                                <Route path="/tasks" element={<TasksPage />} />
                                <Route path="/team" element={<TeamPage />} />
                                
                            </Route>

                        </Route>
                    </Route>

                </Routes>
            </BrowserRouter>
        </AuthProvider>
    )
}

export default App