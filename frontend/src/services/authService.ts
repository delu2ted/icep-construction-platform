import api from './api'

export interface User {
  id: string
  name: string
  profession: string | null
  profession_other?: string | null
  email: string
}

export interface AuthResponse {
  message: string
  user: User
  token: string
  token_type: string
}

export interface LoginCredentials {
  email: string
  password: string
}

export interface RegisterData {
  name: string
  profession: string
  profession_other?: string
  email: string
  password: string
  password_confirmation: string
}

const authService = {
  async login(credentials: LoginCredentials): Promise<AuthResponse> {
    const response = await api.post<AuthResponse>(
      '/auth/login',
      credentials,
    )

    return response.data
  },

  async register(data: RegisterData): Promise<AuthResponse> {
    const response = await api.post<AuthResponse>(
      '/auth/register',
      data,
    )

    return response.data
  },

  async getCurrentUser(): Promise<{ user: User }> {
    const response = await api.get<{ user: User }>('/auth/me')

    return response.data
  },

  async logout(): Promise<void> {
    await api.post('/auth/logout')
  },
}

export default authService