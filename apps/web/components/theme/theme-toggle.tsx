'use client'

import * as React from 'react'
import { Moon, Sun } from 'lucide-react'

/** Bascule clair / sombre, mémorisée sur l'appareil. */
export function ThemeToggle({ className = '' }: { className?: string }) {
  const [dark, setDark] = React.useState<boolean | null>(null)

  React.useEffect(() => setDark(document.documentElement.classList.contains('dark')), [])

  const toggle = () => {
    const next = !document.documentElement.classList.contains('dark')
    document.documentElement.classList.toggle('dark', next)
    try { localStorage.setItem('theme', next ? 'dark' : 'light') } catch { /* stockage indisponible */ }
    setDark(next)
  }

  return (
    <button type="button" onClick={toggle} aria-label={dark ? 'Passer au thème clair' : 'Passer au thème sombre'} title={dark ? 'Thème clair' : 'Thème sombre'}
      className={`flex size-10 items-center justify-center rounded-lg text-muted-foreground transition-colors hover:bg-secondary hover:text-primary ${className}`}>
      {dark ? <Sun size={19} /> : <Moon size={19} />}
    </button>
  )
}
