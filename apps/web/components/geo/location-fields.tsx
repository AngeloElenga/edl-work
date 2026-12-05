'use client'

import * as React from 'react'
import { Field, fieldProps } from '@/components/ui/field'
import { Input, Select } from '@/components/ui/input'
import { api } from '@/lib/api/client'
import { cityOptionLabel, citiesByProvince } from '@/lib/geo'
import type { City, Commune } from '@/lib/types/jobs'
import type { Quartier } from '@/lib/types/profile'

export type LocationValue = {
  city_id: string
  locality: string
  commune_id: string
  quartier_id: string
  quartier_name: string
}

export const emptyLocation: LocationValue = { city_id: '', locality: '', commune_id: '', quartier_id: '', quartier_name: '' }

const OTHER = '__other'

/** Valeur initiale à partir des données renvoyées par l'API. */
export function locationFrom(source: {
  city_id?: number | null
  locality?: string | null
  commune_id?: number | null
  quartier_id?: number | null
  quartier_name?: string | null
}): LocationValue {
  return {
    city_id: source.city_id ? String(source.city_id) : '',
    locality: source.city_id ? '' : (source.locality ?? ''),
    commune_id: source.commune_id ? String(source.commune_id) : '',
    quartier_id: source.quartier_id ? String(source.quartier_id) : '',
    quartier_name: source.quartier_id ? '' : (source.quartier_name ?? ''),
  }
}

/** Données à envoyer à l'API (null pour les champs vides ; champs absents si non gérés). */
export function locationPayload(value: LocationValue, { quartiers = true, locality = true } = {}) {
  return {
    city_id: value.city_id ? Number(value.city_id) : null,
    ...(locality ? { locality: value.city_id ? null : value.locality.trim() || null } : {}),
    commune_id: value.commune_id ? Number(value.commune_id) : null,
    ...(quartiers
      ? {
          quartier_id: value.quartier_id ? Number(value.quartier_id) : null,
          quartier_name: value.quartier_id || !value.commune_id ? null : value.quartier_name.trim() || null,
        }
      : {}),
  }
}

type Props = {
  value: LocationValue
  onChange: (value: LocationValue) => void
  cities: City[]
  error?: (field: string) => string | undefined
  /** Afficher le quartier (liste officielle ou saisie libre). */
  quartiers?: boolean
  /** Permettre une localité hors référentiel (« Autre localité »). */
  locality?: boolean
  required?: boolean
  idPrefix?: string
}

/**
 * Ville (toutes les villes de la RDC, groupées par province) → commune → quartier.
 * Les listes des communes et des quartiers sont chargées à la demande.
 */
export function LocationFields({ value, onChange, cities, error, quartiers = true, locality = true, required = false, idPrefix = '' }: Props) {
  const [communes, setCommunes] = React.useState<Commune[] | null>(null)
  const [quartierList, setQuartierList] = React.useState<Quartier[]>([])
  const [other, setOther] = React.useState(!value.city_id && value.locality !== '')
  React.useEffect(() => {
    if (value.city_id) setOther(false)
    else if (value.locality) setOther(true)
  }, [value.city_id, value.locality])
  const groups = React.useMemo(() => citiesByProvince(cities), [cities])
  const id = (name: string) => `${idPrefix}${name}`

  React.useEffect(() => {
    if (!value.city_id) { setCommunes(null); return }
    let active = true
    setCommunes(null)
    api.get<{ data: Commune[] }>(`/geo/communes?city_id=${value.city_id}`)
      .then((body) => { if (active) setCommunes(body.data) })
      .catch(() => { if (active) setCommunes([]) })
    return () => { active = false }
  }, [value.city_id])

  React.useEffect(() => {
    if (!quartiers || !value.commune_id) { setQuartierList([]); return }
    let active = true
    api.get<{ data: Quartier[] }>(`/geo/communes/${value.commune_id}/quartiers`)
      .then((body) => { if (active) setQuartierList(body.data) })
      .catch(() => { if (active) setQuartierList([]) })
    return () => { active = false }
  }, [quartiers, value.commune_id])

  const selectCity = (event: React.ChangeEvent<HTMLSelectElement>) => {
    const selected = event.target.value
    if (selected === OTHER) {
      setOther(true)
      onChange({ ...emptyLocation, locality: value.locality })
      return
    }
    setOther(false)
    onChange({ ...emptyLocation, city_id: selected })
  }

  const city = cities.find((item) => String(item.id) === value.city_id)
  const noCommunes = communes !== null && communes.length === 0

  return (
    <>
      <Field label={required ? 'Ville *' : 'Ville'} htmlFor={id('city_id')} error={error?.('city_id')}>
        <Select {...fieldProps(id('city_id'), error?.('city_id'))} value={other ? OTHER : value.city_id} onChange={selectCity}>
          <option value="">Choisir une ville</option>
          {groups.map((group) => (
            <optgroup key={group.province} label={group.province}>
              {group.cities.map((item) => <option key={item.id} value={item.id}>{cityOptionLabel(item)}</option>)}
            </optgroup>
          ))}
          {locality && <option value={OTHER}>Autre localité…</option>}
        </Select>
      </Field>

      {other && locality ? (
        <Field label="Localité" htmlFor={id('locality')} error={error?.('locality')} hint="Ville, cité ou territoire, et province. Ex. Mbanza-Ngungu, Kongo-Central">
          <Input {...fieldProps(id('locality'), error?.('locality'))} value={value.locality} onChange={(e) => onChange({ ...value, locality: e.target.value })} maxLength={150} />
        </Field>
      ) : (
        <Field
          label="Commune"
          htmlFor={id('commune_id')}
          error={error?.('commune_id')}
          hint={!city ? 'Choisissez d’abord la ville.' : noCommunes ? `Les communes de ${city.name} ne sont pas encore répertoriées : la ville suffit.` : undefined}
        >
          <Select
            {...fieldProps(id('commune_id'), error?.('commune_id'))}
            value={value.commune_id}
            onChange={(e) => onChange({ ...value, commune_id: e.target.value, quartier_id: '', quartier_name: '' })}
            disabled={!city || noCommunes || communes === null}
          >
            <option value="">{communes === null && city ? 'Chargement…' : 'Choisir une commune'}</option>
            {(communes ?? []).map((item) => <option key={item.id} value={item.id}>{item.name}</option>)}
          </Select>
        </Field>
      )}

      {quartiers && !other && (
        quartierList.length > 0 ? (
          <Field label="Quartier" htmlFor={id('quartier_id')} error={error?.('quartier_id')} hint="Quartier absent de la liste ? Choisissez « Autre quartier ».">
            <Select
              {...fieldProps(id('quartier_id'), error?.('quartier_id'))}
              value={value.quartier_id || (value.quartier_name ? OTHER : '')}
              onChange={(e) => onChange({ ...value, quartier_id: e.target.value === OTHER ? '' : e.target.value, quartier_name: e.target.value === OTHER ? (value.quartier_name || ' ') : '' })}
            >
              <option value="">Choisir un quartier</option>
              {quartierList.map((item) => <option key={item.id} value={item.id}>{item.name}</option>)}
              <option value={OTHER}>Autre quartier…</option>
            </Select>
            {!value.quartier_id && value.quartier_name !== '' && (
              <Input
                aria-label="Nom du quartier"
                className="mt-2"
                value={value.quartier_name.trimStart()}
                onChange={(e) => onChange({ ...value, quartier_name: e.target.value || ' ' })}
                maxLength={150}
                placeholder="Nom du quartier"
              />
            )}
          </Field>
        ) : (
          <Field label="Quartier" htmlFor={id('quartier_name')} error={error?.('quartier_name')} hint={value.commune_id ? undefined : city && noCommunes ? 'Facultatif.' : 'Choisissez d’abord la commune.'}>
            <Input
              {...fieldProps(id('quartier_name'), error?.('quartier_name'))}
              value={value.quartier_name}
              onChange={(e) => onChange({ ...value, quartier_name: e.target.value })}
              disabled={!value.commune_id}
              maxLength={150}
              placeholder="Ex. Matonge"
            />
          </Field>
        )
      )}
    </>
  )
}
