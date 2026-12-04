import type { Metadata } from 'next'
import { redirect } from 'next/navigation'
import { AuthShell } from '@/components/auth/auth-shell'
import { VerificationForm } from '@/components/auth/verification-form'

export const metadata: Metadata = { title: 'Vérification du compte' }

type Search = { identifier?: string; destination?: string; dev?: string; resend?: string }

export default async function VerificationPage({ searchParams }: { searchParams: Promise<Search> }) {
  const { identifier, destination, dev, resend } = await searchParams
  if (!identifier) redirect('/inscription')

  return (
    <AuthShell title="Vérifiez votre compte" description="Cette étape protège votre compte et confirme que ce numéro ou cette adresse vous appartient." back={{ href: '/connexion', label: 'Retour à la connexion' }}>
      <VerificationForm identifier={identifier} destination={destination} devCode={dev} sendOnOpen={resend === '1'} />
    </AuthShell>
  )
}
