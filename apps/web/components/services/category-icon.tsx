import {
  Briefcase, Calculator, Camera, Droplets, GraduationCap, Hammer, Languages, Leaf, Megaphone, Monitor,
  Paintbrush, Palette, PartyPopper, Scale, Scissors, Shield, Sparkles, Truck, Wrench, Zap, type LucideIcon,
} from 'lucide-react'

/** Icônes des catégories de prestations (nom Lucide enregistré par l'administration). */
const ICONS: Record<string, LucideIcon> = {
  hammer: Hammer, zap: Zap, droplets: Droplets, paintbrush: Paintbrush, wrench: Wrench, monitor: Monitor,
  palette: Palette, camera: Camera, megaphone: Megaphone, languages: Languages, calculator: Calculator,
  scale: Scale, sparkles: Sparkles, truck: Truck, 'party-popper': PartyPopper, scissors: Scissors,
  'graduation-cap': GraduationCap, leaf: Leaf, shield: Shield, briefcase: Briefcase,
}

export const CATEGORY_ICON_NAMES = Object.keys(ICONS)

export function CategoryIcon({ name, size = 20, className }: { name: string | null | undefined; size?: number; className?: string }) {
  const Icon = (name && ICONS[name]) || Briefcase
  return <Icon size={size} className={className} aria-hidden />
}
