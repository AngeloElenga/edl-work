'use client'

import { Bar, BarChart, CartesianGrid, XAxis } from 'recharts'
import { ChartContainer, ChartTooltip, ChartTooltipContent, type ChartConfig } from '@/components/ui/chart'
import { adminChartData } from '@/lib/admin-demo'

const config = { utilisateurs: { label: 'Utilisateurs', color: 'var(--chart-1)' }, candidatures: { label: 'Candidatures', color: 'var(--chart-2)' } } satisfies ChartConfig
export function AdminChart() {
  return <><div className="mt-4 flex flex-wrap gap-5 text-sm text-muted-foreground"><span className="flex items-center gap-2"><span className="size-2.5 rounded-full bg-primary"/>Utilisateurs</span><span className="flex items-center gap-2"><span className="size-2.5 rounded-full" style={{ background: 'var(--chart-2)' }}/>Candidatures</span></div><ChartContainer config={config} className="mt-5 h-56 w-full"><BarChart accessibilityLayer data={adminChartData} margin={{ left: 0, right: 0 }}><CartesianGrid vertical={false}/><XAxis dataKey="month" tickLine={false} axisLine={false} tickMargin={10}/><ChartTooltip content={<ChartTooltipContent/>}/><Bar dataKey="utilisateurs" fill="var(--color-utilisateurs)" radius={[4,4,0,0]}/><Bar dataKey="candidatures" fill="var(--color-candidatures)" radius={[4,4,0,0]}/></BarChart></ChartContainer><p className="mt-2 text-xs leading-5 text-muted-foreground">Évolution mensuelle illustrative, de janvier à juin 2026.</p></>
}
