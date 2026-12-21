import { useState, type FormEvent } from 'react'
import { Link, useNavigate } from 'react-router-dom'
import {
    Eye,
    EyeOff,
    HardHat,
    LockKeyhole,
    Mail,
    User,
    BriefcaseBusiness,
} from 'lucide-react'
import axios from 'axios'

import { useAuth } from '../../contexts/AuthContext'

const professions = [
    'Civil Engineer',
    'Structural Engineer',
    'Mechanical Engineer',
    'Electrical Engineer',
    'Architect',
    'Architectural Technician',
    'Construction Project Manager',
    'Site Engineer',
    'Construction Supervisor',
    'Quantity Surveyor',
    'Procurement Officer',
    'Finance Officer',
    'Health and Safety Officer',
    'Land Surveyor',
    'Contractor',
    'Construction Company Representative',
    'Client',
    'Guest',
    'Other',
]

function RegisterPage() {
    const navigate = useNavigate()
    const { register } = useAuth()

    const [name, setName] = useState('')
    const [profession, setProfession] = useState('')
    const [professionOther, setProfessionOther] = useState('')
    const [email, setEmail] = useState('')
    const [password, setPassword] = useState('')
    const [passwordConfirmation, setPasswordConfirmation] = useState('')

    const [showPassword, setShowPassword] = useState(false)
    const [showConfirmation, setShowConfirmation] = useState(false)

    const [error, setError] = useState('')
    const [isSubmitting, setIsSubmitting] = useState(false)

    const handleSubmit = async (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault()

        setError('')
        setIsSubmitting(true)

        if (password !== passwordConfirmation) {
            setError('Your passwords do not match.')
            setIsSubmitting(false)
            return
        }

        if (profession === 'Other' && !professionOther.trim()) {
            setError('Please specify your profession.')
            setIsSubmitting(false)
            return
        }

        try {
            await register({
                name,
                profession,
                profession_other: profession === 'Other'
                    ? professionOther.trim()
                    : '',
                email,
                password,
                password_confirmation: passwordConfirmation,
            })

            navigate('/dashboard', { replace: true })
        } catch (err) {
            if (axios.isAxiosError(err)) {
                const errors = err.response?.data?.errors

                if (errors) {
                    const firstError = Object.values(errors).flat()[0]
                    setError(String(firstError))
                } else {
                    setError(
                        err.response?.data?.message ??
                        'Registration failed. Please try again.',
                    )
                }
            } else {
                setError('An unexpected error occurred. Please try again.')
            }
        } finally {
            setIsSubmitting(false)
        }
    }

    return (
        <div className="grid min-h-screen bg-white lg:grid-cols-2">

            {/* Branding section */}
            <section className="relative hidden flex-col justify-between overflow-hidden bg-[#0A143A] p-12 text-white lg:flex xl:p-16">

                <div className="relative z-10 flex items-center gap-3">
                    <div className="flex h-11 w-11 items-center justify-center bg-[#FFDD00] text-[#0A143A]">
                        <HardHat size={27} />
                    </div>

                    <div>
                        <h1 className="text-2xl font-bold tracking-wide">
                            ICEP
                        </h1>

                        <p className="text-xs text-slate-300">
                            Construction Engineering Platform
                        </p>
                    </div>
                </div>

                <div className="relative z-10 max-w-xl">
                    <div className="mb-6 h-1 w-16 bg-[#FFDD00]" />

                    <h2 className="text-4xl font-bold leading-tight xl:text-5xl">
                        One platform.
                        <br />
                        Connected teams.
                        <br />
                        Better projects.
                    </h2>

                    <p className="mt-6 max-w-md text-base leading-7 text-slate-300">
                        Bring construction management, engineering,
                        project information and collaboration together
                        in one connected workspace.
                    </p>

                    <div className="mt-10 grid grid-cols-2 gap-4">
                        <div className="border border-white/15 bg-white/5 p-4">
                            <p className="text-2xl font-bold text-[#FFDD00]">
                                01
                            </p>
                            <p className="mt-1 text-sm text-slate-300">
                                Project Management
                            </p>
                        </div>

                        <div className="border border-white/15 bg-white/5 p-4">
                            <p className="text-2xl font-bold text-[#26C6DA]">
                                02
                            </p>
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

            {/* Registration form */}
            <section className="flex items-center justify-center px-6 py-12 sm:px-12">

                <div className="w-full max-w-md">

                    {/* Mobile branding */}
                    <div className="mb-10 lg:hidden">
                        <div className="flex items-center gap-3">
                            <div className="flex h-10 w-10 items-center justify-center bg-[#FFDD00] text-[#0A143A]">
                                <HardHat size={25} />
                            </div>

                            <h1 className="text-xl font-bold text-[#0A143A]">
                                ICEP
                            </h1>
                        </div>
                    </div>

                    <div className="mb-8">
                        <p className="mb-3 text-sm font-semibold uppercase tracking-wider text-[#26C6DA]">
                            Get started
                        </p>

                        <h2 className="text-3xl font-bold text-[#0A143A]">
                            Create your account
                        </h2>

                        <p className="mt-3 text-sm text-gray-500">
                            Join ICEP and connect with your construction projects.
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

                        {/* Full name */}
                        <div>
                            <label
                                htmlFor="name"
                                className="mb-2 block text-sm font-semibold text-[#343A40]"
                            >
                                Full name
                            </label>

                            <div className="flex items-center border border-gray-300 px-3 focus-within:border-[#0A143A]">
                                <User size={18} className="text-gray-400" />

                                <input
                                    id="name"
                                    type="text"
                                    required
                                    maxLength={255}
                                    autoComplete="name"
                                    value={name}
                                    onChange={(event) => setName(event.target.value)}
                                    placeholder="Enter your full name"
                                    className="w-full px-3 py-3 text-sm outline-none placeholder:text-gray-400"
                                />
                            </div>
                        </div>

                        {/* Profession */}
                        <div>
                            <label
                                htmlFor="profession"
                                className="mb-2 block text-sm font-semibold text-[#343A40]"
                            >
                                Profession / Area of interest
                            </label>

                            <div className="flex items-center border border-gray-300 px-3 focus-within:border-[#0A143A]">
                                <BriefcaseBusiness size={18} className="shrink-0 text-gray-400" />

                                <select
                                    id="profession"
                                    required
                                    value={profession}
                                    onChange={(event) => {
                                        setProfession(event.target.value)
                                        setProfessionOther('')
                                    }}
                                    className="w-full bg-white px-3 py-3 text-sm text-gray-700 outline-none"
                                >
                                    <option value="" disabled>
                                        Select your profession
                                    </option>

                                    {professions.map((item) => (
                                        <option key={item} value={item}>
                                            {item}
                                        </option>
                                    ))}
                                </select>
                            </div>

                            <p className="mt-2 text-xs text-gray-500">
                                Select the option that best describes your professional background or relationship with construction projects.
                            </p>
                        </div>

                        {/* Other profession */}
                        {profession === 'Other' && (
                            <div>
                                <label
                                    htmlFor="profession_other"
                                    className="mb-2 block text-sm font-semibold text-[#343A40]"
                                >
                                    Specify your profession
                                </label>

                                <input
                                    id="profession_other"
                                    type="text"
                                    required
                                    maxLength={150}
                                    value={professionOther}
                                    onChange={(event) => setProfessionOther(event.target.value)}
                                    placeholder="Enter your profession"
                                    className="w-full border border-gray-300 px-3 py-3 text-sm outline-none focus:border-[#0A143A]"
                                />
                            </div>
                        )}

                        {/* Email */}
                        <div>
                            <label
                                htmlFor="email"
                                className="mb-2 block text-sm font-semibold text-[#343A40]"
                            >
                                Email address
                            </label>

                            <div className="flex items-center border border-gray-300 px-3 focus-within:border-[#0A143A]">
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

                        {/* Password */}
                        <div>
                            <label
                                htmlFor="password"
                                className="mb-2 block text-sm font-semibold text-[#343A40]"
                            >
                                Password
                            </label>

                            <div className="flex items-center border border-gray-300 px-3 focus-within:border-[#0A143A]">
                                <LockKeyhole size={18} className="text-gray-400" />

                                <input
                                    id="password"
                                    type={showPassword ? 'text' : 'password'}
                                    required
                                    minLength={8}
                                    autoComplete="new-password"
                                    value={password}
                                    onChange={(event) => setPassword(event.target.value)}
                                    placeholder="Minimum 8 characters"
                                    className="w-full px-3 py-3 text-sm outline-none placeholder:text-gray-400"
                                />

                                <button
                                    type="button"
                                    onClick={() => setShowPassword(!showPassword)}
                                    aria-label={showPassword ? 'Hide password' : 'Show password'}
                                    className="text-gray-400 hover:text-[#0A143A]"
                                >
                                    {showPassword
                                        ? <EyeOff size={18} />
                                        : <Eye size={18} />
                                    }
                                </button>
                            </div>
                        </div>

                        {/* Confirm password */}
                        <div>
                            <label
                                htmlFor="password_confirmation"
                                className="mb-2 block text-sm font-semibold text-[#343A40]"
                            >
                                Confirm password
                            </label>

                            <div className="flex items-center border border-gray-300 px-3 focus-within:border-[#0A143A]">
                                <LockKeyhole size={18} className="text-gray-400" />

                                <input
                                    id="password_confirmation"
                                    type={showConfirmation ? 'text' : 'password'}
                                    required
                                    autoComplete="new-password"
                                    value={passwordConfirmation}
                                    onChange={(event) => setPasswordConfirmation(event.target.value)}
                                    placeholder="Re-enter your password"
                                    className="w-full px-3 py-3 text-sm outline-none placeholder:text-gray-400"
                                />

                                <button
                                    type="button"
                                    onClick={() => setShowConfirmation(!showConfirmation)}
                                    aria-label={showConfirmation ? 'Hide password' : 'Show password'}
                                    className="text-gray-400 hover:text-[#0A143A]"
                                >
                                    {showConfirmation
                                        ? <EyeOff size={18} />
                                        : <Eye size={18} />
                                    }
                                </button>
                            </div>
                        </div>

                        {/* Submit */}
                        <button
                            type="submit"
                            disabled={isSubmitting}
                            className="w-full bg-[#0A143A] px-4 py-3.5 text-sm font-semibold text-white transition hover:bg-[#14275C] disabled:cursor-not-allowed disabled:opacity-60"
                        >
                            {isSubmitting
                                ? 'Creating account...'
                                : 'Create account'
                            }
                        </button>

                    </form>

                    {/* Login link */}
                    <div className="mt-8 border-t border-gray-200 pt-6 text-center">
                        <p className="text-sm text-gray-500">
                            Already have an account?{' '}
                            <Link
                                to="/login"
                                className="font-semibold text-[#0A143A] hover:text-[#26C6DA]"
                            >
                                Sign in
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

export default RegisterPage