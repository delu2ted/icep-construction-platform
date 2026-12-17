import { useState } from 'react'

import {
    Bell,
    Building2,
    ChevronDown,
    Search,
} from 'lucide-react'

import { useWorkspace } from '../../contexts/WorkspaceContext'
import { useAuth } from '../../contexts/AuthContext'

function Topbar() {
    const {
        companies,
        projects,
        selectedCompany,
        selectedProject,
        selectCompany,
        selectProject,
        isLoading,
    } = useWorkspace()

    const { user } = useAuth()

    const [selectionError, setSelectionError] = useState<string | null>(null)

    const handleCompanyChange = async (
        event: React.ChangeEvent<HTMLSelectElement>,
    ) => {
        const companyId = event.target.value

        if (!companyId) return

        setSelectionError(null)

        try {
            await selectCompany(companyId)
        } catch {
            setSelectionError('Unable to switch company.')
        }
    }

    const handleProjectChange = async (
        event: React.ChangeEvent<HTMLSelectElement>,
    ) => {
        const projectId = event.target.value

        if (!selectedCompany) return

        setSelectionError(null)

        try {
            if (!projectId) {
                // Return to the company-level workspace.
                await selectCompany(selectedCompany.id)
            } else {
                await selectProject(projectId)
            }
        } catch {
            setSelectionError('Unable to switch project.')
        }
    }

    return (
        <header className="sticky top-0 z-20 flex min-h-20 items-center justify-between gap-4 border-b border-gray-200 bg-white px-5 py-3 md:px-8">

            {/* Workspace selectors */}
            <div className="flex min-w-0 flex-col gap-1">

                <p className="text-xs font-medium uppercase tracking-wider text-gray-500">
                    Workspace
                </p>

                <div className="flex flex-wrap items-center gap-3">

                    {/* Company selector */}
                    <div className="flex items-center gap-2">
                        <Building2 size={18} className="shrink-0 text-[#0A143A]" />

                        <div className="relative">
                            <select
                                value={selectedCompany?.id ?? ''}
                                onChange={handleCompanyChange}
                                disabled={isLoading || companies.length === 0}
                                className="max-w-48 appearance-none bg-transparent pr-6 text-sm font-semibold text-[#0A143A] outline-none disabled:opacity-50"
                            >
                                <option value="">
                                    {isLoading
                                        ? 'Loading companies...'
                                        : 'Select company'}
                                </option>

                                {companies.map((company) => (
                                    <option key={company.id} value={company.id}>
                                        {company.name}
                                    </option>
                                ))}
                            </select>

                            <ChevronDown
                                size={15}
                                className="pointer-events-none absolute right-0 top-1/2 -translate-y-1/2 text-gray-500"
                            />
                        </div>
                    </div>

                    {/* Project selector */}
                    <div className="relative border-l border-gray-200 pl-3">
                        <select
                            value={selectedProject?.id ?? ''}
                            onChange={handleProjectChange}
                            disabled={
                                isLoading ||
                                !selectedCompany ||
                                projects.length === 0
                            }
                            className="max-w-48 appearance-none bg-transparent pr-6 text-sm text-gray-600 outline-none disabled:opacity-50"
                        >
                            <option value="">
                                {projects.length > 0
                                    ? 'Company workspace'
                                    : 'No projects available'}
                            </option>

                            {projects.map((project) => (
                                <option key={project.id} value={project.id}>
                                    {project.name}
                                </option>
                            ))}
                        </select>

                        <ChevronDown
                            size={15}
                            className="pointer-events-none absolute right-1 top-1/2 -translate-y-1/2 text-gray-500"
                        />
                    </div>

                </div>

                {selectionError && (
                    <p className="text-xs text-red-600">
                        {selectionError}
                    </p>
                )}

            </div>

            {/* Actions */}
            <div className="flex shrink-0 items-center gap-3 md:gap-5">

                <div className="hidden items-center gap-2 border border-gray-200 bg-gray-50 px-3 py-2 md:flex">
                    <Search size={17} className="text-gray-400" />

                    <input
                        type="search"
                        placeholder="Search projects..."
                        className="w-40 bg-transparent text-sm outline-none placeholder:text-gray-400"
                    />
                </div>

                <button
                    type="button"
                    aria-label="Notifications"
                    className="relative p-2 text-gray-500 hover:bg-gray-100"
                >
                    <Bell size={21} />

                    <span className="absolute right-2 top-2 h-2 w-2 rounded-full bg-red-500" />
                </button>

                <div
                    className="flex h-9 w-9 items-center justify-center rounded-full bg-[#0A143A] text-sm font-semibold text-white"
                    title={user?.name ?? 'User'}
                >
                    {user?.name?.charAt(0).toUpperCase() ?? 'U'}
                </div>

            </div>
        </header>
    )
}

export default Topbar