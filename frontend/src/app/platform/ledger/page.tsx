"use client";

import { useEffect, useState } from "react";
import { PageHeader } from "@/components/ui";
import { api, rows } from "@/lib/api";
import { lkr } from "@/lib/format";

type Commission = {
  id: number;
  base_amount: string;
  percent: string;
  commission_amount: string;
  created_at: string;
  tenant?: { name: string };
  payment?: { student?: { full_name: string }; paid_on?: string };
};

export default function LedgerPage() {
  const [entries, setEntries] = useState<Commission[]>([]);

  useEffect(() => {
    api<{ data: Commission[] }>("/platform/commissions").then((page) => setEntries(rows(page)));
  }, []);

  const total = entries.reduce((sum, entry) => sum + Number(entry.commission_amount), 0);

  return (
    <div>
      <PageHeader eyebrow="Commission" title="Ledger" />
      <p className="mb-4 text-sm text-ink/60">This page shows the latest entries. Total on this page: {lkr(total)}.</p>
      <div className="overflow-hidden rounded-2xl border border-line bg-card">
        <table className="w-full text-left text-sm">
          <thead className="bg-paper text-ink/60">
            <tr>
              <th className="px-4 py-3 font-medium">Institute</th>
              <th className="px-4 py-3 font-medium">Student</th>
              <th className="px-4 py-3 font-medium">Class fee</th>
              <th className="px-4 py-3 font-medium">Rate</th>
              <th className="px-4 py-3 font-medium">Commission</th>
            </tr>
          </thead>
          <tbody>
            {entries.map((entry) => (
              <tr key={entry.id} className="border-t border-line">
                <td className="px-4 py-3">{entry.tenant?.name}</td>
                <td className="px-4 py-3">{entry.payment?.student?.full_name ?? "—"}</td>
                <td className="px-4 py-3">{lkr(entry.base_amount)}</td>
                <td className="px-4 py-3">{entry.percent}%</td>
                <td className="px-4 py-3">{lkr(entry.commission_amount)}</td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    </div>
  );
}
