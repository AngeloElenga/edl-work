import type { Metadata } from 'next'
import { DiscoverPage } from '@/components/common/discover-page'
import { DISCOVER } from '@/lib/discover'

export const metadata: Metadata = { title: DISCOVER['services'].meta }

export default function Page() {
  return <DiscoverPage kind="services" />
}
