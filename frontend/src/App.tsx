import { BrowserRouter, Routes, Route } from 'react-router-dom'

import { AuthProvider } from './contexts/AuthContext'

import MainLayout from './layouts/MainLayout'

import ProtectedRoute from './components/layout/ProtectedRoute'
import GuestRoute from './components/layout/GuestRoute'

import DashboardPage from './pages/dashboard/DashboardPage'
import ProjectsPage from './pages/projects/ProjectsPage'
import DocumentsPage from './pages/documents/DocumentsPage'
import DrawingsPage from './pages/drawings/DrawingsPage'
import TasksPage from './pages/tasks/TasksPage'
import TeamPage from './pages/team/TeamPage'
import LoginPage from './pages/auth/LoginPage'

import { WorkspaceProvider } from './contexts/WorkspaceContext'
import RegisterPage from './pages/auth/RegisterPage'
import CompanyOnboardingPage from './pages/onboarding/CompanyOnboardingPage'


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
    <Route
        element={
            <WorkspaceProvider>
                <Routes>
                    <Route path="/onboarding/company" element={<CompanyOnboardingPage />} />
                </Routes>
                <MainLayout />
            </WorkspaceProvider>
        }
    >
        <Route path="/" element={<DashboardPage />} />
        <Route path="/dashboard" element={<DashboardPage />} />
        <Route path="/projects" element={<ProjectsPage />} />
        <Route path="/documents" element={<DocumentsPage />} />
        <Route path="/drawings" element={<DrawingsPage />} />
        <Route path="/tasks" element={<TasksPage />} />
        <Route path="/team" element={<TeamPage />} />
    </Route>
</Route>
            <Route
                element={
                    <WorkspaceProvider>
                        <CompanyOnboardingPage />
                    </WorkspaceProvider>
                }
            >
                <Route path="/onboarding/company" element={<CompanyOnboardingPage />} />
            </Route>

          </Route>

        </Routes>
      </BrowserRouter>
    </AuthProvider>
  )
}

export default App