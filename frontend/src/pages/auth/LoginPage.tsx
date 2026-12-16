import { useState, type FormEvent } from 'react'
import { Link, useNavigate } from 'react-router-dom'
import { Eye, EyeOff, HardHat, LockKeyhole, Mail } from 'lucide-react'
import { useAuth } from '../../contexts/AuthContext'

function LoginPage() {
  const navigate = useNavigate()
  const { login } = useAuth()

  const [email, setEmail] = useState('')
  const [password, setPassword] = useState('')
  const [showPassword, setShowPassword] = useState(false)
  const [error, setError] = useState('')
  const [isSubmitting, setIsSubmitting] = useState(false)

  const handleSubmit = async (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault()
    setError('')
    setIsSubmitting(true)

    try {
      await login({ email, password })
      navigate('/', { replace: true })
    } catch {
      setError('Invalid email or password. Please try again.')
    } finally {
      setIsSubmitting(false)
    }
  }

  return (
    <div className="grid min-h-screen bg-white lg:grid-cols-2">

      {/* Branding section */}
      <section className="relative hidden flex-col justify-between overflow-hidden bg-[#1F2E4A] p-12 text-white lg:flex xl:p-16">

        <div className="relative z-10 flex items-center gap-3">
          <div className="flex h-11 w-11 items-center justify-center bg-[#FFDD00] text-[#1F2E4A]">
            <HardHat size={27} />
          </div>

          <div>
            <h1 className="text-2xl font-bold tracking-wide">ICEP</h1>
            <p className="text-xs text-slate-300">
              Construction Engineering Platform
            </p>
          </div>
        </div>

        <div className="relative z-10 max-w-xl">
          <div className="mb-6 h-1 w-16 bg-[#FFDD00]" />

          <h2 className="text-4xl font-bold leading-tight xl:text-5xl">
            Build smarter.
            <br />
            Manage better.
            <br />
            Deliver with confidence.
          </h2>

          <p className="mt-6 max-w-md text-base leading-7 text-slate-300">
            A connected platform for managing construction projects,
            engineering workflows, teams and project information.
          </p>

          <div className="mt-10 grid grid-cols-2 gap-4">
            <div className="border border-white/15 bg-white/5 p-4">
              <p className="text-2xl font-bold text-[#FFDD00]">01</p>
              <p className="mt-1 text-sm text-slate-300">
                Project Management
              </p>
            </div>

            <div className="border border-white/15 bg-white/5 p-4">
              <p className="text-2xl font-bold text-[#26C6DA]">02</p>
              <p className="mt-1 text-sm text-slate-300">
                Engineering Collaboration
              </p>
            </div>
          </div>
        </div>

        <p className="relative z-10 text-xs text-slate-400">
          ICEP - Integrated Construction Engineering Platform
        </p>

        <div className="pointer-events-none absolute -bottom-32 -right-32 h-96 w-96 border border-white/10" />
        <div className="pointer-events-none absolute -bottom-20 -right-20 h-72 w-72 border border-white/10" />
      </section>

      {/* Login form */}
      <section className="flex items-center justify-center px-6 py-12 sm:px-12">

        <div className="w-full max-w-md">

          <div className="mb-10 lg:hidden">
            <div className="flex items-center gap-3">
              <div className="flex h-10 w-10 items-center justify-center bg-[#FFDD00] text-[#1F2E4A]">
                <HardHat size={25} />
              </div>

              <h1 className="text-xl font-bold text-[#1F2E4A]">
                ICEP
              </h1>
            </div>
          </div>

          <div className="mb-8">
            <p className="mb-3 text-sm font-semibold uppercase tracking-wider text-[#26C6DA]">
              Welcome back
            </p>

            <h2 className="text-3xl font-bold text-[#1F2E4A]">
              Sign in to your account
            </h2>

            <p className="mt-3 text-sm text-gray-500">
              Enter your credentials to access your workspace.
            </p>
          </div>

          {error && (
            <div
              role="alert"
              className="mb-6 border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700"
            >
              {error}
            </div>
          )}

          <form onSubmit={handleSubmit} className="space-y-5">

            <div>
              <label
                htmlFor="email"
                className="mb-2 block text-sm font-semibold text-[#343A40]"
              >
                Email address
              </label>

              <div className="flex items-center border border-gray-300 px-3 focus-within:border-[#1F2E4A]">
                <Mail size={18} className="text-gray-400" />

                <input
                  id="email"
                  type="email"
                  required
                  autoComplete="email"
                  value={email}
                  onChange={(event) => setEmail(event.target.value)}
                  placeholder="name@company.com"
                  className="w-full px-3 py-3 text-sm outline-none placeholder:text-gray-400"
                />
              </div>
            </div>

            <div>
              <div className="mb-2 flex items-center justify-between">
                <label
                  htmlFor="password"
                  className="text-sm font-semibold text-[#343A40]"
                >
                  Password
                </label>
              </div>

              <div className="flex items-center border border-gray-300 px-3 focus-within:border-[#1F2E4A]">
                <LockKeyhole size={18} className="text-gray-400" />

                <input
                  id="password"
                  type={showPassword ? 'text' : 'password'}
                  required
                  autoComplete="current-password"
                  value={password}
                  onChange={(event) => setPassword(event.target.value)}
                  placeholder="Enter your password"
                  className="w-full px-3 py-3 text-sm outline-none placeholder:text-gray-400"
                />

                <button
                  type="button"
                  onClick={() => setShowPassword(!showPassword)}
                  aria-label={showPassword ? 'Hide password' : 'Show password'}
                  className="text-gray-400 hover:text-[#1F2E4A]"
                >
                  {showPassword ? <EyeOff size={18} /> : <Eye size={18} />}
                </button>
              </div>
            </div>

            <button
              type="submit"
              disabled={isSubmitting}
              className="w-full bg-[#1F2E4A] px-4 py-3.5 text-sm font-semibold text-white transition hover:bg-[#293e62] disabled:cursor-not-allowed disabled:opacity-60"
            >
              {isSubmitting ? 'Signing in...' : 'Sign in'}
            </button>

          </form>

          <div className="mt-8 border-t border-gray-200 pt-6 text-center">
            <p className="text-sm text-gray-500">
              Don't have an account?{' '}
              <Link
                to="/register"
                className="font-semibold text-[#1F2E4A] hover:text-[#26C6DA]"
              >
                Create an account
              </Link>
            </p>
          </div>

          <p className="mt-10 text-center text-xs text-gray-400">
            © 2026 ICEP. All rights reserved.
          </p>

        </div>
      </section>
    </div>
  )
}

export default LoginPage