"use client";

import Link from "next/link";
import { useParams } from "next/navigation";
import { useEffect, useState } from "react";
import { Button, Field, Notice, PageHeader, Select } from "@/components/ui";
import { api, ApiError, rows } from "@/lib/api";
import { useAuth } from "@/lib/auth";
import { classFormat, lkr, titleCase } from "@/lib/format";
import type { ClassBatch, Page, Student } from "@/lib/types";

export default function ClassPage() {
  const params = useParams<{ id: string }>();
  const { user } = useAuth();
  const [item, setItem] = useState<ClassBatch | null>(null);
  const [students, setStudents] = useState<Student[]>([]);
  const [error, setError] = useState<string | null>(null);

  function load() {
    api<{ data: ClassBatch }>(`/classes/${params.id}`).then((result) => setItem(result.data));
  }

  useEffect(() => {
    load();
    api<Page<Student>>("/students?status=active").then((page) => setStudents(rows(page)));
  }, [params.id]);

  async function enroll(event: React.FormEvent<HTMLFormElement>) {
    event.preventDefault();
    const form = new FormData(event.currentTarget);
    setError(null);

    try {
      await api(`/classes/${params.id}/enrollments`, {
        method: "POST",
        body: JSON.stringify({
          student_id: Number(form.get("student_id")),
          discount_type: form.get("discount_type"),
          discount_value: form.get("discount_value") || 0,
        }),
      });
      load();
    } catch (caught) {
      setError(caught instanceof ApiError ? caught.message : "Could not enrol the student.");
    }
  }

  if (!item) {
    return <p className="text-ink/60">Loading class…</p>;
  }

  return (
    <div>
      <PageHeader eyebrow={`${item.subject} · ${item.grade}`} title={item.name} />
      <p className="mb-6 text-sm text-slate-600">{classFormat(item.format)} · {lkr(item.fee_amount)} {item.fee_cadence === "monthly" ? "per month" : "per class"} · teacher {item.teacher_percent}% · institute {item.institute_percent}% · {item.teacher?.name ?? "No teacher"}</p>
      {error ? <div className="mb-4"><Notice>{error}</Notice></div> : null}
      {user && ["owner", "admin"].includes(user.role) ? (
        <form onSubmit={enroll} className="mb-6 grid gap-3 rounded-2xl border border-line bg-card p-5 md:grid-cols-[1fr_10rem_8rem_auto]">
        <Field label="Student">
          <Select name="student_id" required defaultValue="">
            <option value="" disabled>Choose a student</option>
            {students.map((student) => <option key={student.id} value={student.id}>{student.full_name} · {student.admission_number}</option>)}
          </Select>
        </Field>
        <Field label="Card">
          <Select name="discount_type" defaultValue="none">
            <option value="none">Full</option>
            <option value="half">Half</option>
            <option value="free">Free</option>
            <option value="percent">Percent off</option>
            <option value="amount">Amount off</option>
          </Select>
        </Field>
        <Field label="Value"><input name="discount_value" className="w-full rounded-lg border border-line bg-card px-3 py-2.5" placeholder="0" /></Field>
        <div className="self-end"><Button type="submit">Enrol</Button></div>
      </form>
      ) : null}
      <div className="overflow-hidden rounded-2xl border border-line bg-card">
        <table className="w-full text-left text-sm">
          <thead className="bg-paper text-ink/60">
            <tr>
              <th className="px-4 py-3 font-medium">Student</th>
              <th className="px-4 py-3 font-medium">Card</th>
              <th className="px-4 py-3 font-medium">Fee</th>
              <th className="px-4 py-3 font-medium">Status</th>
            </tr>
          </thead>
          <tbody>
            {(item.enrollments ?? []).map((enrollment) => (
              <tr key={enrollment.id} className="border-t border-line">
                <td className="px-4 py-3">
                  <Link href={`/desk/students/${enrollment.student?.id}`} className="font-medium hover:underline">{enrollment.student?.full_name}</Link>
                  <div className="text-ink/50">{enrollment.student?.admission_number}</div>
                </td>
                <td className="px-4 py-3">{titleCase(enrollment.discount_type)}</td>
                <td className="px-4 py-3">{lkr(enrollment.expected_fee)}</td>
                <td className="px-4 py-3">{enrollment.status}</td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    </div>
  );
}
