import { BrowserRouter, Routes, Route } from 'react-router-dom'

import MainLayout from './layouts/MainLayout'

import DashboardPage from './pages/dashboard/DashboardPage'
import ProjectsPage from './pages/projects/ProjectsPage'
import DocumentsPage from './pages/documents/DocumentsPage'
import DrawingsPage from './pages/drawings/DrawingsPage'
import TasksPage from './pages/tasks/TasksPage'
import TeamPage from './pages/team/TeamPage'
import LoginPage from './pages/auth/LoginPage'

function App() {
  return (
    <BrowserRouter>
      <Routes>

        {/* Authentication */}
        <Route path="/login" element={<LoginPage />} />

        {/* Main application */}
        <Route element={<MainLayout />}>
          <Route path="/" element={<DashboardPage />} />
          <Route path="/projects" element={<ProjectsPage />} />
          <Route path="/documents" element={<DocumentsPage />} />
          <Route path="/drawings" element={<DrawingsPage />} />
          <Route path="/tasks" element={<TasksPage />} />
          <Route path="/team" element={<TeamPage />} />
        </Route>

      </Routes>
    </BrowserRouter>
  )
}

export default App