import type { Metadata } from 'next'
import { AuthShell } from '@/components/auth/auth-shell'
import { PasswordResetForm } from '@/components/auth/password-reset-form'

export const metadata: Metadata = { title: 'Mot de passe oublié' }

export default function ForgotPasswordPage() {
  return (
    <AuthShell title="Mot de passe oublié ?" description="Recevez un code pour choisir un nouveau mot de passe." back={{ href: '/connexion', label: 'Retour à la connexion' }}>
      <PasswordResetForm />
    </AuthShell>
  )
}
