"use client";

import { useEffect, useState } from "react";
import { PageHeader, Stat } from "@/components/ui";
import { api } from "@/lib/api";
import { classFormat, lkr, phone, titleCase } from "@/lib/format";
import type { Report } from "@/lib/types";

export default function ReportsPage() {
  const [report, setReport] = useState<Report | null>(null);
  const [error, setError] = useState<string | null>(null);

  useEffect(() => {
    api<Report>("/reports").then(setReport).catch((caught: unknown) => {
      setError(caught instanceof Error ? caught.message : "The report could not be loaded.");
    });
  }, []);

  if (error) {
    return <p className="text-clay">{error}</p>;
  }

  if (!report) {
    return <p className="text-ink/60">Preparing the month…</p>;
  }

  return (
    <div>
      <PageHeader eyebrow="This month" title={report.label} />
      <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
        <Stat label="Attendance" value={`${report.attendance_rate}%`} />
        <Stat label="Income" value={lkr(report.income)} />
        <Stat label="Arrears" value={lkr(report.arrears)} hint={`Expected ${lkr(report.expected)}`} />
        <Stat label="New students" value={String(report.new_students)} hint={`${report.students} active`} />
      </div>
      <div className="mt-4 grid gap-4 md:grid-cols-3">
        <Stat label="Teacher share" value={lkr(report.teacher_share)} hint="From each class percentage" />
        {report.institute_net != null ? <Stat label="Institute keeps" value={lkr(report.institute_net)} hint="After the platform commission" /> : null}
        {report.commission != null ? <Stat label="Platform commission" value={lkr(report.commission)} hint="Taken from the institute share" /> : null}
      </div>
      <div className="mt-8 grid gap-6 lg:grid-cols-2">
        <section>
          <h2 className="mb-3 text-base font-semibold">Still to collect</h2>
          <div className="overflow-hidden rounded-2xl border border-line bg-card">
            <table className="w-full text-left text-sm">
              <tbody>
                {report.arrears_list.length === 0 ? <tr><td className="px-4 py-6 text-ink/60">No arrears this month.</td></tr> : null}
                {report.arrears_list.map((row) => (
                  <tr key={`${row.student_id}-${row.class_id}`} className="border-t border-line">
                    <td className="px-4 py-3">{row.student_name}<div className="text-ink/50">{row.class_name} · {phone(row.parent_phone)}</div></td>
                    <td className="px-4 py-3 text-right">{lkr(row.balance)}</td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </section>
        <section>
          <h2 className="mb-3 text-base font-semibold">By class</h2>
          <div className="space-y-3">
            {report.classes.map((item) => (
              <article key={item.id} className="rounded-2xl border border-line bg-card p-4">
                <div className="flex justify-between gap-3">
                  <h3 className="font-medium">{item.name}</h3>
                  <span>{item.attendance_rate}%</span>
                </div>
                <p className="text-sm text-slate-500">{classFormat(item.format)} · {item.grade} · {item.teacher ?? "No teacher"} · {item.students} students</p>
                <p className="text-sm text-slate-600">{lkr(item.collected)} collected · teacher {item.teacher_percent}% ({lkr(item.teacher_amount)}) · institute keeps {lkr(item.institute_net)}</p>
              </article>
            ))}
            <article className="rounded-2xl border border-line bg-card p-4">
              <h3 className="font-medium">By method</h3>
              {report.income_by_method.map((row) => (
                <p key={row.method} className="text-sm text-ink/70">{titleCase(row.method)} · {lkr(row.amount)}</p>
              ))}
            </article>
          </div>
        </section>
      </div>
    </div>
  );
}
