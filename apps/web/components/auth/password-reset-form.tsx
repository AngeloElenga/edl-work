'use client'

import * as React from 'react'
import Link from 'next/link'
import { Alert } from '@/components/ui/alert'
import { Button, buttonVariants } from '@/components/ui/button'
import { Field, fieldProps } from '@/components/ui/field'
import { Input } from '@/components/ui/input'
import { Spinner } from '@/components/ui/spinner'
import { useAction } from '@/hooks/use-action'
import { api } from '@/lib/api/client'
import { CodeInput } from './code-input'
import { DevCode } from './dev-code'
import { ResendCode } from './resend-code'

export function PasswordResetForm() {
  const { pending, error, run } = useAction()
  const [step, setStep] = React.useState<'identifier' | 'reset' | 'done'>('identifier')
  const [identifier, setIdentifier] = React.useState('')
  const [destination, setDestination] = React.useState('')
  const [devCode, setDevCode] = React.useState<string>()
  const [code, setCode] = React.useState('')
  const [password, setPassword] = React.useState('')
  const [confirmation, setConfirmation] = React.useState('')

  const requestCode = (event: React.FormEvent) => {
    event.preventDefault()
    run(async () => {
      const body = await api.post<{ data: { destination: string; dev_code?: string } }>('/auth/password/forgot', { identifier })
      setDestination(body.data.destination)
      setDevCode(body.data.dev_code)
      setStep('reset')
    })
  }

  const reset = (event: React.FormEvent) => {
    event.preventDefault()
    run(async () => {
      await api.post('/auth/password/reset', { identifier, code, password, password_confirmation: confirmation })
      setStep('done')
    })
  }

  if (step === 'done') {
    return (
      <div className="space-y-5">
        <Alert tone="success">Votre mot de passe a été changé. Par sécurité, tous vos appareils ont été déconnectés.</Alert>
        <Link href="/connexion" className={buttonVariants({ size: 'xl', className: 'w-full' })}>Se connecter</Link>
      </div>
    )
  }

  if (step === 'reset') {
    return (
      <form onSubmit={reset} className="space-y-5" noValidate>
        <Alert tone="info">Si un compte correspond, un code a été envoyé à <strong>{destination}</strong>.</Alert>
        <DevCode code={devCode} />
        {error && !error.field('password') && <Alert tone="error">{error.field('code') ?? error.message}</Alert>}
        <Field label="Code reçu" htmlFor="code"><CodeInput id="code" value={code} onChange={setCode} /></Field>
        <Field label="Nouveau mot de passe" htmlFor="password" error={error?.field('password')} hint="8 caractères au moins, avec des lettres et des chiffres.">
          <Input {...fieldProps('password', error?.field('password'))} type="password" value={password} onChange={(e) => setPassword(e.target.value)} autoComplete="new-password" required />
        </Field>
        <Field label="Confirmer le mot de passe" htmlFor="password_confirmation">
          <Input {...fieldProps('password_confirmation')} type="password" value={confirmation} onChange={(e) => setConfirmation(e.target.value)} autoComplete="new-password" required />
        </Field>
        <Button type="submit" size="xl" className="w-full" disabled={pending || code.length < 6 || !password}>
          {pending && <Spinner />} Changer le mot de passe
        </Button>
        <ResendCode identifier={identifier} purpose="password_reset" onSent={setDevCode} />
      </form>
    )
  }

  return (
    <form onSubmit={requestCode} className="space-y-5" noValidate>
      {error && !error.field('identifier') && <Alert tone="error">{error.message}</Alert>}
      <Field label="Téléphone ou e-mail du compte" htmlFor="identifier" error={error?.field('identifier')}>
        <Input {...fieldProps('identifier', error?.field('identifier'))} value={identifier} onChange={(e) => setIdentifier(e.target.value)} autoComplete="username" required autoFocus />
      </Field>
      <Button type="submit" size="xl" className="w-full" disabled={pending || !identifier}>
        {pending && <Spinner />} Recevoir un code
      </Button>
      <p className="text-center text-sm"><Link href="/connexion" className="font-medium text-primary hover:underline">Retour à la connexion</Link></p>
    </form>
  )
}
