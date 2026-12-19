import {
  createContext,
  useContext,
  useEffect,
  useState,
  type ReactNode,
} from 'react'

import authService, {
  type User,
  type LoginCredentials,
  type RegisterData,
} from '../services/authService'

interface AuthContextType {
  user: User | null
  isAuthenticated: boolean
  isLoading: boolean
  login: (credentials: LoginCredentials) => Promise<void>
  register: (data: RegisterData) => Promise<void>
  logout: () => Promise<void>
}

const AuthContext = createContext<AuthContextType | undefined>(undefined)

interface AuthProviderProps {
  children: ReactNode
}

export function AuthProvider({ children }: AuthProviderProps) {
  const [user, setUser] = useState<User | null>(null)
  const [isLoading, setIsLoading] = useState(true)

  useEffect(() => {
    const initializeAuth = async () => {
      const token = localStorage.getItem('icep_token')

      if (!token) {
        setIsLoading(false)
        return
      }

      try {
        const response = await authService.getCurrentUser()
        setUser(response.user)
      } catch {
        localStorage.removeItem('icep_token')
        localStorage.removeItem('icep_user')
        setUser(null)
      } finally {
        setIsLoading(false)
      }
    }

    initializeAuth()
  }, [])

  const login = async (credentials: LoginCredentials) => {
    const response = await authService.login(credentials)

    localStorage.setItem('icep_token', response.token)
    localStorage.setItem('icep_user', JSON.stringify(response.user))

    setUser(response.user)
  }

  const register = async (data: RegisterData) => {
    const response = await authService.register(data)

    localStorage.setItem('icep_token', response.token)
    localStorage.setItem('icep_user', JSON.stringify(response.user))

    setUser(response.user)
  }

  const logout = async () => {
    try {
      if (localStorage.getItem('icep_token')) {
        await authService.logout()
      }
    } finally {
      localStorage.removeItem('icep_token')
      localStorage.removeItem('icep_user')
      localStorage.removeItem('icep_company_id')
      localStorage.removeItem('icep_project_id')

      setUser(null)
    }
  }

  return (
    <AuthContext.Provider
      value={{
        user,
        isAuthenticated: !!user,
        isLoading,
        login,
        register,
        logout,
      }}
    >
      {children}
    </AuthContext.Provider>
  )
}

export function useAuth() {
  const context = useContext(AuthContext)

  if (!context) {
    throw new Error('useAuth must be used within an AuthProvider')
  }

  return context
}