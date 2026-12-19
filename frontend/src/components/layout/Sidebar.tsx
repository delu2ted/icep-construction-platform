import { useState } from 'react'

import {
    Activity,
    BarChart3,
    BookOpen,
    Building2,
    CalendarDays,
    ChevronDown,
    ClipboardList,
    FileText,
    FolderKanban,
    HardHat,
    LayoutDashboard,
    LogOut,
    Package,
    Settings,
    ShieldCheck,
    ShoppingCart,
    Users,
    Wallet,
    Warehouse,
    Workflow,
    type LucideIcon,
} from 'lucide-react'

import { NavLink, useNavigate } from 'react-router-dom'

import { useWorkspace } from '../../contexts/WorkspaceContext'
import { useAuth } from '../../contexts/AuthContext'

const iconMap: Record<string, LucideIcon> = {
    LayoutDashboard,
    FolderKanban,
    FileText,
    ClipboardList,
    CalendarDays,
    Users,
    Activity,
    BookOpen,
    BarChart3,
    Package,
    ShoppingCart,
    ShieldCheck,
    Wallet,
    Warehouse,
    Workflow,
    Settings,
    Building2,
}

const groupLabels: Record<string, string> = {
    workspace: 'Workspace',
    professional: 'Professional Modules',
    administration: 'Administration',
}

function Sidebar() {
    const { modules, isLoading } = useWorkspace()
    const { user, logout } = useAuth()

    const navigate = useNavigate()

    const [isProfileOpen, setIsProfileOpen] = useState(false)
    const [isLoggingOut, setIsLoggingOut] = useState(false)

    const groupedModules = modules.reduce<Record<string, typeof modules>>(
        (groups, module) => {
            if (!groups[module.group]) {
                groups[module.group] = []
            }

            groups[module.group].push(module)

            return groups
        },
        {},
    )

    const groupOrder = [
        'workspace',
        'professional',
        'administration',
    ]

    const handleLogout = async () => {
        if (isLoggingOut) return

        setIsLoggingOut(true)

        try {
            await logout()

            navigate('/login', { replace: true })
        } catch (error) {
            console.error('Logout failed:', error)

            // Local authentication is cleared by AuthContext's finally block.
            navigate('/login', { replace: true })
        } finally {
            setIsLoggingOut(false)
        }
    }

    return (
        <aside className="fixed inset-y-0 left-0 z-30 hidden w-64 flex-col bg-[#0A143A] text-white lg:flex">

            {/* Brand */}
            <div className="flex h-20 items-center gap-3 border-b border-white/10 px-6">
                <div className="flex h-10 w-10 items-center justify-center bg-[#FFDD00] text-[#0A143A]">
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
            <div className="flex-1 overflow-y-auto px-4 py-6">

                {isLoading ? (
                    <p className="px-3 text-sm text-slate-400">
                        Loading modules...
                    </p>
                ) : modules.length === 0 ? (
                    <p className="px-3 text-sm leading-6 text-slate-400">
                        Select a company and project to view your available modules.
                    </p>
                ) : (
                    <nav className="space-y-7">
                        {groupOrder.map((group) => {
                            const groupModules = groupedModules[group]

                            if (!groupModules?.length) {
                                return null
                            }

                            return (
                                <div key={group}>
                                    <p className="mb-3 px-3 text-xs font-semibold uppercase tracking-wider text-slate-400">
                                        {groupLabels[group] ?? group}
                                    </p>

                                    <div className="space-y-1">
                                        {groupModules.map((module) => {
                                            const Icon =
                                                iconMap[module.icon] ??
                                                FolderKanban

                                            return (
                                                <NavLink
                                                    key={module.key}
                                                    to={module.route}
                                                    end={module.route === '/'}
                                                    className={({ isActive }) =>
                                                        `flex items-center gap-3 border-l-2 px-3 py-3 text-sm transition ${
                                                            isActive
                                                                ? 'border-[#FFDD00] bg-white/10 font-semibold text-white'
                                                                : 'border-transparent text-slate-300 hover:bg-white/10 hover:text-white'
                                                        }`
                                                    }
                                                >
                                                    <Icon size={19} />
                                                    <span>{module.name}</span>
                                                </NavLink>
                                            )
                                        })}
                                    </div>
                                </div>
                            )
                        })}
                    </nav>
                )}

            </div>

            {/* Profile section */}
            <div className="relative border-t border-white/10 p-4">

                {isProfileOpen && (
                    <div className="mb-2 border border-white/10 bg-[#16234A] p-2">

                        <div className="border-b border-white/10 px-3 py-3">
                            <p className="text-xs text-slate-400">
                                Signed in as
                            </p>

                            <p className="mt-1 truncate text-sm font-semibold">
                                {user?.name}
                            </p>

                            <p className="truncate text-xs text-slate-400">
                                {user?.email}
                            </p>
                        </div>

                        <button
                            type="button"
                            onClick={handleLogout}
                            disabled={isLoggingOut}
                            className="mt-2 flex w-full items-center gap-3 px-3 py-3 text-sm text-red-300 transition hover:bg-red-500/10 hover:text-red-200 disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            <LogOut size={18} />

                            {isLoggingOut ? 'Signing out...' : 'Sign out'}
                        </button>

                    </div>
                )}

                <button
                    type="button"
                    onClick={() => setIsProfileOpen(!isProfileOpen)}
                    aria-expanded={isProfileOpen}
                    aria-label="Open account menu"
                    className="flex w-full items-center gap-3 bg-white/5 p-3 text-left transition hover:bg-white/10"
                >
                    <div className="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-[#26C6DA] font-semibold text-[#0A143A]">
                        {user?.name?.charAt(0).toUpperCase() ?? 'U'}
                    </div>

                    <div className="min-w-0 flex-1">
                        <p className="truncate text-sm font-medium">
                            {user?.name ?? 'User Account'}
                        </p>

                        <p className="truncate text-xs text-slate-400">
                            {user?.email ?? 'Workspace Member'}
                        </p>
                    </div>

                    <ChevronDown
                        size={17}
                        className={`shrink-0 text-slate-400 transition ${
                            isProfileOpen ? 'rotate-180' : ''
                        }`}
                    />
                </button>

            </div>
        </aside>
    )
}

export default Sidebar