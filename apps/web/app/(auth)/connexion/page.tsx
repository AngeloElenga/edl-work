import type { Metadata } from 'next'
import { redirect } from 'next/navigation'
import { AuthShell } from '@/components/auth/auth-shell'
import { LoginForm } from '@/components/auth/login-form'
import { homeFor } from '@/lib/account'
import { explicitRedirect } from '@/lib/navigation'
import { getCurrentUser } from '@/lib/server/session'

export const metadata: Metadata = { title: 'Connexion' }

export default async function LoginPage({ searchParams }: { searchParams: Promise<{ redirect?: string }> }) {
  const target = explicitRedirect((await searchParams).redirect)
  const user = await getCurrentUser()
  if (user) redirect(target ?? homeFor(user))

  return (
    <AuthShell title="Heureux de vous revoir." description="Connectez-vous pour retrouver votre espace professionnel.">
      <LoginForm redirectTo={target} />
    </AuthShell>
  )
}
