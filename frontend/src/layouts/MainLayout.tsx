import { Outlet } from 'react-router-dom'
import Sidebar from '../components/layout/Sidebar'
import Topbar from '../components/layout/Topbar'

function MainLayout() {
    return (
        <div className="min-h-screen bg-[#F8F9FA] text-[#343A40]">

        <Sidebar />

        <div className="min-h-screen lg:ml-64">

            <Topbar />

            <main className="p-5 md:p-8">
            <Outlet />
            </main>

            <footer className="px-5 pb-6 text-xs text-gray-400 md:px-8">
            ICEP – Integrated Construction Engineering Platform
            </footer>

        </div>
        </div>
    )
}

export default MainLayout