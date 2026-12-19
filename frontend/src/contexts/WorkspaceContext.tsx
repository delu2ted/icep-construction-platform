import {
    createContext,
    useContext,
    useEffect,
    useState,
    type ReactNode,
} from 'react'

import { useAuth } from './AuthContext'

import workspaceService, {
    type Company,
    type Project,
    type IcepModule,
    type CreateCompanyData,
    type CreateProjectData,
} from '../services/workspaceService'

interface WorkspaceContextType {
    companies: Company[]
    projects: Project[]
    modules: IcepModule[]
    selectedCompany: Company | null
    selectedProject: Project | null
    isLoading: boolean
    error: string | null
    selectCompany: (companyId: string) => Promise<void>
    selectProject: (projectId: string) => Promise<void>
    createCompany: (data: CreateCompanyData, idempotencyKey: string,) => Promise<Company>
    createProject: (data: CreateProjectData) => Promise<Project>
    refreshModules: () => Promise<void>
}

const WorkspaceContext = createContext<WorkspaceContextType | undefined>(
    undefined,
)

interface WorkspaceProviderProps {
    children: ReactNode
}

export function WorkspaceProvider({ children }: WorkspaceProviderProps) {
    const { isAuthenticated } = useAuth()

    const [companies, setCompanies] = useState<Company[]>([])
    const [projects, setProjects] = useState<Project[]>([])
    const [modules, setModules] = useState<IcepModule[]>([])

    const [selectedCompany, setSelectedCompany] = useState<Company | null>(null)

    const createCompany = async (data: CreateCompanyData, idempotencyKey: string,) => {
        // Create the company on the backend.
        const company = await workspaceService.createCompany(data, idempotencyKey,)

        // Immediately establish the new company as the selected company.
        localStorage.setItem('icep_company_id', company.id)
        localStorage.removeItem('icep_project_id')

        setSelectedCompany(company)
        setSelectedProject(null)
        setProjects([])
        setModules([])

        // Update the local company list.
        setCompanies((previousCompanies) => {
            const alreadyExists = previousCompanies.some(
                (item) => item.id === company.id,
            )

            return alreadyExists
                ? previousCompanies
                : [...previousCompanies, company]
        })

        // Refresh the company list without treating failure as creation failure.
        try {
            const updatedCompanies = await workspaceService.getCompanies()
            setCompanies(updatedCompanies)

            const createdCompany = updatedCompanies.find(
                (item) => item.id === company.id,
            )

            if (createdCompany) {
                setSelectedCompany(createdCompany)
            }
        } catch {
            // Keep the successfully created company in the local state.
        }

        // Load the newly created company's workspace context.
        try {
            await workspaceService.selectCompany(company.id)

            const companyProjects = await workspaceService.getProjects(company.id)
            setProjects(companyProjects)

            await refreshModules()

            setError(null)
        } catch {
            // Do not undo successful company creation.
            // The selected company remains available for a subsequent retry.
            setError('Company created, but some workspace information could not be loaded. Please refresh the page.')
        }

        return company
    }
    const [selectedProject, setSelectedProject] = useState<Project | null>(null)

    const [isLoading, setIsLoading] = useState(true)
    const [error, setError] = useState<string | null>(null)

    const refreshModules = async () => {
        if (!localStorage.getItem('icep_company_id')) {
            setModules([])
            return
        }

        try {
            const availableModules = await workspaceService.getModules()
            setModules(availableModules)
        } catch {
            setModules([])
            throw new Error('Unable to load available modules.')
        }
    }

    const selectCompany = async (companyId: string) => {
        // Fetch companies if the local state has not loaded yet
        const availableCompanies = companies.length > 0
            ? companies
            : await workspaceService.getCompanies()

        if (companies.length === 0) {
            setCompanies(availableCompanies)
        }

        const company = availableCompanies.find(
            (item) => item.id === companyId,
        )

        if (!company) {
            throw new Error('The selected company is unavailable.')
        }

        localStorage.setItem('icep_company_id', companyId)
        localStorage.removeItem('icep_project_id')

        setSelectedCompany(company)
        setSelectedProject(null)
        setProjects([])
        setModules([])

        try {
            await workspaceService.selectCompany(companyId)

            const companyProjects = await workspaceService.getProjects(companyId)

            setProjects(companyProjects)

            await refreshModules()
        } catch (err) {
            localStorage.removeItem('icep_company_id')
            localStorage.removeItem('icep_project_id')

            setSelectedCompany(null)
            setSelectedProject(null)
            setProjects([])
            setModules([])

            throw err
        }
    }

    const selectProject = async (projectId: string) => {
        if (!selectedCompany) {
            throw new Error('Select a company first.')
        }

        const project = projects.find((item) => item.id === projectId)

        if (!project) {
            throw new Error('The selected project is unavailable.')
        }

        localStorage.setItem('icep_project_id', projectId)
        setSelectedProject(project)
        setModules([])

        try {
            await workspaceService.selectProject(
                selectedCompany.id,
                projectId,
            )

            await refreshModules()
        } catch (err) {
            localStorage.removeItem('icep_project_id')
            setSelectedProject(null)
            setModules([])

            throw err
        }
    }

    const createProject = async (data: CreateProjectData): Promise<Project> => {
        if (!selectedCompany) {
            throw new Error('Select a company before creating a project.')
        }

        const project = await workspaceService.createProject(
            selectedCompany.id,
            data,
        )

        setProjects((previousProjects) => [
            ...previousProjects,
            project,
        ])

        try {
            await workspaceService.selectProject(
                selectedCompany.id,
                project.id,
            )

            localStorage.setItem('icep_project_id', project.id)
            setSelectedProject(project)

            await refreshModules()
        } catch (err) {
            // The project was created successfully.
            // Keep it in the projects list even if context selection fails.
            console.error('Project created, but context selection failed:', err)
        }

        return project
    }

    useEffect(() => {
        const initializeWorkspace = async () => {
            if (!isAuthenticated) {
                setCompanies([])
                setProjects([])
                setModules([])
                setSelectedCompany(null)
                setSelectedProject(null)
                setIsLoading(false)
                return
            }

            setIsLoading(true)
            setError(null)

            try {
                const userCompanies = await workspaceService.getCompanies()
                setCompanies(userCompanies)

                const storedCompanyId = localStorage.getItem('icep_company_id')
                const storedProjectId = localStorage.getItem('icep_project_id')

                if (storedCompanyId) {
                    const company = userCompanies.find(
                        (item) => item.id === storedCompanyId,
                    )

                    if (company) {
                        const context = await workspaceService.getContext()

                        if (context.company) {
                            setSelectedCompany(company)

                            const companyProjects =
                                await workspaceService.getProjects(company.id)

                            setProjects(companyProjects)

                            if (storedProjectId) {
                                const project = companyProjects.find(
                                    (item) => item.id === storedProjectId,
                                )

                                if (project && context.project) {
                                    setSelectedProject(project)
                                } else {
                                    localStorage.removeItem('icep_project_id')
                                }
                            }

                            await refreshModules()
                        } else {
                            localStorage.removeItem('icep_company_id')
                            localStorage.removeItem('icep_project_id')
                        }
                    } else {
                        localStorage.removeItem('icep_company_id')
                        localStorage.removeItem('icep_project_id')
                    }
                }

                if (!localStorage.getItem('icep_company_id') && userCompanies.length > 0) {
                    await selectCompany(userCompanies[0].id)
                }
            } catch (err) {
                console.error('Workspace initialization failed:', err)
                setError('Unable to initialize your workspace.')
            } finally {
                setIsLoading(false)
            }
        }

        initializeWorkspace()
    }, [isAuthenticated])

    return (
        <WorkspaceContext.Provider
            value={{
                companies,
                projects,
                modules,
                selectedCompany,
                selectedProject,
                isLoading,
                error,
                selectCompany,
                selectProject,
                createCompany,
                createProject,
                refreshModules,
            }}
        >
            {children}
        </WorkspaceContext.Provider>
    )
}

export function useWorkspace() {
    const context = useContext(WorkspaceContext)

    if (!context) {
        throw new Error('useWorkspace must be used within a WorkspaceProvider')
    }

    return context
}