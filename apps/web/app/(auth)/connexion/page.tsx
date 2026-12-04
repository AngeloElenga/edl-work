import type { Metadata } from 'next'
import { redirect } from 'next/navigation'
import { AuthShell } from '@/components/auth/auth-shell'
import { LoginForm } from '@/components/auth/login-form'
import { safeRedirect } from '@/lib/navigation'
import { getCurrentUser } from '@/lib/server/session'

export const metadata: Metadata = { title: 'Connexion' }

export default async function LoginPage({ searchParams }: { searchParams: Promise<{ redirect?: string }> }) {
  const target = safeRedirect((await searchParams).redirect)
  if (await getCurrentUser()) redirect(target)

  return (
    <AuthShell title="Heureux de vous revoir." description="Connectez-vous pour retrouver votre espace professionnel.">
      <LoginForm redirectTo={target} />
    </AuthShell>
  )
}
