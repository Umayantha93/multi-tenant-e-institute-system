"use client";

import { useEffect, useState } from "react";
import { Button, Card, Field, Notice, PageHeader, TextInput } from "@/components/ui";
import { api } from "@/lib/api";

export default function PricingPage() {
  const [fee, setFee] = useState("");
  const [percent, setPercent] = useState("");
  const [saved, setSaved] = useState(false);

  useEffect(() => {
    api<{ onboarding_fee: string; commission_percent: string }>("/platform/settings").then((settings) => {
      setFee(settings.onboarding_fee);
      setPercent(settings.commission_percent);
    });
  }, []);

  async function submit(event: React.FormEvent) {
    event.preventDefault();
    const settings = await api<{ onboarding_fee: string; commission_percent: string }>("/platform/settings", {
      method: "PUT",
      body: JSON.stringify({ onboarding_fee: fee, commission_percent: percent }),
    });
    setFee(settings.onboarding_fee);
    setPercent(settings.commission_percent);
    setSaved(true);
  }

  return (
    <div>
      <PageHeader eyebrow="Monetisation" title="Pricing" />
      <Card className="max-w-xl">
        <p className="mb-4 text-sm text-slate-600">New institutes pick up the setup fee from here. The commission is a percentage of each class fee, and it is deducted from the institute’s share so the teacher’s class percentage stays the same. Earlier payments keep the rate they were charged.</p>
        {saved ? <div className="mb-4"><Notice tone="success">Pricing saved. It applies to the next class-fee payment.</Notice></div> : null}
        <form onSubmit={submit} className="space-y-4">
          <Field label="One-time setup fee (LKR)">
            <TextInput value={fee} onChange={(event) => setFee(event.target.value)} required />
          </Field>
          <Field label="Commission on class fees (%)">
            <TextInput value={percent} onChange={(event) => setPercent(event.target.value)} required />
          </Field>
          <Button type="submit">Save pricing</Button>
        </form>
      </Card>
    </div>
  );
}
