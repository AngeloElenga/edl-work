import type { Metadata } from 'next'
import { DiscoverPage } from '@/components/common/discover-page'
import { DISCOVER } from '@/lib/discover'

export const metadata: Metadata = { title: DISCOVER['formations'].meta }

export default function Page() {
  return <DiscoverPage kind="formations" />
}
