import type { Metadata } from 'next'
import { redirect } from 'next/navigation'
import { ShieldCheck } from 'lucide-react'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'

export const metadata: Metadata = { title: 'Vérifier une attestation', description: 'Vérifiez en ligne l’authenticité d’une attestation de formation grâce à son code.' }

async function verify(form: FormData) {
  'use server'
  const code = String(form.get('code') ?? '').trim().replace(/\s+/g, '')
  if (code) redirect(`/attestations/${encodeURIComponent(code)}`)
}

export default function VerifyPage() {
  return (
    <div className="container-site max-w-2xl py-16">
      <span className="flex size-12 items-center justify-center rounded-xl bg-secondary text-primary"><ShieldCheck size={23} /></span>
      <h1 className="mt-6 text-4xl font-bold tracking-tight">Vérifier une attestation</h1>
      <p className="mt-3 text-muted-foreground">Saisissez le code inscrit sur l’attestation (par exemple ATT-7KQ2-M9XD), ou scannez son QR code avec l’appareil photo de votre téléphone.</p>
      <form action={verify} className="mt-8 flex flex-col gap-2 sm:flex-row">
        <Input name="code" required placeholder="ATT-XXXX-XXXX" aria-label="Code de l’attestation" className="font-mono uppercase" autoComplete="off" />
        <Button size="xl" type="submit">Vérifier</Button>
      </form>
    </div>
  )
}
