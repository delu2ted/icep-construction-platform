import { BrowserRouter, Routes, Route, Outlet } from 'react-router-dom'

import { AuthProvider } from './contexts/AuthContext'
import { WorkspaceProvider } from './contexts/WorkspaceContext'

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


function WorkspaceRoutes() {
    return (
        <WorkspaceProvider>
            <Outlet />
        </WorkspaceProvider>
    )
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

                    {/* Protected application routes */}
                    <Route element={<ProtectedRoute />}>
                        <Route element={<WorkspaceRoutes />}>

                            {/* Company onboarding - without MainLayout */}
                            <Route
                                path="/onboarding/company"
                                element={<CompanyOnboardingPage />}
                            />

                            {/* Main application layout */}
                            <Route element={<MainLayout />}>
                                <Route path="/" element={<DashboardPage />} />
                                <Route path="/dashboard" element={<DashboardPage />} />
                                <Route path="/projects" element={<ProjectsPage />} />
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