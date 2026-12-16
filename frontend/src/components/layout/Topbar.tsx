import {
    Bell,
    Building2,
    ChevronDown,
    Search,
} from 'lucide-react'

function Topbar() {
    return (
        <header className="sticky top-0 z-20 flex h-20 items-center justify-between border-b border-gray-200 bg-white px-5 md:px-8">

        {/* Workspace selector */}
        <div>
            <p className="text-sm text-gray-500">Workspace</p>

            <button className="flex items-center gap-2 font-semibold text-[#1F2E4A]">
            <Building2 size={18} />
            ICEP Construction
            <ChevronDown size={16} />
            </button>
        </div>

        {/* Actions */}
        <div className="flex items-center gap-3 md:gap-5">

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

            <button
            type="button"
            aria-label="User profile"
            className="flex h-9 w-9 items-center justify-center rounded-full bg-[#1F2E4A] text-sm font-semibold text-white"
            >
            U
            </button>

        </div>
        </header>
    )
}

export default Topbar