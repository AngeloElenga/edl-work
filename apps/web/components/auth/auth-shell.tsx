import Link from 'next/link'
import { ArrowLeft } from 'lucide-react'
import { Logo } from '@/components/layout/logo'
import { ThemeToggle } from '@/components/theme/theme-toggle'

export function AuthShell({ title, description, back = { href: '/', label: 'Retour à l’accueil' }, children }: {
  title: string
  description?: React.ReactNode
  back?: { href: string; label: string }
  children: React.ReactNode
}) {
  return (
    <main className="flex min-h-screen flex-col bg-background">
      <div className="container-site flex items-center justify-between py-6"><Logo /><ThemeToggle /></div>
      <div className="container-site flex flex-1 items-center justify-center py-8">
        <div className="w-full max-w-lg rounded-2xl border border-border bg-card p-7 shadow-xl shadow-foreground/5 sm:p-10">
          <Link href={back.href} className="inline-flex items-center gap-2 text-sm font-medium text-muted-foreground hover:text-foreground"><ArrowLeft size={16} /> {back.label}</Link>
          <h1 className="mt-7 text-3xl font-bold tracking-tight">{title}</h1>
          {description && <p className="mt-2 text-sm leading-6 text-muted-foreground">{description}</p>}
          <div className="mt-6">{children}</div>
        </div>
      </div>
    </main>
  )
}
