"use client";

import { useEffect, useState } from "react";
import { Button, Field, PageHeader, Select, TextInput } from "@/components/ui";
import { api, rows } from "@/lib/api";
import { lkr, titleCase } from "@/lib/format";
import type { User } from "@/lib/types";

export default function TeachersPage() {
  const [teachers, setTeachers] = useState<User[]>([]);

  function load() {
    api<{ data: User[] }>("/teachers").then((result) => setTeachers(rows(result)));
  }

  useEffect(() => {
    load();
  }, []);

  async function submit(event: React.FormEvent<HTMLFormElement>) {
    event.preventDefault();
    const formElement = event.currentTarget;
    const form = new FormData(formElement);
    await api("/teachers", {
      method: "POST",
      body: JSON.stringify(Object.fromEntries(form.entries())),
    });
    formElement.reset();
    load();
  }

  return (
    <div>
      <PageHeader eyebrow="Shares" title="Teachers" />
      <div className="grid gap-6 lg:grid-cols-[1fr_20rem]">
        <div className="space-y-3">
          {teachers.map((teacher) => (
            <article key={teacher.id} className="rounded-2xl border border-line bg-card p-5">
              <h2 className="font-serif text-2xl">{teacher.name}</h2>
              <p className="text-sm text-ink/60">{teacher.email}</p>
              <p className="mt-2 text-sm">
                {teacher.payout_basis === "percentage" ? `${teacher.payout_rate}% of collected class fees` : `${lkr(teacher.payout_rate)} fixed`}
                {" · "}{teacher.classes_count ?? 0} classes
              </p>
            </article>
          ))}
        </div>
        <form onSubmit={submit} className="h-fit space-y-3 rounded-2xl border border-line bg-card p-5">
          <h2 className="font-serif text-2xl">Add a teacher</h2>
          <Field label="Name"><TextInput name="name" required /></Field>
          <Field label="Email"><TextInput name="email" type="email" required /></Field>
          <Field label="Phone"><TextInput name="phone" placeholder="077 123 4567" /></Field>
          <Field label="Password"><TextInput name="password" required minLength={8} defaultValue="password" /></Field>
          <Field label="Payout">
            <Select name="payout_basis" defaultValue="percentage">
              <option value="percentage">Percentage of fees</option>
              <option value="fixed">Fixed amount</option>
            </Select>
          </Field>
          <Field label="Rate"><TextInput name="payout_rate" type="number" min="0" step="0.01" required placeholder="60 or 20000" /></Field>
          <Button type="submit">Save teacher</Button>
          <p className="text-xs text-ink/50">{titleCase("percentage")} uses the rate as a percent. Fixed uses it as LKR for the period.</p>
        </form>
      </div>
    </div>
  );
}
