import { useRef, useState, type FormEvent } from 'react'
import type { CreateCompanyData } from '../../services/workspaceService'
import { useNavigate } from 'react-router-dom'
import {
    Building2,
    MapPin,
    Phone,
    Mail,
    Globe,
    ArrowRight,
    HardHat,
    Loader2,
} from 'lucide-react'
import axios from 'axios'

import { useWorkspace } from '../../contexts/WorkspaceContext'

const countries = [
    { name: 'Rwanda', code: 'RW', currency: 'RWF', timezone: 'Africa/Kigali' },
    { name: 'Uganda', code: 'UG', currency: 'UGX', timezone: 'Africa/Kampala' },
    { name: 'Kenya', code: 'KE', currency: 'KES', timezone: 'Africa/Nairobi' },
    { name: 'Tanzania', code: 'TZ', currency: 'TZS', timezone: 'Africa/Dar_es_Salaam' },
    { name: 'Burundi', code: 'BI', currency: 'BIF', timezone: 'Africa/Bujumbura' },
    { name: 'South Sudan', code: 'SS', currency: 'SSP', timezone: 'Africa/Juba' },
    { name: 'Nigeria', code: 'NG', currency: 'NGN', timezone: 'Africa/Lagos' },
    { name: 'South Africa', code: 'ZA', currency: 'ZAR', timezone: 'Africa/Johannesburg' },
    { name: 'United States', code: 'US', currency: 'USD', timezone: 'America/New_York' },
    { name: 'United Kingdom', code: 'GB', currency: 'GBP', timezone: 'Europe/London' },
]

const IDEMPOTENCY_STORAGE_KEY = 'icep_company_creation'

function getCompanyCreationKey(data: CreateCompanyData): string {
    const fingerprint = JSON.stringify(data)

    const storedValue = sessionStorage.getItem(IDEMPOTENCY_STORAGE_KEY)

    if (storedValue) {
        try {
            const stored = JSON.parse(storedValue) as {
                fingerprint: string
                key: string
            }

            if (stored.fingerprint === fingerprint) {
                return stored.key
            }
        } catch {
            sessionStorage.removeItem(IDEMPOTENCY_STORAGE_KEY)
        }
    }

    const key = crypto.randomUUID()

    sessionStorage.setItem(
        IDEMPOTENCY_STORAGE_KEY,
        JSON.stringify({ fingerprint, key }),
    )

    return key
}


function CompanyOnboardingPage() {
    const navigate = useNavigate()
    const { createCompany } = useWorkspace()

    const [name, setName] = useState('')
    const [legalName, setLegalName] = useState('')
    const [registrationNumber, setRegistrationNumber] = useState('')
    const [countryCode, setCountryCode] = useState('RW')
    const [currency, setCurrency] = useState('RWF')
    const [timezone, setTimezone] = useState('Africa/Kigali')
    const [contactEmail, setContactEmail] = useState('')
    const [phone, setPhone] = useState('')
    const [website, setWebsite] = useState('')

    const [error, setError] = useState('')
    const [isSubmitting, setIsSubmitting] = useState(false)
    const submissionLock = useRef(false)

    const handleCountryChange = (code: string) => {
        const country = countries.find((item) => item.code === code)

        if (!country) return

        setCountryCode(country.code)
        setCurrency(country.currency)
        setTimezone(country.timezone)
    }

    const handleSubmit = async (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault()

        if (submissionLock.current) {
            return
        }

        submissionLock.current = true
        setError('')
        setIsSubmitting(true)

        const companyData: CreateCompanyData = {
            name: name.trim(),
            legal_name: legalName.trim() || undefined,
            registration_number: registrationNumber.trim() || undefined,
            country_code: countryCode,
            default_currency: currency,
            timezone,
            contact_email: contactEmail.trim() || undefined,
            phone: phone.trim() || undefined,
            website: website.trim() || undefined,
        }

        try {
            const idempotencyKey = getCompanyCreationKey(companyData)

            await createCompany(companyData, idempotencyKey)

            sessionStorage.removeItem(IDEMPOTENCY_STORAGE_KEY)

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
                        'Unable to create your company. Please try again.',
                    )
                }
            } else if (err instanceof Error) {
                setError(err.message)
            } else {
                setError('An unexpected error occurred.')
            }
        } finally {
            submissionLock.current = false
            setIsSubmitting(false)
        }
    }

    const inputClass =
        'w-full border border-gray-300 bg-white px-3 py-3 text-sm outline-none transition focus:border-[#0A143A]'

    const labelClass =
        'mb-2 block text-sm font-semibold text-[#343A40]'

    return (
        <div className="min-h-screen bg-[#F8F9FA]">

            {/* Header */}
            <header className="border-b border-gray-200 bg-white">
                <div className="mx-auto flex max-w-6xl items-center gap-3 px-6 py-5">
                    <div className="flex h-10 w-10 items-center justify-center bg-[#FFDD00] text-[#0A143A]">
                        <HardHat size={25} />
                    </div>

                    <div>
                        <h1 className="text-xl font-bold tracking-wide text-[#0A143A]">
                            ICEP
                        </h1>
                        <p className="text-xs text-gray-500">
                            Construction Engineering Platform
                        </p>
                    </div>
                </div>
            </header>

            {/* Main content */}
            <main className="mx-auto max-w-4xl px-6 py-10 lg:py-14">

                {/* Progress */}
                <div className="mb-8 flex items-center gap-3">
                    <div className="flex h-9 w-9 items-center justify-center bg-[#0A143A] text-sm font-bold text-white">
                        1
                    </div>

                    <div>
                        <p className="text-xs font-semibold uppercase tracking-wider text-[#26C6DA]">
                            Workspace setup
                        </p>
                        <p className="text-sm font-semibold text-[#0A143A]">
                            Company information
                        </p>
                    </div>

                    <div className="ml-auto text-xs text-gray-400">
                        Step 1 of 2
                    </div>
                </div>

                {/* Title */}
                <div className="mb-8">
                    <h2 className="text-3xl font-bold text-[#0A143A]">
                        Set up your company
                    </h2>

                    <p className="mt-3 max-w-2xl text-sm leading-6 text-gray-500">
                        Tell us about your construction business or organisation.
                        This information will establish your ICEP company workspace.
                    </p>
                </div>

                {/* Error */}
                {error && (
                    <div
                        role="alert"
                        className="mb-6 border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700"
                    >
                        {error}
                    </div>
                )}

                <form onSubmit={handleSubmit} className="space-y-6">

                    {/* Company information */}
                    <section className="border border-gray-200 bg-white">

                        <div className="flex items-center gap-3 border-b border-gray-200 px-6 py-5">
                            <Building2 className="text-[#26C6DA]" size={21} />

                            <div>
                                <h3 className="font-semibold text-[#0A143A]">
                                    Company information
                                </h3>
                                <p className="text-xs text-gray-500">
                                    Basic details about your organisation.
                                </p>
                            </div>
                        </div>

                        <div className="grid gap-5 p-6 md:grid-cols-2">

                            <div className="md:col-span-2">
                                <label htmlFor="company_name" className={labelClass}>
                                    Company name <span className="text-red-500">*</span>
                                </label>

                                <input
                                    id="company_name"
                                    type="text"
                                    required
                                    maxLength={255}
                                    value={name}
                                    onChange={(event) => setName(event.target.value)}
                                    placeholder="e.g. ABC Construction Ltd"
                                    className={inputClass}
                                />
                            </div>

                            <div>
                                <label htmlFor="legal_name" className={labelClass}>
                                    Legal name
                                </label>

                                <input
                                    id="legal_name"
                                    type="text"
                                    maxLength={255}
                                    value={legalName}
                                    onChange={(event) => setLegalName(event.target.value)}
                                    placeholder="Registered legal name"
                                    className={inputClass}
                                />
                            </div>

                            <div>
                                <label htmlFor="registration_number" className={labelClass}>
                                    Registration number
                                </label>

                                <input
                                    id="registration_number"
                                    type="text"
                                    maxLength={255}
                                    value={registrationNumber}
                                    onChange={(event) => setRegistrationNumber(event.target.value)}
                                    placeholder="Business registration number"
                                    className={inputClass}
                                />
                            </div>

                        </div>
                    </section>

                    {/* Location and regional settings */}
                    <section className="border border-gray-200 bg-white">

                        <div className="flex items-center gap-3 border-b border-gray-200 px-6 py-5">
                            <MapPin className="text-[#26C6DA]" size={21} />

                            <div>
                                <h3 className="font-semibold text-[#0A143A]">
                                    Location and regional settings
                                </h3>
                                <p className="text-xs text-gray-500">
                                    Configure your company's operating region.
                                </p>
                            </div>
                        </div>

                        <div className="grid gap-5 p-6 md:grid-cols-2">

                            <div>
                                <label htmlFor="country" className={labelClass}>
                                    Country <span className="text-red-500">*</span>
                                </label>

                                <select
                                    id="country"
                                    required
                                    value={countryCode}
                                    onChange={(event) => handleCountryChange(event.target.value)}
                                    className={inputClass}
                                >
                                    {countries.map((country) => (
                                        <option key={country.code} value={country.code}>
                                            {country.name}
                                        </option>
                                    ))}
                                </select>
                            </div>

                            <div>
                                <label htmlFor="currency" className={labelClass}>
                                    Default currency
                                </label>

                                <input
                                    id="currency"
                                    type="text"
                                    required
                                    maxLength={3}
                                    minLength={3}
                                    value={currency}
                                    onChange={(event) => setCurrency(event.target.value.toUpperCase())}
                                    className={inputClass}
                                />

                                <p className="mt-1 text-xs text-gray-400">
                                    Three-letter currency code, e.g. RWF.
                                </p>
                            </div>

                            <div className="md:col-span-2">
                                <label htmlFor="timezone" className={labelClass}>
                                    Timezone
                                </label>

                                <input
                                    id="timezone"
                                    type="text"
                                    required
                                    value={timezone}
                                    onChange={(event) => setTimezone(event.target.value)}
                                    className={inputClass}
                                />

                                <p className="mt-1 text-xs text-gray-400">
                                    Example: Africa/Kigali
                                </p>
                            </div>

                        </div>
                    </section>

                    {/* Contact information */}
                    <section className="border border-gray-200 bg-white">

                        <div className="flex items-center gap-3 border-b border-gray-200 px-6 py-5">
                            <Mail className="text-[#26C6DA]" size={21} />

                            <div>
                                <h3 className="font-semibold text-[#0A143A]">
                                    Contact information
                                </h3>
                                <p className="text-xs text-gray-500">
                                    How people can contact your organisation.
                                </p>
                            </div>
                        </div>

                        <div className="grid gap-5 p-6 md:grid-cols-2">

                            <div>
                                <label htmlFor="contact_email" className={labelClass}>
                                    Company email
                                </label>

                                <input
                                    id="contact_email"
                                    type="email"
                                    value={contactEmail}
                                    onChange={(event) => setContactEmail(event.target.value)}
                                    placeholder="info@company.com"
                                    className={inputClass}
                                />
                            </div>

                            <div>
                                <label htmlFor="phone" className={labelClass}>
                                    Phone number
                                </label>

                                <div className="flex items-center border border-gray-300 px-3 focus-within:border-[#0A143A]">
                                    <Phone size={17} className="text-gray-400" />

                                    <input
                                        id="phone"
                                        type="tel"
                                        maxLength={30}
                                        value={phone}
                                        onChange={(event) => setPhone(event.target.value)}
                                        placeholder="+250 ..."
                                        className="w-full px-3 py-3 text-sm outline-none"
                                    />
                                </div>
                            </div>

                            <div className="md:col-span-2">
                                <label htmlFor="website" className={labelClass}>
                                    Website
                                </label>

                                <div className="flex items-center border border-gray-300 px-3 focus-within:border-[#0A143A]">
                                    <Globe size={17} className="text-gray-400" />

                                    <input
                                        id="website"
                                        type="url"
                                        value={website}
                                        onChange={(event) => setWebsite(event.target.value)}
                                        placeholder="https://www.company.com"
                                        className="w-full px-3 py-3 text-sm outline-none"
                                    />
                                </div>
                            </div>

                        </div>
                    </section>

                    {/* Submit */}
                    <div className="flex flex-col-reverse justify-between gap-4 border-t border-gray-200 pt-6 sm:flex-row sm:items-center">

                        <p className="max-w-sm text-xs leading-5 text-gray-400">
                            You will automatically become the owner of the company
                            workspace you create.
                        </p>

                        <button
                            type="submit"
                            disabled={isSubmitting}
                            className="flex items-center justify-center gap-3 bg-[#0A143A] px-7 py-3.5 text-sm font-semibold text-white transition hover:bg-[#14275C] disabled:cursor-not-allowed disabled:opacity-60"
                        >
                            {isSubmitting ? (
                                <>
                                    <Loader2 size={18} className="animate-spin" />
                                    Creating company...
                                </>
                            ) : (
                                <>
                                    Create company
                                    <ArrowRight size={18} />
                                </>
                            )}
                        </button>

                    </div>

                </form>

                <p className="mt-10 text-center text-xs text-gray-400">
                    ICEP - Integrated Construction Engineering Platform
                </p>

            </main>
        </div>
    )
}

export default CompanyOnboardingPage