"use client";

import { useEffect, useState } from "react";
import { Button, Card, Field, Notice, PageHeader, Select, TextInput } from "@/components/ui";
import { api, ApiError, fieldError, rows } from "@/lib/api";
import { lkr, titleCase, todayInput } from "@/lib/format";
import type { FeePayment, Page, Student } from "@/lib/types";

type DayEnd = {
  total: string;
  attendance: number;
  by_method: { method: string; amount: string }[];
};

export default function FeesPage() {
  const [students, setStudents] = useState<Student[]>([]);
  const [payments, setPayments] = useState<FeePayment[]>([]);
  const [day, setDay] = useState<DayEnd | null>(null);
  const [error, setError] = useState<unknown>(null);
  const [studentId, setStudentId] = useState("");
  const [chosen, setChosen] = useState<Student | null>(null);

  function load() {
    api<Page<Student>>("/students?status=active").then((page) => setStudents(rows(page)));
    api<Page<FeePayment>>("/payments").then((page) => setPayments(rows(page)));
    api<DayEnd>(`/reports/day-end?date=${todayInput()}`).then(setDay).catch(() => setDay(null));
  }

  useEffect(() => {
    load();
  }, []);

  useEffect(() => {
    if (!studentId) {
      setChosen(null);
      return;
    }

    api<{ data: Student }>(`/students/${studentId}`).then((result) => setChosen(result.data));
  }, [studentId]);

  async function submit(event: React.FormEvent<HTMLFormElement>) {
    event.preventDefault();
    const formElement = event.currentTarget;
    const form = new FormData(formElement);
    setError(null);

    try {
      await api("/payments", {
        method: "POST",
        body: JSON.stringify({
          student_id: Number(form.get("student_id")),
          enrollment_id: form.get("enrollment_id") ? Number(form.get("enrollment_id")) : null,
          fee_kind: form.get("fee_kind"),
          amount: form.get("amount"),
          method: form.get("method"),
          reference: form.get("reference"),
          notes: form.get("notes"),
          paid_on: form.get("paid_on"),
        }),
      });
      formElement.reset();
      setStudentId("");
      load();
    } catch (caught) {
      setError(caught);
    }
  }

  return (
    <div>
      <PageHeader eyebrow="Cash desk" title="Fees" />
      {day ? (
        <div className="mb-6 grid gap-4 md:grid-cols-3">
          <Card><p className="text-sm text-slate-500">Today</p><p className="mt-1 text-2xl font-semibold tabular-nums">{lkr(day.total)}</p></Card>
          <Card><p className="text-sm text-slate-500">Cash</p><p className="mt-1 text-2xl font-semibold tabular-nums">{lkr(day.by_method.find((row) => row.method === "cash")?.amount)}</p></Card>
          <Card><p className="text-sm text-slate-500">Present today</p><p className="mt-1 text-2xl font-semibold tabular-nums">{day.attendance}</p></Card>
        </div>
      ) : null}
      <form onSubmit={submit} className="mb-8 grid gap-4 rounded-lg border border-line bg-white p-5 shadow-sm md:grid-cols-2">
        {error instanceof ApiError ? <div className="md:col-span-2"><Notice>{error.message}</Notice></div> : null}
        <Field label="Student" error={fieldError(error, "student_id")}>
          <Select name="student_id" required value={studentId} onChange={(event) => setStudentId(event.target.value)}>
            <option value="">Choose</option>
            {students.map((student) => <option key={student.id} value={student.id}>{student.full_name}</option>)}
          </Select>
        </Field>
        <Field label="Class card">
          <Select name="enrollment_id" defaultValue="">
            <option value="">Not a class fee</option>
            {(chosen?.enrollments ?? []).map((enrollment) => (
              <option key={enrollment.id} value={enrollment.id}>{enrollment.class?.name ?? "Class"}</option>
            ))}
          </Select>
        </Field>
        <Field label="Kind">
          <Select name="fee_kind" defaultValue="class">
            <option value="class">Class fee</option>
            <option value="ac">A/C fee</option>
            <option value="tute">Tute</option>
            <option value="other">Other</option>
          </Select>
        </Field>
        <Field label="Amount (LKR)" error={fieldError(error, "amount")}><TextInput name="amount" type="number" min="0" step="0.01" required /></Field>
        <Field label="Method">
          <Select name="method" defaultValue="cash">
            <option value="cash">Cash</option>
            <option value="bank_slip">Bank slip</option>
          </Select>
        </Field>
        <Field label="Slip reference" error={fieldError(error, "reference")}><TextInput name="reference" /></Field>
        <Field label="Paid on"><TextInput name="paid_on" type="date" defaultValue={todayInput()} /></Field>
        <Field label="Notes"><TextInput name="notes" /></Field>
        <div className="md:col-span-2"><Button type="submit">Record payment</Button></div>
      </form>
      <div className="overflow-x-auto rounded-lg border border-line bg-white shadow-sm">
        <table className="w-full min-w-[48rem] text-left text-sm">
          <thead className="border-b border-line bg-slate-50 text-xs font-medium uppercase tracking-wide text-slate-500">
            <tr>
              <th className="px-4 py-3">Student</th>
              <th className="px-4 py-3">Fee</th>
              <th className="px-4 py-3">Method</th>
              <th className="px-4 py-3">Amount</th>
              <th className="px-4 py-3">Teacher</th>
              <th className="px-4 py-3">Institute</th>
              <th className="px-4 py-3">Platform</th>
            </tr>
          </thead>
          <tbody>
            {payments.map((payment) => (
              <tr key={payment.id} className="border-t border-line">
                <td className="px-4 py-3">{payment.student?.full_name}<div className="text-slate-500">{payment.paid_on}</div></td>
                <td className="px-4 py-3">{payment.class?.name ?? titleCase(payment.fee_kind)}</td>
                <td className="px-4 py-3">{titleCase(payment.method)}</td>
                <td className="px-4 py-3 tabular-nums">{lkr(payment.amount)}</td>
                <td className="px-4 py-3 tabular-nums">{payment.share ? `${lkr(payment.share.teacher_amount)} · ${payment.share.teacher_percent}%` : "—"}</td>
                <td className="px-4 py-3 tabular-nums">{payment.share ? lkr(payment.share.institute_net) : "—"}</td>
                <td className="px-4 py-3 tabular-nums">{payment.commission ? lkr(payment.commission.commission_amount) : "—"}</td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    </div>
  );
}
