"use client";

import { useEffect, useState } from "react";
import { Button, Card, Field, Notice, PageHeader, Select, TextInput } from "@/components/ui";
import { api, rows } from "@/lib/api";
import { lkr } from "@/lib/format";
import type { Tenant, User } from "@/lib/types";

export default function SettingsPage() {
  const [institute, setInstitute] = useState<Tenant | null>(null);
  const [commission, setCommission] = useState("");
  const [staff, setStaff] = useState<User[]>([]);
  const [saved, setSaved] = useState(false);

  function loadStaff() {
    api<{ data: User[] }>("/staff").then((result) => setStaff(rows(result)));
  }

  useEffect(() => {
    api<{ institute: Tenant; commission_percent: string }>("/settings").then((result) => {
      setInstitute(result.institute);
      setCommission(result.commission_percent);
    });
    loadStaff();
  }, []);

  async function save(event: React.FormEvent<HTMLFormElement>) {
    event.preventDefault();
    const form = new FormData(event.currentTarget);
    const result = await api<{ institute: Tenant }>("/settings", {
      method: "PUT",
      body: JSON.stringify(Object.fromEntries(form.entries())),
    });
    setInstitute(result.institute);
    setSaved(true);
  }

  async function addStaff(event: React.FormEvent<HTMLFormElement>) {
    event.preventDefault();
    const formElement = event.currentTarget;
    const form = new FormData(formElement);
    await api("/staff", { method: "POST", body: JSON.stringify(Object.fromEntries(form.entries())) });
    formElement.reset();
    loadStaff();
  }

  if (!institute) {
    return <p className="text-ink/60">Loading institute…</p>;
  }

  return (
    <div className="grid gap-6 lg:grid-cols-2">
      <div>
        <PageHeader eyebrow="Branding" title="Institute" />
        {saved ? <div className="mb-4"><Notice tone="success">Saved.</Notice></div> : null}
        <form onSubmit={save} className="space-y-3">
          <Field label="Name"><TextInput name="name" defaultValue={institute.name} required /></Field>
          <Field label="City"><TextInput name="city" defaultValue={institute.city ?? ""} /></Field>
          <Field label="Address"><TextInput name="address" defaultValue={institute.address ?? ""} /></Field>
          <Field label="Phone"><TextInput name="phone" defaultValue={institute.phone ?? ""} /></Field>
          <Field label="Email"><TextInput name="email" defaultValue={institute.email ?? ""} /></Field>
          <Field label="Brand colour"><TextInput name="brand_color" defaultValue={institute.brand_color} required /></Field>
          <Button type="submit">Save institute</Button>
        </form>
        <p className="mt-4 text-sm text-slate-600">Platform commission on class fees is {commission}%. It is taken from the institute’s share of each class. Teacher and institute percentages are set on the class and add up to 100%. Setup fee on file: {lkr(institute.onboarding_fee)} {institute.onboarding_paid_at ? "(paid)" : "(unpaid)"}.</p>
      </div>
      <div>
        <h2 className="mb-4 text-lg font-semibold">Staff</h2>
        <ul className="mb-4 space-y-2">
          {staff.map((person) => (
            <li key={person.id} className="flex justify-between rounded-xl border border-line bg-card px-4 py-3 text-sm">
              <span>{person.name}<span className="block text-ink/50">{person.email}</span></span>
              <span className="text-ink/60">{person.role.replaceAll("_", " ")}</span>
            </li>
          ))}
        </ul>
        <Card>
          <form onSubmit={addStaff} className="space-y-3">
            <Field label="Name"><TextInput name="name" required /></Field>
            <Field label="Email"><TextInput name="email" type="email" required /></Field>
            <Field label="Password"><TextInput name="password" required minLength={8} defaultValue="password" /></Field>
            <Field label="Role">
              <Select name="role" defaultValue="cashier">
                <option value="cashier">Cashier</option>
                <option value="admin">Admin</option>
                <option value="teacher">Teacher</option>
              </Select>
            </Field>
            <Button type="submit">Add staff</Button>
          </form>
        </Card>
      </div>
    </div>
  );
}
