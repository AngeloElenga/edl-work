'use client'

import * as React from 'react'
import Link from 'next/link'
import { useRouter } from 'next/navigation'
import { KeyRound, MessageSquareText } from 'lucide-react'
import { Alert } from '@/components/ui/alert'
import { Button } from '@/components/ui/button'
import { Field, fieldProps } from '@/components/ui/field'
import { Input } from '@/components/ui/input'
import { Spinner } from '@/components/ui/spinner'
import { useAction } from '@/hooks/use-action'
import { homeFor } from '@/lib/account'
import { api } from '@/lib/api/client'
import type { CurrentUser } from '@/lib/types/user'
import { cn } from '@/lib/utils'
import { CodeInput } from './code-input'
import { DevCode } from './dev-code'
import { ResendCode } from './resend-code'

type Step =
  | { kind: 'credentials' }
  | { kind: 'code'; identifier: string; destination: string; devCode?: string }
  | { kind: 'mfa'; challenge: string }

type LoginData = { user?: CurrentUser; mfa_required?: true; challenge_token?: string }

export function LoginForm({ redirectTo }: { redirectTo: string | null }) {
  const router = useRouter()
  const { pending, error, setError, run } = useAction()
  const [method, setMethod] = React.useState<'password' | 'code'>('password')
  const [step, setStep] = React.useState<Step>({ kind: 'credentials' })
  const [identifier, setIdentifier] = React.useState('')
  const [password, setPassword] = React.useState('')
  const [code, setCode] = React.useState('')

  /** Connexion réussie, ou double authentification demandée. */
  const finish = (body: { data: LoginData }) => {
    if (body.data.mfa_required && body.data.challenge_token) {
      setCode('')
      setStep({ kind: 'mfa', challenge: body.data.challenge_token })
      return
    }
    // Une page demandée (ex. une offre) d'abord ; sinon l'espace de l'utilisateur, ou /admin pour l'équipe.
    const user = body.data.user
    // Chargement complet : toute l'application repart avec la nouvelle session (en-tête, menus, droits).
    window.location.replace(user && redirectTo?.startsWith('/admin') && !user.staff_roles.length ? '/espace' : redirectTo ?? (user ? homeFor(user) : '/espace'))
  }

  const submitCredentials = (event: React.FormEvent) => {
    event.preventDefault()
    run(async () => {
      if (method === 'password') {
        finish(await api.session<{ data: LoginData }>('login', { identifier, password }))
        return
      }
      const body = await api.post<{ data: { destination: string; dev_code?: string } }>('/auth/login/otp', { identifier })
      setCode('')
      setStep({ kind: 'code', identifier, destination: body.data.destination, devCode: body.data.dev_code })
    })
  }

  const submitCode = (event: React.FormEvent) => {
    event.preventDefault()
    run(async () => {
      if (step.kind === 'code') finish(await api.session<{ data: LoginData }>('login-code', { identifier: step.identifier, code }))
      if (step.kind === 'mfa') finish(await api.session<{ data: LoginData }>('mfa', { challenge_token: step.challenge, code }))
    })
  }

  // Identifiant jamais vérifié : on termine l'inscription.
  React.useEffect(() => {
    if (error?.code === 'contact_unverified') {
      router.push(`/verification?identifier=${encodeURIComponent(identifier)}&resend=1`)
    }
    if (error && ['mfa_locked', 'mfa_challenge_expired'].includes(error.code)) {
      setStep({ kind: 'credentials' })
    }
  }, [error, identifier, router])

  if (step.kind !== 'credentials') {
    const isMfa = step.kind === 'mfa'
    return (
      <form onSubmit={submitCode} className="space-y-5" noValidate>
        <Alert tone="info">
          {isMfa
            ? <>Saisissez le code à 6 chiffres de votre application d’authentification, ou un code de secours.</>
            : <>Un code a été envoyé à <strong>{step.destination}</strong>. Il est valable 10 minutes.</>}
        </Alert>
        {!isMfa && <DevCode code={step.devCode} />}
        {error && error.code !== 'validation_failed' && <Alert tone="error">{error.message}</Alert>}
        <Field label={isMfa ? 'Code de sécurité' : 'Code reçu'} htmlFor="code" error={error?.field('code') ?? (error?.code === 'validation_failed' ? error.message : undefined)}>
          {isMfa
            ? <Input {...fieldProps('code', error?.field('code'))} value={code} onChange={(e) => setCode(e.target.value.trim())} autoComplete="one-time-code" autoFocus required className="h-12 text-center font-mono text-lg tracking-widest" />
            : <CodeInput id="code" value={code} onChange={setCode} invalid={Boolean(error)} />}
        </Field>
        <Button type="submit" size="xl" className="w-full" disabled={pending || code.length < 6}>
          {pending && <Spinner />} Se connecter
        </Button>
        <div className="flex items-center justify-between">
          {!isMfa ? <ResendCode identifier={step.identifier} purpose="login" onSent={(dev) => setStep({ ...step, devCode: dev })} /> : <span />}
          <button type="button" onClick={() => { setError(null); setStep({ kind: 'credentials' }) }} className="text-sm font-medium text-muted-foreground hover:text-foreground">
            Retour
          </button>
        </div>
      </form>
    )
  }

  return (
    <div className="space-y-6">
      <div role="tablist" aria-label="Mode de connexion" className="grid grid-cols-2 rounded-xl bg-muted p-1">
        {([['password', 'Mot de passe', KeyRound], ['code', 'Code par SMS', MessageSquareText]] as const).map(([value, label, Icon]) => (
          <button
            key={value}
            type="button"
            role="tab"
            aria-selected={method === value}
            onClick={() => { setMethod(value); setError(null) }}
            className={cn('flex items-center justify-center gap-2 rounded-lg py-2 text-sm font-semibold text-muted-foreground', method === value && 'bg-card text-foreground shadow-sm')}
          >
            <Icon className="size-4" aria-hidden /> {label}
          </button>
        ))}
      </div>

      <form onSubmit={submitCredentials} className="space-y-5" noValidate>
        {error && !error.field('identifier') && !error.field('password') && <Alert tone="error">{error.message}</Alert>}
        <Field label="Téléphone ou e-mail" htmlFor="identifier" error={error?.field('identifier')} hint="Exemple : 0812345678">
          <Input {...fieldProps('identifier', error?.field('identifier'))} value={identifier} onChange={(e) => setIdentifier(e.target.value)} autoComplete="username" inputMode="email" required autoFocus />
        </Field>
        {method === 'password' && (
          <Field label="Mot de passe" htmlFor="password" error={error?.field('password')}>
            <Input {...fieldProps('password', error?.field('password'))} type="password" value={password} onChange={(e) => setPassword(e.target.value)} autoComplete="current-password" required />
          </Field>
        )}
        {method === 'password' && (
          <div className="-mt-2 text-right">
            <Link href="/mot-de-passe-oublie" className="text-sm font-medium text-primary hover:underline">Mot de passe oublié ?</Link>
          </div>
        )}
        <Button type="submit" size="xl" className="w-full" disabled={pending || !identifier || (method === 'password' && !password)}>
          {pending && <Spinner />} {method === 'password' ? 'Se connecter' : 'Recevoir un code'}
        </Button>
      </form>

      <p className="text-center text-sm text-muted-foreground">
        Pas encore de compte ? <Link href="/inscription" className="font-semibold text-primary hover:underline">Créer un compte</Link>
      </p>
    </div>
  )
}
