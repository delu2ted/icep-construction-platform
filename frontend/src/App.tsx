import {
  Activity,
  Bell,
  Building2,
  CalendarDays,
  ChevronDown,
  ClipboardList,
  FileText,
  FolderKanban,
  LayoutDashboard,
  Menu,
  Plus,
  Search,
  Settings,
  Users,
  HardHat,
} from 'lucide-react'

const navigation = [
  { name: 'Dashboard', icon: LayoutDashboard },
  { name: 'Projects', icon: FolderKanban },
  { name: 'Documents', icon: FileText },
  { name: 'Drawings', icon: ClipboardList },
  { name: 'Tasks', icon: CalendarDays },
  { name: 'Team', icon: Users },
]

const projects = [
  {
    name: 'Kigali Commercial Complex',
    location: 'Kigali, Rwanda',
    progress: 72,
    status: 'In Progress',
    color: 'bg-cyan-500',
  },
  {
    name: 'Residential Development',
    location: 'Gasabo, Kigali',
    progress: 45,
    status: 'In Progress',
    color: 'bg-yellow-500',
  },
  {
    name: 'Office Building Renovation',
    location: 'Nyarugenge, Kigali',
    progress: 100,
    status: 'Completed',
    color: 'bg-green-500',
  },
]

function App() {
  return (
    <div className="min-h-screen bg-[#F8F9FA] text-[#343A40]">

      {/* Sidebar */}
      <aside className="fixed inset-y-0 left-0 z-30 hidden w-64 flex-col bg-[#1F2E4A] text-white lg:flex">

        <div className="flex h-20 items-center gap-3 border-b border-white/10 px-6">
          <div className="flex h-10 w-10 items-center justify-center rounded-md bg-[#FFDD00] text-[#1F2E4A]">
            <HardHat size={25} />
          </div>

          <div>
            <h1 className="text-xl font-bold tracking-wide">ICEP</h1>
            <p className="text-xs text-slate-300">
              Construction Platform
            </p>
          </div>
        </div>

        <div className="px-4 py-6">
          <p className="mb-3 px-3 text-xs font-semibold uppercase tracking-wider text-slate-400">
            Workspace
          </p>

          <nav className="space-y-1">
            {navigation.map((item, index) => {
              const Icon = item.icon

              return (
                <button
                  key={item.name}
                  className={`flex w-full items-center gap-3 rounded-md px-3 py-3 text-sm transition ${
                    index === 0
                      ? 'bg-white/10 font-semibold text-white'
                      : 'text-slate-300 hover:bg-white/10 hover:text-white'
                  }`}
                >
                  <Icon size={19} />
                  {item.name}
                </button>
              )
            })}
          </nav>
        </div>

        <div className="mt-auto border-t border-white/10 p-4">
          <button className="flex w-full items-center gap-3 rounded-md px-3 py-3 text-sm text-slate-300 hover:bg-white/10">
            <Settings size={19} />
            Settings
          </button>

          <div className="mt-4 flex items-center gap-3 rounded-md bg-white/5 p-3">
            <div className="flex h-9 w-9 items-center justify-center rounded-full bg-[#26C6DA] font-semibold text-[#1F2E4A]">
              U
            </div>

            <div>
              <p className="text-sm font-medium">User Account</p>
              <p className="text-xs text-slate-400">Workspace Member</p>
            </div>
          </div>
        </div>
      </aside>

      {/* Main content */}
      <div className="lg:ml-64">

        {/* Top navigation */}
        <header className="sticky top-0 z-20 flex h-20 items-center justify-between border-b border-gray-200 bg-white px-5 md:px-8">

          <div className="flex items-center gap-3">
            <button className="rounded-md p-2 text-gray-600 hover:bg-gray-100 lg:hidden">
              <Menu size={22} />
            </button>

            <div>
              <p className="text-sm text-gray-500">Workspace</p>
              <button className="flex items-center gap-2 font-semibold text-[#1F2E4A]">
                <Building2 size={18} />
                ICEP Construction
                <ChevronDown size={16} />
              </button>
            </div>
          </div>

          <div className="flex items-center gap-3 md:gap-5">
            <div className="hidden items-center gap-2 rounded-md border border-gray-200 bg-gray-50 px-3 py-2 md:flex">
              <Search size={17} className="text-gray-400" />
              <input
                type="search"
                placeholder="Search projects..."
                className="w-40 bg-transparent text-sm outline-none placeholder:text-gray-400"
              />
            </div>

            <button className="relative rounded-md p-2 text-gray-500 hover:bg-gray-100">
              <Bell size={21} />
              <span className="absolute right-2 top-2 h-2 w-2 rounded-full bg-red-500" />
            </button>

            <div className="flex h-9 w-9 items-center justify-center rounded-full bg-[#1F2E4A] text-sm font-semibold text-white">
              U
            </div>
          </div>
        </header>

        {/* Dashboard */}
        <main className="p-5 md:p-8">

          <div className="mb-8 flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
            <div>
              <h2 className="text-2xl font-bold text-[#1F2E4A]">
                Dashboard
              </h2>
              <p className="mt-1 text-sm text-gray-500">
                Welcome back. Here's what's happening across your projects.
              </p>
            </div>

            <button className="flex items-center justify-center gap-2 rounded-md bg-[#1F2E4A] px-4 py-3 text-sm font-semibold text-white transition hover:bg-[#293e62]">
              <Plus size={18} />
              New Project
            </button>
          </div>

          {/* Statistics */}
          <section className="mb-8 grid grid-cols-1 gap-5 sm:grid-cols-2 xl:grid-cols-4">

            {[
              { label: 'Total Projects', value: '12', icon: FolderKanban, detail: 'Across your workspace' },
              { label: 'Active Projects', value: '08', icon: Activity, detail: 'Currently in progress' },
              { label: 'Completed Projects', value: '03', icon: ClipboardList, detail: 'Successfully completed' },
              { label: 'Team Members', value: '24', icon: Users, detail: 'Across all projects' },
            ].map((stat) => {
              const Icon = stat.icon

              return (
                <div key={stat.label} className="rounded-md border border-gray-200 bg-white p-5 shadow-sm">
                  <div className="flex items-center justify-between">
                    <p className="text-sm font-medium text-gray-500">
                      {stat.label}
                    </p>

                    <div className="rounded-md bg-[#1F2E4A]/5 p-2 text-[#1F2E4A]">
                      <Icon size={20} />
                    </div>
                  </div>

                  <h3 className="mt-4 text-3xl font-bold text-[#1F2E4A]">
                    {stat.value}
                  </h3>

                  <p className="mt-1 text-xs text-gray-400">
                    {stat.detail}
                  </p>
                </div>
              )
            })}

          </section>

          {/* Projects */}
          <section className="rounded-md border border-gray-200 bg-white shadow-sm">

            <div className="flex flex-col justify-between gap-3 border-b border-gray-100 p-5 sm:flex-row sm:items-center">
              <div>
                <h3 className="font-semibold text-[#1F2E4A]">
                  Recent Projects
                </h3>
                <p className="mt-1 text-sm text-gray-500">
                  Overview of your latest construction projects.
                </p>
              </div>

              <button className="text-sm font-semibold text-[#1F2E4A] hover:underline">
                View all projects
              </button>
            </div>

            <div className="overflow-x-auto">
              <table className="w-full min-w-[600px] text-left text-sm">
                <thead className="bg-gray-50 text-xs uppercase text-gray-500">
                  <tr>
                    <th className="px-5 py-4 font-semibold">Project</th>
                    <th className="px-5 py-4 font-semibold">Progress</th>
                    <th className="px-5 py-4 font-semibold">Status</th>
                    <th className="px-5 py-4 font-semibold">Location</th>
                  </tr>
                </thead>

                <tbody className="divide-y divide-gray-100">
                  {projects.map((project) => (
                    <tr key={project.name} className="hover:bg-gray-50">
                      <td className="px-5 py-4 font-medium text-[#1F2E4A]">
                        {project.name}
                      </td>

                      <td className="px-5 py-4">
                        <div className="flex items-center gap-3">
                          <div className="h-2 w-24 overflow-hidden rounded-full bg-gray-100">
                            <div
                              className={`h-full rounded-full ${project.color}`}
                              style={{ width: `${project.progress}%` }}
                            />
                          </div>
                          <span className="text-xs text-gray-500">
                            {project.progress}%
                          </span>
                        </div>
                      </td>

                      <td className="px-5 py-4">
                        <span className={`rounded-full px-3 py-1 text-xs font-medium ${
                          project.status === 'Completed'
                            ? 'bg-green-50 text-green-700'
                            : 'bg-blue-50 text-blue-700'
                        }`}>
                          {project.status}
                        </span>
                      </td>

                      <td className="px-5 py-4 text-gray-500">
                        {project.location}
                      </td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>

          </section>

          <footer className="mt-8 flex flex-col justify-between gap-2 text-xs text-gray-400 sm:flex-row">
            <p>ICEP – Integrated Construction Engineering Platform</p>
            <p>Construction management made more connected.</p>
          </footer>

        </main>
      </div>
    </div>
  )
}

export default App