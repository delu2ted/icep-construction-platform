import { useMemo, useState } from 'react'
import { useNavigate } from 'react-router-dom'
import {
    Plus,
    Search,
    FolderKanban,
    MapPin,
    CalendarDays,
    ArrowRight,
    Building2,
    BriefcaseBusiness,
} from 'lucide-react'

import { useWorkspace } from '../../contexts/WorkspaceContext'

const statusStyles: Record<string, string> = {
    draft: 'bg-gray-100 text-gray-700',
    active: 'bg-green-100 text-green-700',
    'on-hold': 'bg-amber-100 text-amber-700',
    completed: 'bg-blue-100 text-blue-700',
    cancelled: 'bg-red-100 text-red-700',
}

const formatDate = (date: string | null | undefined) => {
    if (!date) {
        return 'Not set'
    }

    const parsedDate = new Date(date)

    if (Number.isNaN(parsedDate.getTime())) {
        return 'Not set'
    }

    return parsedDate.toLocaleDateString('en-GB', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
    })
}

function ProjectsPage() {
    const navigate = useNavigate()
    const { projects, selectedCompany, isLoading } = useWorkspace()

    const [search, setSearch] = useState('')
    const [statusFilter, setStatusFilter] = useState('all')

    const filteredProjects = useMemo(() => {
        return projects.filter((project) => {
            const matchesSearch = [
                project.name,
                project.code,
                project.project_type ?? '',
                project.location ?? '',
            ].some((value) =>
                value.toLowerCase().includes(search.toLowerCase()),
            )

            const matchesStatus =
                statusFilter === 'all' || project.status === statusFilter

            return matchesSearch && matchesStatus
        })
    }, [projects, search, statusFilter])

    const projectCounts = {
        total: projects.length,
        active: projects.filter((project) => project.status === 'active').length,
        completed: projects.filter((project) => project.status === 'completed').length,
        onHold: projects.filter((project) => project.status === 'on-hold').length,
    }

    return (
        <div className="mx-auto max-w-7xl space-y-8">

            {/* Page heading */}
            <div className="flex flex-col justify-between gap-5 sm:flex-row sm:items-center">
                <div>
                    <div className="mb-2 flex items-center gap-2 text-xs font-semibold uppercase tracking-wider text-[#26C6DA]">
                        <FolderKanban size={15} />
                        Project management
                    </div>

                    <h1 className="text-3xl font-bold tracking-tight text-[#0A143A]">
                        Projects
                    </h1>

                    <p className="mt-2 text-sm text-gray-500">
                        Manage and monitor your construction projects.
                    </p>
                </div>

                <button
                    type="button"
                    onClick={() => navigate('/projects/create')}
                    className="flex items-center justify-center gap-2 bg-[#0A143A] px-5 py-3 text-sm font-semibold text-white transition hover:bg-[#14275C]"
                >
                    <Plus size={18} />
                    Create project
                </button>
            </div>

            {/* Company information */}
            {selectedCompany && (
                <div className="flex items-center gap-3 border border-gray-200 bg-white px-5 py-4">
                    <div className="flex h-10 w-10 items-center justify-center bg-[#E8F8FA] text-[#0A143A]">
                        <Building2 size={20} />
                    </div>

                    <div>
                        <p className="text-xs text-gray-400">
                            Current company workspace
                        </p>

                        <p className="text-sm font-semibold text-[#0A143A]">
                            {selectedCompany.name}
                        </p>
                    </div>
                </div>
            )}

            {/* Statistics */}
            <div className="grid grid-cols-2 gap-4 lg:grid-cols-4">

                {[
                    {
                        label: 'Total projects',
                        value: projectCounts.total,
                        icon: FolderKanban,
                    },
                    {
                        label: 'Active projects',
                        value: projectCounts.active,
                        icon: BriefcaseBusiness,
                    },
                    {
                        label: 'Completed',
                        value: projectCounts.completed,
                        icon: Building2,
                    },
                    {
                        label: 'On hold',
                        value: projectCounts.onHold,
                        icon: CalendarDays,
                    },
                ].map((item) => {
                    const Icon = item.icon

                    return (
                        <div
                            key={item.label}
                            className="border border-gray-200 bg-white p-5"
                        >
                            <div className="flex items-center justify-between">
                                <p className="text-sm text-gray-500">
                                    {item.label}
                                </p>

                                <Icon size={19} className="text-[#26C6DA]" />
                            </div>

                            <p className="mt-4 text-3xl font-bold text-[#0A143A]">
                                {item.value}
                            </p>
                        </div>
                    )
                })}

            </div>

            {/* Project list */}
            <section className="border border-gray-200 bg-white">

                <div className="flex flex-col gap-4 border-b border-gray-200 p-5 lg:flex-row lg:items-center lg:justify-between">

                    <div>
                        <h2 className="font-semibold text-[#0A143A]">
                            All projects
                        </h2>

                        <p className="mt-1 text-xs text-gray-400">
                            {projects.length} project{projects.length === 1 ? '' : 's'} in this workspace
                        </p>
                    </div>

                    <div className="flex flex-col gap-3 sm:flex-row">

                        <div className="flex items-center gap-2 border border-gray-300 px-3">
                            <Search size={17} className="text-gray-400" />

                            <input
                                type="search"
                                value={search}
                                onChange={(event) => setSearch(event.target.value)}
                                placeholder="Search projects..."
                                className="w-full py-2.5 text-sm outline-none sm:w-52"
                            />
                        </div>

                        <select
                            value={statusFilter}
                            onChange={(event) => setStatusFilter(event.target.value)}
                            className="border border-gray-300 bg-white px-3 py-2.5 text-sm text-gray-600 outline-none focus:border-[#0A143A]"
                        >
                            <option value="all">All statuses</option>
                            <option value="draft">Draft</option>
                            <option value="active">Active</option>
                            <option value="on-hold">On hold</option>
                            <option value="completed">Completed</option>
                            <option value="cancelled">Cancelled</option>
                        </select>

                    </div>
                </div>

                {isLoading ? (
                    <div className="px-6 py-16 text-center text-sm text-gray-500">
                        Loading projects...
                    </div>
                ) : filteredProjects.length === 0 ? (
                    <div className="px-6 py-16 text-center">

                        <div className="mx-auto flex h-14 w-14 items-center justify-center bg-[#E8F8FA] text-[#0A143A]">
                            <FolderKanban size={27} />
                        </div>

                        <h3 className="mt-5 font-semibold text-[#0A143A]">
                            {projects.length === 0
                                ? 'No projects yet'
                                : 'No matching projects'}
                        </h3>

                        <p className="mx-auto mt-2 max-w-md text-sm leading-6 text-gray-500">
                            {projects.length === 0
                                ? 'Get started by creating your first construction project in this company workspace.'
                                : 'Try changing your search or status filter.'}
                        </p>

                        {projects.length === 0 && (
                            <button
                                type="button"
                                onClick={() => navigate('/projects/create')}
                                className="mt-6 inline-flex items-center gap-2 bg-[#0A143A] px-5 py-3 text-sm font-semibold text-white hover:bg-[#14275C]"
                            >
                                <Plus size={17} />
                                Create your first project
                            </button>
                        )}

                    </div>
                ) : (
                    <div className="divide-y divide-gray-100">

                        {filteredProjects.map((project) => (
                            <div
                                key={project.id}
                                className="flex flex-col gap-4 p-5 transition hover:bg-gray-50 sm:flex-row sm:items-center sm:justify-between"
                            >

                                <div className="flex min-w-0 items-start gap-4">

                                    <div className="flex h-11 w-11 shrink-0 items-center justify-center bg-[#F0F3F8] text-[#0A143A]">
                                        <FolderKanban size={21} />
                                    </div>

                                    <div className="min-w-0">

                                        <div className="flex flex-wrap items-center gap-3">
                                            <h3 className="font-semibold text-[#0A143A]">
                                                {project.name}
                                            </h3>

                                            <span className={`px-2.5 py-1 text-xs font-semibold capitalize ${
                                                statusStyles[project.status] ??
                                                'bg-gray-100 text-gray-700'
                                            }`}>
                                                {project.status.replace('-', ' ')}
                                            </span>
                                        </div>

                                        <p className="mt-1 text-xs text-gray-400">
                                            Project code: {project.code}
                                        </p>

                                        <div className="mt-3 flex flex-wrap gap-x-5 gap-y-2 text-xs text-gray-500">

                                            {project.project_type && (
                                                <span className="flex items-center gap-1.5">
                                                    <BriefcaseBusiness size={14} />
                                                    {project.project_type}
                                                </span>
                                            )}

                                            {project.location && (
                                                <span className="flex items-center gap-1.5">
                                                    <MapPin size={14} />
                                                    {project.location}
                                                </span>
                                            )}

                                            <span className="flex items-center gap-1.5">
                                                <CalendarDays size={14} />
                                                {formatDate(project.start_date)}
                                            </span>

                                        </div>
                                    </div>

                                </div>

                                <button
                                    type="button"
                                    onClick={() => navigate(`/projects/${project.id}`)}
                                    className="flex shrink-0 items-center gap-2 self-start text-sm font-semibold text-[#0A143A] transition hover:text-[#26C6DA] sm:self-center"
                                >
                                    View project
                                    <ArrowRight size={17} />
                                </button>

                            </div>
                        ))}

                    </div>
                )}

            </section>

        </div>
    )
}

export default ProjectsPage