import type { Metadata } from 'next'
import { FeatureSwitches } from '@/components/admin/feature-switches'
import { PageHeader } from '@/components/espace/page-header'
import { Alert } from '@/components/ui/alert'
import { serverData } from '@/lib/server/api'
import type { FeatureSwitch } from '@/lib/types/admin'

export const metadata: Metadata = { title: 'Fonctionnalités' }

export default async function FeaturesPage() {
  const switches = await serverData<FeatureSwitch[]>('/admin/features')

  return (
    <>
      <PageHeader eyebrow="PLATEFORME" title="Fonctionnalités" description="Ouvrez une fonctionnalité à quelques comptes pilotes avant de l’ouvrir à tous. Les effets sont immédiats." />
      {switches ? <FeatureSwitches switches={switches} /> : <Alert tone="error">Les interrupteurs ne peuvent pas être chargés.</Alert>}
    </>
  )
}
