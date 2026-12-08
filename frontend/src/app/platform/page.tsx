"use client";

import Link from "next/link";
import { useEffect, useState } from "react";
import { Badge, PageHeader, Stat } from "@/components/ui";
import { api, rows } from "@/lib/api";
import { lkr } from "@/lib/format";
import type { Tenant } from "@/lib/types";

type Overview = {
  stats: {
    institutes: number;
    active_institutes: number;
    students: number;
    commission_this_month: string;
    commission_total: string;
    onboarding_collected: string;
    onboarding_outstanding: string;
  };
  settings: { onboarding_fee: string; commission_percent: string };
  recent_institutes: Tenant[] | { data: Tenant[] };
};

export default function PlatformHome() {
  const [overview, setOverview] = useState<Overview | null>(null);

  useEffect(() => {
    api<Overview>("/platform/overview").then(setOverview);
  }, []);

  if (!overview) {
    return <p className="text-ink/60">Loading the platform…</p>;
  }

  const institutes = rows(overview.recent_institutes);

  return (
    <div>
      <PageHeader eyebrow="Platform" title="All institutes" action={<Link href="/platform/institutes/new" className="rounded-lg bg-mist px-4 py-2.5 text-sm text-palm-deep">New institute</Link>} />
      <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
        <Stat label="Institutes" value={String(overview.stats.institutes)} hint={`${overview.stats.active_institutes} active`} />
        <Stat label="Students" value={String(overview.stats.students)} />
        <Stat label="Commission this month" value={lkr(overview.stats.commission_this_month)} hint={`${overview.settings.commission_percent}% of class fees`} />
        <Stat label="Setup fees outstanding" value={lkr(overview.stats.onboarding_outstanding)} hint={`${lkr(overview.stats.onboarding_collected)} collected`} />
      </div>
      <div className="mt-8 overflow-hidden rounded-2xl border border-line bg-card">
        <table className="w-full text-left text-sm">
          <thead className="bg-paper text-ink/60">
            <tr>
              <th className="px-4 py-3 font-medium">Institute</th>
              <th className="px-4 py-3 font-medium">City</th>
              <th className="px-4 py-3 font-medium">Students</th>
              <th className="px-4 py-3 font-medium">Setup fee</th>
            </tr>
          </thead>
          <tbody>
            {institutes.map((institute) => (
              <tr key={institute.id} className="border-t border-line">
                <td className="px-4 py-3">
                  <Link href={`/platform/institutes/${institute.id}`} className="font-medium hover:underline">{institute.name}</Link>
                  <div className="text-ink/50">{institute.owner?.name}</div>
                </td>
                <td className="px-4 py-3">{institute.city ?? "—"}</td>
                <td className="px-4 py-3">{institute.students_count ?? 0}</td>
                <td className="px-4 py-3">
                  {institute.onboarding_paid_at ? <Badge>Paid</Badge> : <Badge tone="brass">{lkr(institute.onboarding_fee)} due</Badge>}
                </td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    </div>
  );
}
