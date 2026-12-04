'use client'

import { Button } from '@/components/ui/button'

export default function Error({ reset }: { error: Error & { digest?: string }; reset: () => void }) {
  return (
    <main className="flex min-h-[60dvh] flex-col items-center justify-center gap-4 px-6 text-center">
      <h1 className="text-2xl font-bold tracking-tight">Une erreur est survenue</h1>
      <p className="max-w-md text-muted-foreground">La page n’a pas pu s’afficher. Réessayez ; si le problème continue, revenez dans quelques minutes.</p>
      <Button size="xl" onClick={reset}>Réessayer</Button>
    </main>
  )
}
