'use client'

import * as React from 'react'
import { useRouter } from 'next/navigation'
import { Alert } from '@/components/ui/alert'
import { Field, fieldProps } from '@/components/ui/field'
import { Input } from '@/components/ui/input'
import { Spinner } from '@/components/ui/spinner'
import { useAction } from '@/hooks/use-action'
import { api } from '@/lib/api/client'
import { primaryButton } from './ui'

export function PasswordForm({ hasPassword }: { hasPassword: boolean }) {
  const router = useRouter()
  const { pending, error, run } = useAction()
  const [current, setCurrent] = React.useState('')
  const [password, setPassword] = React.useState('')
  const [confirmation, setConfirmation] = React.useState('')
  const [done, setDone] = React.useState<string | null>(null)

  const submit = (event: React.FormEvent) => {
    event.preventDefault()
    run(async () => {
      const body = await api.put<{ message?: string }>('/auth/password', { current_password: current || null, password, password_confirmation: confirmation })
      setDone(body.message ?? 'Mot de passe modifié.')
      setCurrent(''); setPassword(''); setConfirmation('')
      router.refresh()
    })
  }

  return (
    <form onSubmit={submit} className="mt-4 space-y-4" noValidate>
      {done && <Alert tone="success">{done}</Alert>}
      {error && Object.keys(error.errors).length === 0 && <Alert tone="error">{error.message}</Alert>}
      {hasPassword && (
        <Field label="Mot de passe actuel" htmlFor="current_password" error={error?.field('current_password')}>
          <Input {...fieldProps('current_password', error?.field('current_password'))} type="password" value={current} onChange={(e) => setCurrent(e.target.value)} autoComplete="current-password" />
        </Field>
      )}
      <Field label={hasPassword ? 'Nouveau mot de passe' : 'Mot de passe'} htmlFor="password" error={error?.field('password')} hint="8 caractères au moins, avec des lettres et des chiffres.">
        <Input {...fieldProps('password', error?.field('password'))} type="password" value={password} onChange={(e) => setPassword(e.target.value)} autoComplete="new-password" />
      </Field>
      <Field label="Confirmer" htmlFor="password_confirmation">
        <Input {...fieldProps('password_confirmation')} type="password" value={confirmation} onChange={(e) => setConfirmation(e.target.value)} autoComplete="new-password" />
      </Field>
      <button type="submit" disabled={pending || !password} className={primaryButton}>{pending && <Spinner />} {hasPassword ? 'Changer le mot de passe' : 'Définir un mot de passe'}</button>
    </form>
  )
}
