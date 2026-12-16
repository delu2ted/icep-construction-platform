import {
    CalendarDays,
    ClipboardList,
    FileText,
    FolderKanban,
    LayoutDashboard,
    Settings,
    Users,
    HardHat,
} from 'lucide-react'

import { NavLink } from 'react-router-dom'

const navigation = [
    { name: 'Dashboard', path: '/', icon: LayoutDashboard },
    { name: 'Projects', path: '/projects', icon: FolderKanban },
    { name: 'Documents', path: '/documents', icon: FileText },
    { name: 'Drawings', path: '/drawings', icon: ClipboardList },
    { name: 'Tasks', path: '/tasks', icon: CalendarDays },
    { name: 'Team', path: '/team', icon: Users },
]

function Sidebar() {
    return (
        <aside className="fixed inset-y-0 left-0 z-30 hidden w-64 flex-col bg-[#1F2E4A] text-white lg:flex">

        {/* Brand */}
        <div className="flex h-20 items-center gap-3 border-b border-white/10 px-6">
            <div className="flex h-10 w-10 items-center justify-center rounded-md bg-[#FFDD00] text-[#1F2E4A]">
            <HardHat size={25} />
            </div>

            <div>
            <h1 className="text-xl font-bold">ICEP</h1>
            <p className="text-xs text-slate-300">
                Construction Platform
            </p>
            </div>
        </div>

        {/* Navigation */}
        <div className="px-4 py-6">
            <p className="mb-3 px-3 text-xs font-semibold uppercase tracking-wider text-slate-400">
            Workspace
            </p>

            <nav className="space-y-1">
            {navigation.map((item) => {
                const Icon = item.icon

                return (
                <NavLink
                    key={item.name}
                    to={item.path}
                    end={item.path === '/'}
                    className={({ isActive }) =>
                    `flex items-center gap-3 border-l-2 px-3 py-3 text-sm transition ${
                        isActive
                        ? 'border-[#FFDD00] bg-white/10 font-semibold text-white'
                        : 'border-transparent text-slate-300 hover:bg-white/10 hover:text-white'
                    }`
                    }
                >
                    <Icon size={19} />
                    {item.name}
                </NavLink>
                )
            })}
            </nav>
        </div>

        {/* Bottom section */}
        <div className="mt-auto border-t border-white/10 p-4">

            <NavLink
            to="/settings"
            className="flex items-center gap-3 px-3 py-3 text-sm text-slate-300 hover:bg-white/10 hover:text-white"
            >
            <Settings size={19} />
            Settings
            </NavLink>

            <div className="mt-4 flex items-center gap-3 bg-white/5 p-3">
            <div className="flex h-9 w-9 items-center justify-center rounded-full bg-[#26C6DA] font-semibold text-[#1F2E4A]">
                U
            </div>

            <div>
                <p className="text-sm font-medium">User Account</p>
                <p className="text-xs text-slate-400">
                Workspace Member
                </p>
            </div>
            </div>
        </div>
        </aside>
    )
}

export default Sidebar