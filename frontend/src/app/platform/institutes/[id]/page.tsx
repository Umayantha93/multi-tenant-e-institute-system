"use client";

import { useParams } from "next/navigation";
import { useEffect, useState } from "react";
import { Badge, Button, Card, Notice, PageHeader, Select, TextInput } from "@/components/ui";
import { api } from "@/lib/api";
import { lkr, phone, titleCase } from "@/lib/format";
import type { Tenant } from "@/lib/types";

export default function InstituteDetailPage() {
  const params = useParams<{ id: string }>();
  const [institute, setInstitute] = useState<Tenant | null>(null);
  const [message, setMessage] = useState<string | null>(null);

  function load() {
    api<{ data: Tenant }>(`/platform/tenants/${params.id}`).then((result) => setInstitute(result.data));
  }

  useEffect(() => {
    load();
  }, [params.id]);

  if (!institute) {
    return <p className="text-ink/60">Loading institute…</p>;
  }

  async function setStatus(status: "active" | "suspended") {
    const updated = await api<{ data: Tenant }>(`/platform/tenants/${institute!.id}`, {
      method: "PATCH",
      body: JSON.stringify({ status }),
    });
    setInstitute(updated.data);
  }

  async function recordFee(event: React.FormEvent<HTMLFormElement>) {
    event.preventDefault();
    const form = new FormData(event.currentTarget);
    const updated = await api<{ data: Tenant }>(`/platform/tenants/${institute!.id}/onboarding-payment`, {
      method: "POST",
      body: JSON.stringify({ method: form.get("method"), reference: form.get("reference") }),
    });
    setInstitute(updated.data);
    setMessage("Setup fee recorded.");
  }

  return (
    <div className="space-y-6">
      <PageHeader
        eyebrow={institute.city ?? "Institute"}
        title={institute.name}
        action={
          institute.status === "active" ? (
            <Button variant="danger" onClick={() => setStatus("suspended")}>Suspend</Button>
          ) : (
            <Button onClick={() => setStatus("active")}>Reactivate</Button>
          )
        }
      />
      {message ? <Notice>{message}</Notice> : null}
      <div className="grid gap-4 md:grid-cols-3">
        <Card>
          <p className="text-sm text-ink/60">Owner</p>
          <p className="mt-2 text-lg">{institute.owner?.name}</p>
          <p className="text-sm text-ink/60">{institute.owner?.email}</p>
        </Card>
        <Card>
          <p className="text-sm text-ink/60">Contact</p>
          <p className="mt-2">{phone(institute.phone)}</p>
          <p className="text-sm text-ink/60">{institute.address}</p>
        </Card>
        <Card>
          <p className="text-sm text-ink/60">Status</p>
          <div className="mt-2"><Badge tone={institute.status === "active" ? "moss" : "clay"}>{institute.status}</Badge></div>
          <p className="mt-2 text-sm">{institute.students_count ?? 0} students</p>
        </Card>
      </div>
      <Card>
        <h2 className="text-base font-semibold">Setup fee · {lkr(institute.onboarding_fee)}</h2>
        {institute.onboarding_paid_at ? (
          <p className="mt-2 text-sm text-ink/70">Paid by {titleCase(institute.onboarding_method)} {institute.onboarding_reference ? `· ${institute.onboarding_reference}` : ""}</p>
        ) : (
          <form onSubmit={recordFee} className="mt-4 grid gap-3 md:grid-cols-[12rem_1fr_auto]">
            <Select name="method" defaultValue="bank_slip">
              <option value="bank_slip">Bank slip</option>
              <option value="cash">Cash</option>
            </Select>
            <TextInput name="reference" placeholder="Slip reference" />
            <Button type="submit">Mark paid</Button>
          </form>
        )}
      </Card>
    </div>
  );
}
