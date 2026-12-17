import {
    Activity,
    BarChart3,
    Bell,
    BookOpen,
    Building2,
    CalendarDays,
    ClipboardList,
    FileText,
    FolderKanban,
    HardHat,
    LayoutDashboard,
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

import { NavLink } from 'react-router-dom'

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
    const { user } = useAuth()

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

            {/* Dynamic navigation */}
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

            {/* Bottom section */}
            <div className="border-t border-white/10 p-4">

                <div className="flex items-center gap-3 bg-white/5 p-3">
                    <div className="flex h-9 w-9 items-center justify-center rounded-full bg-[#26C6DA] font-semibold text-[#0A143A]">
                        {user?.name?.charAt(0).toUpperCase() ?? 'U'}
                    </div>

                    <div className="min-w-0">
                        <p className="truncate text-sm font-medium">
                            {user?.name ?? 'User Account'}
                        </p>

                        <p className="truncate text-xs text-slate-400">
                            {user?.email ?? 'Workspace Member'}
                        </p>
                    </div>
                </div>

            </div>
        </aside>
    )
}

export default Sidebar