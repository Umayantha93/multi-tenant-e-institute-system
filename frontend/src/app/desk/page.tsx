"use client";

import Link from "next/link";
import { useEffect, useState } from "react";
import { Card, PageHeader, Stat } from "@/components/ui";
import { api } from "@/lib/api";
import { clock, days, lkr } from "@/lib/format";
import type { Dashboard } from "@/lib/types";

export default function DeskHome() {
  const [desk, setDesk] = useState<Dashboard | null>(null);

  useEffect(() => {
    api<Dashboard>("/dashboard").then(setDesk);
  }, []);

  if (!desk) {
    return <p className="text-ink/60">Loading today…</p>;
  }

  return (
    <div>
      <PageHeader eyebrow={desk.institute.city ?? "Today"} title={desk.institute.name} />
      <div className="grid gap-4 md:grid-cols-3">
        <Stat label="Present today" value={String(desk.today_attendance)} hint={`${desk.attendance_rate}% attendance this month`} />
        <Stat label="Collected today" value={lkr(desk.income_today)} hint={`${lkr(desk.income_month)} this month`} />
        <Stat label="Arrears" value={lkr(desk.arrears)} hint={`${desk.students} active students`} />
      </div>
      <div className="mt-4 grid gap-4 md:grid-cols-3">
        <Stat label="Teacher share" value={lkr(desk.teacher_share_month)} hint="Class fees this month" />
        {desk.institute_net_month != null ? <Stat label="Institute keeps" value={lkr(desk.institute_net_month)} hint="After the platform commission" /> : null}
        {desk.commission_month != null ? <Stat label="Platform commission" value={lkr(desk.commission_month)} hint="Taken from the institute share" /> : null}
      </div>
      <div className="mt-8 grid items-start gap-6 lg:grid-cols-2">
        <Card>
          <div className="mb-4 flex items-center justify-between">
            <h2 className="text-base font-semibold">On today</h2>
            <Link href="/desk/attendance" className="text-sm text-palm">Mark attendance</Link>
          </div>
          {desk.today_classes.length === 0 ? <p className="text-sm text-ink/60">No classes on the timetable today.</p> : null}
          <ul className="space-y-3">
            {desk.today_classes.map((item) => (
              <li key={item.id} className="flex items-center justify-between border-t border-line pt-3">
                <div>
                  <p className="font-medium">{item.name}</p>
                  <p className="text-sm text-ink/60">{days(item.schedule_days)} · {clock(item.start_time)} · {item.teacher?.name ?? "No teacher"}</p>
                </div>
                <Link href={`/desk/classes/${item.id}`} className="text-sm text-palm">Open</Link>
              </li>
            ))}
          </ul>
        </Card>
        <Card>
          <div className="mb-4 flex items-center justify-between">
            <h2 className="text-base font-semibold">Latest fees</h2>
            <Link href="/desk/fees" className="text-sm text-palm">Record a fee</Link>
          </div>
          {desk.recent_payments.length === 0 ? <p className="text-sm text-ink/60">No payments yet.</p> : null}
          <ul className="space-y-3">
            {desk.recent_payments.map((payment) => (
              <li key={payment.id} className="flex items-center justify-between border-t border-line pt-3">
                <div>
                  <p className="font-medium">{payment.student?.full_name}</p>
                  <p className="text-sm text-ink/60">{payment.class?.name ?? payment.fee_kind} · {payment.paid_on}</p>
                </div>
                <p>{lkr(payment.amount)}</p>
              </li>
            ))}
          </ul>
        </Card>
      </div>
    </div>
  );
}
