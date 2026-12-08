"use client";

import { QRCodeSVG } from "qrcode.react";
import { useParams } from "next/navigation";
import { useEffect, useState } from "react";
import { Button, Card, PageHeader } from "@/components/ui";
import { api } from "@/lib/api";
import { lkr, phone, schedule } from "@/lib/format";
import type { Student } from "@/lib/types";

export default function StudentPage() {
  const params = useParams<{ id: string }>();
  const [student, setStudent] = useState<Student | null>(null);

  useEffect(() => {
    api<{ data: Student }>(`/students/${params.id}`).then((result) => setStudent(result.data));
  }, [params.id]);

  if (!student) {
    return <p className="text-ink/60">Loading student…</p>;
  }

  return (
    <div>
      <div className="no-print">
        <PageHeader
          eyebrow={student.admission_number}
          title={student.full_name}
          action={<Button variant="ghost" onClick={() => window.print()}>Print cards</Button>}
        />
        <div className="mb-6 grid gap-4 md:grid-cols-3">
          <Card><p className="text-sm text-ink/60">Grade</p><p className="mt-1 text-lg">{student.grade}</p><p className="text-sm text-ink/50">{student.school}</p></Card>
          <Card><p className="text-sm text-ink/60">Parent</p><p className="mt-1 text-lg">{student.parent_name}</p><p className="text-sm text-ink/50">{phone(student.parent_phone)}</p></Card>
          <Card><p className="text-sm text-ink/60">Parent link</p><a className="mt-1 block break-all text-sm text-palm" href={student.portal_url}>{student.portal_url}</a></Card>
        </div>
        {student.notes ? <p className="mb-6 text-sm text-ink/70">{student.notes}</p> : null}
      </div>
      <div className="grid gap-4 md:grid-cols-2">
        {(student.enrollments ?? []).map((enrollment) => (
          <article key={enrollment.id} className="print-card overflow-hidden rounded-lg border border-slate-300 bg-white" style={{ width: "100%", maxWidth: 420 }}>
            <div className="flex items-center justify-between bg-slate-900 px-4 py-3 text-white">
              <div>
                <p className="text-base font-semibold">eInstitute</p>
                <p className="text-xs text-slate-300">{enrollment.class?.name}</p>
              </div>
              <span className="rounded-full bg-white/15 px-2.5 py-1 text-xs">{student.admission_number}</span>
            </div>
            <div className="grid grid-cols-[8.5rem_1fr] gap-4 p-4">
              <QRCodeSVG value={enrollment.qr_token} size={128} />
              <div>
                <h2 className="text-lg font-semibold leading-tight">{student.full_name}</h2>
                <p className="mt-1 text-sm">{student.grade} · {enrollment.class?.subject}</p>
                <p className="mt-2 text-sm text-ink/70">{enrollment.class ? schedule(enrollment.class.schedule_days, enrollment.class.start_time, enrollment.class.end_time) : ""}</p>
                <p className="mt-2 text-sm">{enrollment.discount_type === "none" ? lkr(enrollment.expected_fee) : `${enrollment.discount_type} card · ${lkr(enrollment.expected_fee)}`}</p>
              </div>
            </div>
          </article>
        ))}
      </div>
      {(student.enrollments ?? []).length === 0 ? <p className="text-ink/60">Not enrolled in a class yet. Open a class and add this student.</p> : null}
    </div>
  );
}
