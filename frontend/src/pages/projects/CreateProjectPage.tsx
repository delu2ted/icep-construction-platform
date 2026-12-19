import { useState, type FormEvent } from 'react'
import { useNavigate } from 'react-router-dom'
import {
    ArrowLeft,
    Building2,
    CalendarDays,
    MapPin,
    FileText,
    Loader2,
    Save,
} from 'lucide-react'
import axios from 'axios'

import { useWorkspace } from '../../contexts/WorkspaceContext'
import type { CreateProjectData } from '../../services/workspaceService'

function CreateProjectPage() {
    const navigate = useNavigate()
    const { selectedCompany, createProject } = useWorkspace()

    const [name, setName] = useState('')
    const [code, setCode] = useState('')
    const [description, setDescription] = useState('')
    const [projectType, setProjectType] = useState('')
    const [clientName, setClientName] = useState('')
    const [location, setLocation] = useState('')
    const [startDate, setStartDate] = useState('')
    const [expectedEndDate, setExpectedEndDate] = useState('')

    const [error, setError] = useState('')
    const [isSubmitting, setIsSubmitting] = useState(false)

    const inputClass =
        'w-full border border-gray-300 bg-white px-3 py-3 text-sm outline-none transition focus:border-[#0A143A]'

    const labelClass =
        'mb-2 block text-sm font-semibold text-[#343A40]'

    const handleSubmit = async (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault()

        if (!selectedCompany) {
            setError('Please select a company before creating a project.')
            return
        }

        setError('')
        setIsSubmitting(true)

        const projectData: CreateProjectData = {
            name: name.trim(),
            code: code.trim().toUpperCase(),
            description: description.trim() || undefined,
            project_type: projectType || undefined,
            client_name: clientName.trim() || undefined,
            location: location.trim() || undefined,
            country_code: selectedCompany.country_code,
            currency: selectedCompany.currency,
            start_date: startDate || undefined,
            expected_end_date: expectedEndDate || undefined,
        }

        try {
            await createProject(projectData)
            navigate('/projects', { replace: true })
        } catch (err) {
            if (axios.isAxiosError(err)) {
                const errors = err.response?.data?.errors

                if (errors) {
                    const firstError = Object.values(errors).flat()[0]
                    setError(String(firstError))
                } else {
                    setError(
                        err.response?.data?.message ??
                        'Unable to create the project. Please try again.',
                    )
                }
            } else if (err instanceof Error) {
                setError(err.message)
            } else {
                setError('An unexpected error occurred.')
            }
        } finally {
            setIsSubmitting(false)
        }
    }

    return (
        <div className="mx-auto max-w-5xl space-y-7">

            <div>
                <button
                    type="button"
                    onClick={() => navigate('/projects')}
                    className="mb-5 flex items-center gap-2 text-sm font-medium text-gray-500 transition hover:text-[#0A143A]"
                >
                    <ArrowLeft size={17} />
                    Back to projects
                </button>

                <h1 className="text-3xl font-bold tracking-tight text-[#0A143A]">
                    Create project
                </h1>

                <p className="mt-2 text-sm text-gray-500">
                    Set up a new construction project in your company workspace.
                </p>
            </div>

            {error && (
                <div
                    role="alert"
                    className="border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700"
                >
                    {error}
                </div>
            )}

            <form onSubmit={handleSubmit} className="space-y-6">

                <section className="border border-gray-200 bg-white">

                    <div className="flex items-center gap-3 border-b border-gray-200 px-6 py-5">
                        <Building2 size={21} className="text-[#26C6DA]" />

                        <div>
                            <h2 className="font-semibold text-[#0A143A]">
                                Project information
                            </h2>
                            <p className="text-xs text-gray-500">
                                Basic identification and project details.
                            </p>
                        </div>
                    </div>

                    <div className="grid gap-5 p-6 md:grid-cols-2">

                        <div className="md:col-span-2">
                            <label htmlFor="project_name" className={labelClass}>
                                Project name <span className="text-red-500">*</span>
                            </label>

                            <input
                                id="project_name"
                                type="text"
                                required
                                maxLength={200}
                                value={name}
                                onChange={(event) => setName(event.target.value)}
                                placeholder="e.g. Kigali Commercial Complex"
                                className={inputClass}
                            />
                        </div>

                        <div>
                            <label htmlFor="project_code" className={labelClass}>
                                Project code <span className="text-red-500">*</span>
                            </label>

                            <input
                                id="project_code"
                                type="text"
                                required
                                maxLength={50}
                                value={code}
                                onChange={(event) => setCode(event.target.value.toUpperCase())}
                                placeholder="e.g. KCC-001"
                                className={inputClass}
                            />

                            <p className="mt-1 text-xs text-gray-400">
                                Must be unique within your company.
                            </p>
                        </div>

                        <div>
                            <label htmlFor="project_type" className={labelClass}>
                                Project type
                            </label>

                            <select
                                id="project_type"
                                value={projectType}
                                onChange={(event) => setProjectType(event.target.value)}
                                className={inputClass}
                            >
                                <option value="">Select project type</option>
                                <option value="Residential">Residential</option>
                                <option value="Commercial">Commercial</option>
                                <option value="Industrial">Industrial</option>
                                <option value="Infrastructure">Infrastructure</option>
                                <option value="Institutional">Institutional</option>
                                <option value="Renovation">Renovation</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>

                        <div>
                            <label htmlFor="client_name" className={labelClass}>
                                Client / Project owner
                            </label>

                            <input
                                id="client_name"
                                type="text"
                                maxLength={200}
                                value={clientName}
                                onChange={(event) => setClientName(event.target.value)}
                                placeholder="Client or organisation name"
                                className={inputClass}
                            />
                        </div>

                        <div>
                            <label htmlFor="location" className={labelClass}>
                                Project location
                            </label>

                            <div className="flex items-center border border-gray-300 px-3 focus-within:border-[#0A143A]">
                                <MapPin size={17} className="shrink-0 text-gray-400" />

                                <input
                                    id="location"
                                    type="text"
                                    maxLength={255}
                                    value={location}
                                    onChange={(event) => setLocation(event.target.value)}
                                    placeholder="e.g. Gasabo, Kigali"
                                    className="w-full px-3 py-3 text-sm outline-none"
                                />
                            </div>
                        </div>

                        <div className="md:col-span-2">
                            <label htmlFor="description" className={labelClass}>
                                Project description
                            </label>

                            <textarea
                                id="description"
                                rows={4}
                                value={description}
                                onChange={(event) => setDescription(event.target.value)}
                                placeholder="Describe the project scope and objectives..."
                                className={inputClass}
                            />
                        </div>

                    </div>
                </section>

                <section className="border border-gray-200 bg-white">

                    <div className="flex items-center gap-3 border-b border-gray-200 px-6 py-5">
                        <CalendarDays size={21} className="text-[#26C6DA]" />

                        <div>
                            <h2 className="font-semibold text-[#0A143A]">
                                Project schedule
                            </h2>
                            <p className="text-xs text-gray-500">
                                Define the planned project dates.
                            </p>
                        </div>
                    </div>

                    <div className="grid gap-5 p-6 md:grid-cols-2">

                        <div>
                            <label htmlFor="start_date" className={labelClass}>
                                Planned start date
                            </label>

                            <input
                                id="start_date"
                                type="date"
                                value={startDate}
                                onChange={(event) => setStartDate(event.target.value)}
                                className={inputClass}
                            />
                        </div>

                        <div>
                            <label htmlFor="expected_end_date" className={labelClass}>
                                Expected completion date
                            </label>

                            <input
                                id="expected_end_date"
                                type="date"
                                min={startDate || undefined}
                                value={expectedEndDate}
                                onChange={(event) => setExpectedEndDate(event.target.value)}
                                className={inputClass}
                            />
                        </div>

                    </div>
                </section>

                <div className="flex flex-col-reverse justify-between gap-4 border-t border-gray-200 pt-6 sm:flex-row sm:items-center">

                    <p className="max-w-md text-xs leading-5 text-gray-400">
                        You will automatically become the Project Administrator
                        of the project you create.
                    </p>

                    <div className="flex gap-3">

                        <button
                            type="button"
                            onClick={() => navigate('/projects')}
                            disabled={isSubmitting}
                            className="border border-gray-300 bg-white px-5 py-3 text-sm font-semibold text-gray-600 transition hover:bg-gray-50 disabled:opacity-50"
                        >
                            Cancel
                        </button>

                        <button
                            type="submit"
                            disabled={isSubmitting}
                            className="flex items-center justify-center gap-2 bg-[#0A143A] px-6 py-3 text-sm font-semibold text-white transition hover:bg-[#14275C] disabled:cursor-not-allowed disabled:opacity-60"
                        >
                            {isSubmitting ? (
                                <>
                                    <Loader2 size={17} className="animate-spin" />
                                    Creating project...
                                </>
                            ) : (
                                <>
                                    <Save size={17} />
                                    Create project
                                </>
                            )}
                        </button>

                    </div>
                </div>

            </form>

            <div className="flex items-center gap-2 text-xs text-gray-400">
                <FileText size={14} />
                <span>ICEP Project Management</span>
            </div>

        </div>
    )
}

export default CreateProjectPage