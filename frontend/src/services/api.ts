import axios from 'axios'

const api = axios.create({
    baseURL: import.meta.env.VITE_API_BASE_URL,
    headers: {
        Accept: 'application/json',
        'Content-Type': 'application/json',
    },
})

// Attach the authentication token to requests.
api.interceptors.request.use((config) => {
    const token = localStorage.getItem('icep_token')

    if (token) {
        config.headers.Authorization = `Bearer ${token}`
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
        }

        return Promise.reject(error)
    },
)

export default api