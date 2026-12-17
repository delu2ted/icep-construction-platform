import axios from 'axios'

const api = axios.create({
    baseURL: import.meta.env.VITE_API_BASE_URL,
    headers: {
        Accept: 'application/json',
        'Content-Type': 'application/json',
    },
})

// Attach authentication and workspace context to requests.
api.interceptors.request.use((config) => {
    const token = localStorage.getItem('icep_token')
    const companyId = localStorage.getItem('icep_company_id')
    const projectId = localStorage.getItem('icep_project_id')

    if (token) {
        config.headers.Authorization = `Bearer ${token}`
    }

    if (companyId) {
        config.headers['X-ICEP-Company-ID'] = companyId
    }

    if (projectId) {
        config.headers['X-ICEP-Project-ID'] = projectId
    }

    return config
})

// Handle expired or invalid authentication tokens.
api.interceptors.response.use(
    (response) => response,
    (error) => {
        if (error.response?.status === 401) {
            localStorage.removeItem('icep_token')
            localStorage.removeItem('icep_user')
            localStorage.removeItem('icep_company_id')
            localStorage.removeItem('icep_project_id')
        }

        return Promise.reject(error)
    },
)

export default api