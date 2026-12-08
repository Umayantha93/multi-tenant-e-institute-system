"use client";

import { useEffect, useState } from "react";
import { Button, Card, Field, PageHeader, Select } from "@/components/ui";
import { api, rows } from "@/lib/api";
import { lkr, monthStartInput, titleCase, todayInput } from "@/lib/format";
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

type Preview = { collected_amount: string; payout_amount: string; basis: string | null; rate: string | null };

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
      <PageHeader eyebrow="Teachers" title="Payouts" />
      {manager ? (
        <form onSubmit={calculate} className="mb-6 grid gap-3 rounded-2xl border border-line bg-card p-5 md:grid-cols-4">
          <Field label="Teacher">
            <Select name="teacher_id" required defaultValue="">
              <option value="" disabled>Choose</option>
              {teachers.map((teacher) => <option key={teacher.id} value={teacher.id}>{teacher.name}</option>)}
            </Select>
          </Field>
          <Field label="From"><input name="period_start" type="date" defaultValue={monthStartInput()} className="w-full rounded-lg border border-line bg-card px-3 py-2.5" required /></Field>
          <Field label="To"><input name="period_end" type="date" defaultValue={todayInput()} className="w-full rounded-lg border border-line bg-card px-3 py-2.5" required /></Field>
          <div className="flex items-end gap-2">
            <Button type="submit" name="intent" value="preview" variant="ghost">Preview</Button>
            <Button type="submit" name="intent" value="save">Save</Button>
          </div>
        </form>
      ) : null}
      {preview ? (
        <Card className="mb-6">
          <p>Collected {lkr(preview.collected_amount)}</p>
          <p className="font-serif text-3xl">{lkr(preview.payout_amount)}</p>
          <p className="text-sm text-ink/60">{titleCase(preview.basis)} · {preview.rate}</p>
        </Card>
      ) : null}
      <div className="space-y-3">
        {payouts.map((payout) => (
          <article key={payout.id} className="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-line bg-card p-5">
            <div>
              <h2 className="font-medium">{payout.teacher?.name}</h2>
              <p className="text-sm text-ink/60">{payout.period_start} to {payout.period_end} · collected {lkr(payout.collected_amount)}</p>
            </div>
            <div className="text-right">
              <p className="font-serif text-2xl">{lkr(payout.payout_amount)}</p>
              {payout.status === "pending" && manager ? (
                <Button variant="brass" onClick={async () => {
                  await api(`/payouts/${payout.id}/pay`, { method: "POST", body: JSON.stringify({}) });
                  load();
                }}>Mark paid</Button>
              ) : <p className="text-sm text-ink/60">{payout.status}</p>}
            </div>
          </article>
        ))}
      </div>
    </div>
  );
}
