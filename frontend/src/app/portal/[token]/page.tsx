"use client";

import { useParams } from "next/navigation";
import { useEffect, useState } from "react";
import { days, lkr, phone, schedule } from "@/lib/format";

type Portal = {
  student: { full_name: string; admission_number: string; grade: string; school?: string | null };
  institute: { name: string; phone?: string | null; city?: string | null; brand_color: string };
  month: string;
  classes: {
    name: string;
    subject: string;
    schedule_days: string[];
    start_time: string;
    end_time?: string | null;
    location?: string | null;
    expected: string;
    paid: string;
    balance: string;
    sessions_this_month: number;
  }[];
  attendance: { date: string; class?: string | null }[];
};

export default function PortalPage() {
  const params = useParams<{ token: string }>();
  const [portal, setPortal] = useState<Portal | null>(null);
  const [missing, setMissing] = useState(false);

  useEffect(() => {
    fetch(`${process.env.NEXT_PUBLIC_API_URL}/portal/${params.token}`, { headers: { Accept: "application/json" } })
      .then(async (response) => {
        if (!response.ok) {
          setMissing(true);
          return;
        }

        setPortal(await response.json());
      })
      .catch(() => setMissing(true));
  }, [params.token]);

  if (missing) {
    return <main className="mx-auto max-w-lg px-6 py-20"><h1 className="text-2xl font-semibold">This link is not active.</h1><p className="mt-3 text-slate-600">Ask the institute for a new parent link.</p></main>;
  }

  if (!portal) {
    return <p className="p-10 text-ink/60">Opening the record…</p>;
  }

  return (
    <main className="mx-auto max-w-3xl px-5 py-10">
      <p className="text-xs uppercase tracking-[0.18em]" style={{ color: portal.institute.brand_color }}>{portal.institute.name}</p>
      <h1 className="mt-2 text-3xl font-semibold tracking-tight">{portal.student.full_name}</h1>
      <p className="mt-2 text-ink/70">{portal.student.admission_number} · {portal.student.grade}{portal.student.school ? ` · ${portal.student.school}` : ""}</p>
      <p className="mt-1 text-sm text-ink/60">{portal.institute.city} · {phone(portal.institute.phone)} · {portal.month}</p>
      <section className="mt-8 space-y-4">
        {portal.classes.map((item) => (
          <article key={item.name} className="rounded-2xl border border-line bg-card p-5">
            <div className="flex flex-wrap items-start justify-between gap-3">
              <div>
                <h2 className="text-base font-semibold">{item.name}</h2>
                <p className="text-sm text-ink/60">{schedule(item.schedule_days, item.start_time, item.end_time)}{item.location ? ` · ${item.location}` : ""}</p>
              </div>
              <p className="text-right text-sm">{Number(item.balance) > 0 ? <span className="text-clay">{lkr(item.balance)} due</span> : <span className="text-palm">Settled</span>}</p>
            </div>
            <p className="mt-3 text-sm text-ink/70">Expected {lkr(item.expected)} · paid {lkr(item.paid)} · {item.sessions_this_month} classes attended · {days(item.schedule_days)}</p>
          </article>
        ))}
      </section>
      <section className="mt-8">
        <h2 className="text-base font-semibold">Recent attendance</h2>
        <ul className="mt-3 divide-y divide-line rounded-2xl border border-line bg-card">
          {portal.attendance.length === 0 ? <li className="px-4 py-6 text-ink/60">No attendance in the last 30 days.</li> : null}
          {portal.attendance.map((row) => (
            <li key={`${row.date}-${row.class}`} className="flex justify-between px-4 py-3 text-sm">
              <span>{row.class}</span>
              <span className="text-ink/60">{row.date}</span>
            </li>
          ))}
        </ul>
      </section>
    </main>
  );
}
