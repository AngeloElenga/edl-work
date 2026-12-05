import Link from 'next/link'
import { ArrowRight } from 'lucide-react'
import { Logo } from './logo'

export function Footer() {
  return (
    <footer className="bg-inverse text-inverse-foreground">
      <div className="container-site grid grid-cols-1 gap-10 py-14 md:grid-cols-[2fr_1fr_1fr_1fr]">
        <div>
          <Logo inverse />
          <p className="mt-5 max-w-xs text-sm leading-6 text-inverse-foreground/70">Connecter les compétences aux opportunités, en République démocratique du Congo et au-delà.</p>
        </div>
        <div>
          <h3 className="font-semibold">Découvrir</h3>
          <div className="mt-4 flex flex-col gap-3 text-sm text-inverse-foreground/70">
            <Link href="/emplois">Emplois</Link>
            <Link href="/formations">Formations</Link>
            <Link href="/services">Services</Link>
          </div>
        </div>
        <div>
          <h3 className="font-semibold">La plateforme</h3>
          <div className="mt-4 flex flex-col gap-3 text-sm text-inverse-foreground/70">
            <Link href="/a-propos">À propos</Link>
            <Link href="/contact">Contact</Link>
            <Link href="/tarifs">Tarifs</Link>
          </div>
        </div>
        <div>
          <h3 className="font-semibold">Votre espace</h3>
          <div className="mt-4 flex flex-col gap-3 text-sm text-inverse-foreground/70">
            <Link href="/connexion">Connexion</Link>
            <Link href="/inscription">Créer un compte <ArrowRight className="inline" size={14} /></Link>
          </div>
        </div>
      </div>
      <div className="container-site border-t border-inverse-foreground/15 py-5 text-xs text-inverse-foreground/60">© {new Date().getFullYear()} Electronic Digital Lab</div>
    </footer>
  )
}
