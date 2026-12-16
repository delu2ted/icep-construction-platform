import {
  Activity,
  ClipboardList,
  FolderKanban,
  Users,
  Plus,
} from 'lucide-react'

const projects = [
  {
    name: 'Kigali Commercial Complex',
    location: 'Kigali, Rwanda',
    progress: 72,
    status: 'In Progress',
  },
  {
    name: 'Residential Development',
    location: 'Gasabo, Kigali',
    progress: 45,
    status: 'In Progress',
  },
  {
    name: 'Office Building Renovation',
    location: 'Nyarugenge, Kigali',
    progress: 100,
    status: 'Completed',
  },
]

const statistics = [
  {
    label: 'Total Projects',
    value: '12',
    description: 'Across your workspace',
    icon: FolderKanban,
  },
  {
    label: 'Active Projects',
    value: '08',
    description: 'Currently in progress',
    icon: Activity,
  },
  {
    label: 'Completed Projects',
    value: '03',
    description: 'Successfully completed',
    icon: ClipboardList,
  },
  {
    label: 'Team Members',
    value: '24',
    description: 'Across all projects',
    icon: Users,
  },
]

function DashboardPage() {
  return (
    <>
      {/* Page heading */}
      <div className="mb-8 flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
        <div>
          <h1 className="text-2xl font-bold text-[#1F2E4A]">
            Dashboard
          </h1>

          <p className="mt-2 text-sm text-gray-500">
            Welcome back. Here's what's happening across your projects.
          </p>
        </div>

        <button className="flex items-center justify-center gap-2 bg-[#1F2E4A] px-4 py-3 text-sm font-semibold text-white hover:bg-[#293e62]">
          <Plus size={18} />
          New Project
        </button>
      </div>

      {/* Statistics */}
      <section className="mb-8 grid grid-cols-1 gap-5 sm:grid-cols-2 xl:grid-cols-4">
        {statistics.map((stat) => {
          const Icon = stat.icon

          return (
            <div
              key={stat.label}
              className="border border-gray-200 bg-white p-5 shadow-sm"
            >
              <div className="flex items-center justify-between">
                <p className="text-sm font-medium text-gray-500">
                  {stat.label}
                </p>

                <div className="bg-gray-100 p-2 text-[#1F2E4A]">
                  <Icon size={20} />
                </div>
              </div>

              <h2 className="mt-4 text-3xl font-bold text-[#1F2E4A]">
                {stat.value}
              </h2>

              <p className="mt-1 text-xs text-gray-400">
                {stat.description}
              </p>
            </div>
          )
        })}
      </section>

      {/* Recent projects */}
      <section className="border border-gray-200 bg-white shadow-sm">
        <div className="flex flex-col justify-between gap-3 border-b border-gray-200 p-5 sm:flex-row sm:items-center">
          <div>
            <h2 className="font-semibold text-[#1F2E4A]">
              Recent Projects
            </h2>

            <p className="mt-1 text-sm text-gray-500">
              Overview of your latest construction projects.
            </p>
          </div>

          <button className="text-sm font-semibold text-[#1F2E4A] hover:underline">
            View all projects
          </button>
        </div>

        <div className="overflow-x-auto">
          <table className="w-full min-w-[650px] text-left text-sm">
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
                      <div className="h-2 w-24 bg-gray-100">
                        <div
                          className={`h-full ${
                            project.progress === 100
                              ? 'bg-green-500'
                              : project.progress >= 60
                                ? 'bg-[#26C6DA]'
                                : 'bg-[#FFDD00]'
                          }`}
                          style={{ width: `${project.progress}%` }}
                        />
                      </div>

                      <span className="text-xs text-gray-500">
                        {project.progress}%
                      </span>
                    </div>
                  </td>

                  <td className="px-5 py-4">
                    <span
                      className={`px-3 py-1 text-xs font-medium ${
                        project.status === 'Completed'
                          ? 'bg-green-50 text-green-700'
                          : 'bg-blue-50 text-blue-700'
                      }`}
                    >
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
    </>
  )
}

export default DashboardPage