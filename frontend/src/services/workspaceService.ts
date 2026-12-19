import api from './api'

export interface Company {
    id: string
    name: string
    slug: string
    country_code: string
    currency: string
    timezone: string | null
    status: string
    membership_status: string
}

export interface CreateCompanyData {
    name: string
    legal_name?: string
    registration_number?: string
    country_code: string
    default_currency?: string
    timezone?: string
    contact_email?: string
    phone?: string
    website?: string
}

export interface Project {
    id: string
    company_id: string
    name: string
    code: string
    project_type: string | null
    location: string | null
    status: string
    start_date: string | null
    expected_end_date: string | null
    actual_end_date: string | null
}

export interface CreateProjectData {
    name: string
    code: string
    description?: string
    project_type?: string
    client_name?: string
    location?: string
    country_code?: string
    currency?: string
    status?: string
    start_date?: string
    expected_end_date?: string
}

export interface WorkspaceContextData {
    company: Company | null
    project: Project | null
}

export interface IcepModule {
    key: string
    name: string
    description: string
    scope: 'company' | 'project'
    group: string
    icon: string
    route: string
}

const workspaceService = {
    async getCompanies(): Promise<Company[]> {
        const response = await api.get<{ data: Company[] }>('/companies')

        return response.data.data
    },

    async createCompany(
        data: CreateCompanyData,
        idempotencyKey: string,
    ): Promise<Company> {
        const response = await api.post<{
            message: string
            data: {
                id: string
                name: string
                slug: string
                country_code: string
                default_currency: string
                timezone: string | null
                status: string
                membership_status: string
            }
        }>('/companies', data, {
            headers: {
                'Idempotency-Key': idempotencyKey,
            },
        })

        const company = response.data.data

        return {
            id: company.id,
            name: company.name,
            slug: company.slug,
            country_code: company.country_code,
            currency: company.default_currency,
            timezone: company.timezone,
            status: company.status,
            membership_status: company.membership_status,
        }
    },

    async getProjects(companyId: string): Promise<Project[]> {
        const response = await api.get<{ data: Project[] }>(
            `/companies/${companyId}/projects`,
        )

        return response.data.data
    },

    async createProject(
        companyId: string,
        data: CreateProjectData,
    ): Promise<Project> {
        const response = await api.post<{
            message: string
            data: Project
        }>(
            `/companies/${companyId}/projects`,
            data,
        )

        return response.data.data
    },

    async selectCompany(companyId: string): Promise<WorkspaceContextData> {
        const response = await api.put<{
            data: WorkspaceContextData
        }>('/context/company', {
            company_id: companyId,
        })

        return response.data.data
    },

    async selectProject(
        companyId: string,
        projectId: string,
    ): Promise<WorkspaceContextData> {
        const response = await api.put<{
            data: WorkspaceContextData
        }>('/context/project', {
            company_id: companyId,
            project_id: projectId,
        })

        return response.data.data
    },

    async getContext(): Promise<WorkspaceContextData> {
        const response = await api.get<{
            data: WorkspaceContextData
        }>('/context')

        return response.data.data
    },

    async getModules(): Promise<IcepModule[]> {
        const response = await api.get<{
            data: {
                modules: IcepModule[]
            }
        }>('/modules')

        return response.data.data.modules
    },
}

export default workspaceService