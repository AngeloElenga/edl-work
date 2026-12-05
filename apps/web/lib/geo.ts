import type { City } from '@/lib/types/jobs'

type Place = { address?: string | null; quartier?: string | null; commune?: string | null; city?: string | null }

/** « Adresse, Quartier, Commune, Ville » sans doublon (ex. commune Kinshasa dans la ville de Kinshasa). */
export function placeLabel(place: Place | null | undefined, { address = false }: { address?: boolean } = {}): string {
  if (!place) return ''
  const parts = [address ? place.address : null, place.quartier, place.commune, place.city]
    .filter((part): part is string => Boolean(part && part.trim()))
  return parts.filter((part, index) => parts.findIndex((other) => other.toLowerCase() === part.toLowerCase()) === index).join(', ')
}

/** Villes regroupées par province, Kinshasa en tête, chefs-lieux d'abord dans chaque province. */
export function citiesByProvince(cities: City[]): { province: string; cities: City[] }[] {
  const groups = new Map<string, City[]>()
  for (const city of cities) {
    const key = city.province ?? ''
    groups.set(key, [...(groups.get(key) ?? []), city])
  }
  return [...groups.entries()]
    .map(([province, list]) => ({
      province,
      cities: list.sort((a, b) => Number(b.is_capital) - Number(a.is_capital) || a.name.localeCompare(b.name, 'fr')),
    }))
    .sort((a, b) => (a.province === 'Kinshasa' ? -1 : b.province === 'Kinshasa' ? 1 : a.province.localeCompare(b.province, 'fr')))
}

export function cityOptionLabel(city: City): string {
  return city.kind === 'cite' ? `${city.name} (cité)` : city.name
}
