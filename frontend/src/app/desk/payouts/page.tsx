"use client";

import { useEffect, useState } from "react";
import { Button, Card, Field, PageHeader, Select, TextInput } from "@/components/ui";
import { api, rows } from "@/lib/api";
import { classFormat, lkr, monthStartInput, todayInput } from "@/lib/format";
import { useAuth } from "@/lib/auth";
import type { User } from "@/lib/types";

type Payout = {
  id: number;
  period_start: string;
  period_end: string;
  collected_amount: string;
  payout_amount: string;
  status: string;
  teacher?: User;
};

type ClassLine = {
  id: number | null;
  name: string;
  grade: string | null;
  format: string | null;
  teacher_percent: string;
  collected_amount: string;
  teacher_amount: string;
  institute_net: string;
  platform_amount: string;
};

type Preview = {
  collected_amount: string;
  payout_amount: string;
  institute_net: string;
  platform_amount: string;
  classes: ClassLine[];
};

export default function PayoutsPage() {
  const { user } = useAuth();
  const [teachers, setTeachers] = useState<User[]>([]);
  const [payouts, setPayouts] = useState<Payout[]>([]);
  const [preview, setPreview] = useState<Preview | null>(null);
  const manager = user && ["owner", "admin"].includes(user.role);

  function load() {
    api<{ data: Payout[] }>("/payouts").then((result) => setPayouts(rows(result)));
    if (manager) {
      api<{ data: User[] }>("/teachers").then((result) => setTeachers(rows(result)));
    }
  }

  useEffect(() => {
    load();
  }, [manager]);

  async function calculate(event: React.FormEvent<HTMLFormElement>) {
    event.preventDefault();
    const form = new FormData(event.currentTarget);
    const save = (event.nativeEvent as SubmitEvent).submitter?.getAttribute("value") === "save";
    const body = {
      teacher_id: Number(form.get("teacher_id")),
      period_start: form.get("period_start"),
      period_end: form.get("period_end"),
    };

    if (!save) {
      setPreview(await api<Preview>("/payouts/preview", { method: "POST", body: JSON.stringify(body) }));
      return;
    }

    await api("/payouts", { method: "POST", body: JSON.stringify(body) });
    setPreview(null);
    load();
  }

  return (
    <div>
      <PageHeader eyebrow="From each class" title="Payouts" />
      <p className="mb-4 max-w-3xl text-sm text-slate-600">
        The payout is the sum of that teacher’s percentage on each class fee collected in the period. A hall class and a group class keep their own rates.
      </p>
      {manager ? (
        <form onSubmit={calculate} className="mb-6 grid gap-3 rounded-lg border border-line bg-white p-5 shadow-sm md:grid-cols-4">
          <Field label="Teacher">
            <Select name="teacher_id" required defaultValue="">
              <option value="" disabled>Choose</option>
              {teachers.map((teacher) => <option key={teacher.id} value={teacher.id}>{teacher.name}</option>)}
            </Select>
          </Field>
          <Field label="From"><TextInput name="period_start" type="date" defaultValue={monthStartInput()} required /></Field>
          <Field label="To"><TextInput name="period_end" type="date" defaultValue={todayInput()} required /></Field>
          <div className="flex items-end gap-2">
            <Button type="submit" name="intent" value="preview" variant="ghost">Preview</Button>
            <Button type="submit" name="intent" value="save">Save</Button>
          </div>
        </form>
      ) : null}
      {preview ? (
        <Card className="mb-6">
          <div className="grid gap-4 sm:grid-cols-3">
            <div><p className="text-sm text-slate-500">Teacher</p><p className="text-2xl font-semibold tabular-nums">{lkr(preview.payout_amount)}</p></div>
            <div><p className="text-sm text-slate-500">Institute keeps</p><p className="text-2xl font-semibold tabular-nums">{lkr(preview.institute_net)}</p></div>
            <div><p className="text-sm text-slate-500">Platform</p><p className="text-2xl font-semibold tabular-nums">{lkr(preview.platform_amount)}</p></div>
          </div>
          <p className="mt-2 text-sm text-slate-500">Collected {lkr(preview.collected_amount)} in class fees.</p>
          <table className="mt-4 w-full text-left text-sm">
            <thead className="text-xs font-medium uppercase tracking-wide text-slate-500">
              <tr>
                <th className="py-2">Class</th>
                <th className="py-2">Rate</th>
                <th className="py-2 text-right">Collected</th>
                <th className="py-2 text-right">Teacher</th>
              </tr>
            </thead>
            <tbody>
              {preview.classes.map((item) => (
                <tr key={`${item.id}-${item.name}`} className="border-t border-line">
                  <td className="py-2">{item.name}<div className="text-slate-500">{item.grade} · {classFormat(item.format)}</div></td>
                  <td className="py-2 tabular-nums">{item.teacher_percent}%</td>
                  <td className="py-2 text-right tabular-nums">{lkr(item.collected_amount)}</td>
                  <td className="py-2 text-right tabular-nums">{lkr(item.teacher_amount)}</td>
                </tr>
              ))}
            </tbody>
          </table>
        </Card>
      ) : null}
      <div className="space-y-3">
        {payouts.map((payout) => (
          <article key={payout.id} className="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-line bg-white p-5 shadow-sm">
            <div>
              <h2 className="font-medium">{payout.teacher?.name}</h2>
              <p className="text-sm text-slate-500">{payout.period_start} to {payout.period_end} · collected {lkr(payout.collected_amount)}</p>
            </div>
            <div className="text-right">
              <p className="text-xl font-semibold tabular-nums">{lkr(payout.payout_amount)}</p>
              {payout.status === "pending" && manager ? (
                <Button variant="brass" onClick={async () => {
                  await api(`/payouts/${payout.id}/pay`, { method: "POST", body: JSON.stringify({}) });
                  load();
                }}>Mark paid</Button>
              ) : <p className="text-sm text-slate-500">{payout.status}</p>}
            </div>
          </article>
        ))}
      </div>
    </div>
  );
}
