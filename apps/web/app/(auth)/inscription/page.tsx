import type { Metadata } from 'next'
import { redirect } from 'next/navigation'
import { AuthShell } from '@/components/auth/auth-shell'
import { RegisterForm } from '@/components/auth/register-form'
import { getCurrentUser } from '@/lib/server/session'

export const metadata: Metadata = { title: 'Créer un compte' }

export default async function RegisterPage() {
  if (await getCurrentUser()) redirect('/espace')

  return (
    <AuthShell title="Créez votre compte" description="Rejoignez un espace dédié à votre avenir professionnel.">
      <RegisterForm />
    </AuthShell>
  )
}
