import Link from 'next/link'
import { buttonVariants } from '@/components/ui/button'
import { Logo } from '@/components/layout/logo'

export default function NotFound() {
  return (
    <main className="flex min-h-dvh flex-col items-center justify-center gap-6 px-6 text-center">
      <Logo />
      <div>
        <p className="text-sm font-bold uppercase tracking-wider text-primary">Erreur 404</p>
        <h1 className="mt-2 text-3xl font-bold tracking-tight">Page introuvable</h1>
        <p className="mt-2 text-muted-foreground">Cette page n’existe pas ou n’est plus disponible.</p>
      </div>
      <Link href="/" className={buttonVariants({ size: 'xl' })}>Retour à l’accueil</Link>
    </main>
  )
}
