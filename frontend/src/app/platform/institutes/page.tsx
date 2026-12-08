"use client";

import Link from "next/link";
import { useEffect, useState } from "react";
import { Badge, PageHeader, primaryLinkClass } from "@/components/ui";
import { api, rows } from "@/lib/api";
import { lkr } from "@/lib/format";
import type { Page, Tenant } from "@/lib/types";

export default function InstitutesPage() {
  const [institutes, setInstitutes] = useState<Tenant[]>([]);

  useEffect(() => {
    api<Page<Tenant>>("/platform/tenants").then((page) => setInstitutes(rows(page)));
  }, []);

  return (
    <div>
      <PageHeader eyebrow="Tenants" title="Institutes" action={<Link href="/platform/institutes/new" className={primaryLinkClass}>New institute</Link>} />
      <div className="grid gap-4">
        {institutes.map((institute) => (
          <Link key={institute.id} href={`/platform/institutes/${institute.id}`} className="rounded-lg border border-line bg-white p-5 shadow-sm hover:border-blue-700">
            <div className="flex flex-wrap items-start justify-between gap-3">
              <div>
                <h2 className="text-base font-semibold">{institute.name}</h2>
                <p className="text-sm text-ink/60">{institute.city ?? "No city"} · {institute.owner?.email}</p>
              </div>
              <div className="flex gap-2">
                <Badge tone={institute.status === "active" ? "moss" : "clay"}>{institute.status}</Badge>
                {institute.onboarding_paid_at ? <Badge>Setup paid</Badge> : <Badge tone="brass">{lkr(institute.onboarding_fee)} due</Badge>}
              </div>
            </div>
            <p className="mt-3 text-sm">{institute.students_count ?? 0} students</p>
          </Link>
        ))}
      </div>
    </div>
  );
}
