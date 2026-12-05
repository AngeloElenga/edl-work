'use client'

import * as React from 'react'
import Link from 'next/link'
import { useRouter } from 'next/navigation'
import { BookOpen, BriefcaseBusiness, Building2, GraduationCap, Mail, Phone, Wrench } from 'lucide-react'
import { Alert } from '@/components/ui/alert'
import { Button } from '@/components/ui/button'
import { Field, fieldProps } from '@/components/ui/field'
import { Input } from '@/components/ui/input'
import { Spinner } from '@/components/ui/spinner'
import { useAction } from '@/hooks/use-action'
import { PROFILE_CHOICES, toggleProfileChoice } from '@/lib/account'
import { api } from '@/lib/api/client'
import type { ProfileKey, VerificationInfo } from '@/lib/types/user'
import { cn } from '@/lib/utils'

const ICONS: Record<ProfileKey, typeof BriefcaseBusiness> = { candidate: BriefcaseBusiness, employer: Building2, learner: BookOpen, provider: Wrench, trainer: GraduationCap }
const PROFILES = PROFILE_CHOICES.map((choice) => ({ ...choice, icon: ICONS[choice.key] }))

export function RegisterForm() {
  const router = useRouter()
  const { pending, error, run } = useAction()
  const [channel, setChannel] = React.useState<'phone' | 'email'>('phone')
  const [form, setForm] = React.useState({ first_name: '', last_name: '', phone: '', email: '', password: '' })
  const [profiles, setProfiles] = React.useState<ProfileKey[]>(['candidate'])
  const [terms, setTerms] = React.useState(false)

  const update = (name: keyof typeof form) => (event: React.ChangeEvent<HTMLInputElement>) => setForm((current) => ({ ...current, [name]: event.target.value }))
  const toggleProfile = (key: ProfileKey) => setProfiles((current) => toggleProfileChoice(current, key))

  const submit = (event: React.FormEvent) => {
    event.preventDefault()
    run(async () => {
      const body = await api.post<{ data: { verification: VerificationInfo } }>('/auth/register', {
        first_name: form.first_name,
        last_name: form.last_name,
        [channel]: form[channel],
        password: form.password || null,
        profiles,
        terms,
      })
      const { identifier, destination, dev_code } = body.data.verification
      const params = new URLSearchParams({ identifier, destination })
      if (dev_code) params.set('dev', dev_code)
      router.push(`/verification?${params}`)
    })
  }

  const err = (name: string) => error?.field(name)
  const generalError = error && Object.keys(error.errors).length === 0 ? error.message : null

  return (
    <form onSubmit={submit} className="space-y-5" noValidate>
      {generalError && (
        <Alert tone="error">
          {generalError}
          {error?.code === 'account_exists' && <> <Link href="/connexion" className="font-semibold underline">Se connecter</Link></>}
        </Alert>
      )}

      <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <Field label="Prénom" htmlFor="first_name" error={err('first_name')}>
          <Input {...fieldProps('first_name', err('first_name'))} value={form.first_name} onChange={update('first_name')} autoComplete="given-name" required />
        </Field>
        <Field label="Nom" htmlFor="last_name" error={err('last_name')}>
          <Input {...fieldProps('last_name', err('last_name'))} value={form.last_name} onChange={update('last_name')} autoComplete="family-name" required />
        </Field>
      </div>

      <div className="space-y-2">
        <div className="flex gap-2" role="radiogroup" aria-label="Identifiant de connexion">
          {([['phone', 'Téléphone', Phone], ['email', 'E-mail', Mail]] as const).map(([value, label, Icon]) => (
            <button key={value} type="button" role="radio" aria-checked={channel === value} onClick={() => setChannel(value)}
              className={cn('flex items-center gap-1.5 rounded-full border px-3 py-1.5 text-sm font-medium', channel === value ? 'border-primary bg-secondary text-primary' : 'border-border text-muted-foreground hover:bg-muted')}>
              <Icon className="size-3.5" aria-hidden /> {label}
            </button>
          ))}
        </div>
        {channel === 'phone' ? (
          <Field label="Numéro de téléphone" htmlFor="phone" error={err('phone')} hint="Vous recevrez un code par SMS. Exemple : 0812345678">
            <Input {...fieldProps('phone', err('phone'))} type="tel" value={form.phone} onChange={update('phone')} autoComplete="tel" required />
          </Field>
        ) : (
          <Field label="Adresse e-mail" htmlFor="email" error={err('email')} hint="Vous recevrez un code par e-mail.">
            <Input {...fieldProps('email', err('email'))} type="email" value={form.email} onChange={update('email')} autoComplete="email" required />
          </Field>
        )}
      </div>

      <Field label="Mot de passe" htmlFor="password" error={err('password')} hint="8 caractères au moins, avec des lettres et des chiffres. Facultatif : vous pourrez aussi vous connecter avec un code.">
        <Input {...fieldProps('password', err('password'))} type="password" value={form.password} onChange={update('password')} autoComplete="new-password" />
      </Field>

      <fieldset className="space-y-2">
        <legend className="text-sm font-semibold">Ce que vous venez faire sur la plateforme</legend>
        <p className="text-sm text-muted-foreground">Choisissez un ou plusieurs profils. Vous pourrez en ajouter plus tard.</p>
        <div className="grid grid-cols-1 gap-2 sm:grid-cols-2">
          {PROFILES.map(({ key, label, text, icon: Icon }) => {
            const checked = profiles.includes(key)
            return (
              <label key={key} className={cn('flex cursor-pointer items-start gap-3 rounded-xl border p-3 transition-colors', checked ? 'border-primary bg-secondary' : 'border-border hover:bg-muted')}>
                <input type="checkbox" checked={checked} onChange={() => toggleProfile(key)} className="mt-1 size-4 accent-primary" />
                <span>
                  <span className="flex items-center gap-1.5 text-sm font-semibold"><Icon className="size-4 text-primary" aria-hidden />{label}</span>
                  <span className="text-xs text-muted-foreground">{text}</span>
                </span>
              </label>
            )
          })}
        </div>
        {err('profiles') && <p role="alert" className="text-sm text-destructive">{err('profiles')}</p>}
        <p className="text-xs text-muted-foreground">« Je cherche un emploi » et « Je recrute » ne se cumulent pas : un compte qui recrute pour une organisation ne postule pas. Avec « Je recrute », vous créez votre organisation depuis votre espace juste après l’inscription. Vous pourrez changer vos profils à tout moment dans Paramètres.</p>
      </fieldset>

      <div>
        <label className="flex items-start gap-2.5 text-sm">
          <input type="checkbox" checked={terms} onChange={(e) => setTerms(e.target.checked)} className="mt-0.5 size-4 accent-primary" />
          <span>
            J’accepte les <Link href="/legal/conditions" target="_blank" className="font-medium text-primary underline">conditions d’utilisation</Link> et la <Link href="/legal/confidentialite" target="_blank" className="font-medium text-primary underline">politique de confidentialité</Link>.
          </span>
        </label>
        {err('terms') && <p role="alert" className="mt-1 text-sm text-destructive">{err('terms')}</p>}
      </div>

      <Button type="submit" size="xl" className="w-full" disabled={pending || profiles.length === 0 || !terms}>
        {pending && <Spinner />} Créer mon compte
      </Button>

      <p className="text-center text-sm text-muted-foreground">
        Déjà inscrit ? <Link href="/connexion" className="font-semibold text-primary hover:underline">Se connecter</Link>
      </p>
    </form>
  )
}
