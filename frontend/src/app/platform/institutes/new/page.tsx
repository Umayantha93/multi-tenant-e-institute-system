"use client";

import { useRouter } from "next/navigation";
import { useEffect, useState } from "react";
import { Button, Field, Notice, PageHeader, TextInput } from "@/components/ui";
import { api, ApiError, fieldError } from "@/lib/api";
import type { Tenant } from "@/lib/types";

export default function NewInstitutePage() {
  const router = useRouter();
  const [error, setError] = useState<unknown>(null);
  const [fee, setFee] = useState("25000");
  const [name, setName] = useState("");
  const [slug, setSlug] = useState("");
  const [slugEdited, setSlugEdited] = useState(false);
  const [pending, setPending] = useState(false);

  useEffect(() => {
    api<{ onboarding_fee: string }>("/platform/settings").then((settings) => setFee(settings.onboarding_fee));
  }, []);

  async function submit(event: React.FormEvent<HTMLFormElement>) {
    event.preventDefault();
    const form = new FormData(event.currentTarget);
    setPending(true);
    setError(null);

    try {
      const institute = await api<{ data: Tenant }>("/platform/tenants", {
        method: "POST",
        body: JSON.stringify({
          name: form.get("name"),
          slug: form.get("slug"),
          city: form.get("city"),
          phone: form.get("phone"),
          address: form.get("address"),
          onboarding_fee: form.get("onboarding_fee"),
          owner_name: form.get("owner_name"),
          owner_email: form.get("owner_email"),
          owner_phone: form.get("owner_phone"),
          owner_password: form.get("owner_password"),
          brand_color: "#2b88c4",
        }),
      });
      router.push(`/platform/institutes/${institute.data.id}`);
    } catch (caught) {
      setError(caught);
    } finally {
      setPending(false);
    }
  }

  const message = error instanceof ApiError ? error.message : null;

  return (
    <div>
      <PageHeader eyebrow="Onboarding" title="Open an institute" />
      <form onSubmit={submit} className="grid max-w-3xl gap-4 md:grid-cols-2">
        {message ? <div className="md:col-span-2"><Notice>{message}</Notice></div> : null}
        <Field label="Institute name" error={fieldError(error, "name")}>
          <TextInput
            name="name"
            value={name}
            onChange={(event) => {
              const next = event.target.value;
              setName(next);
              if (!slugEdited) {
                setSlug(next.toLowerCase().replace(/[^a-z0-9]+/g, "-").replace(/(^-|-$)/g, ""));
              }
            }}
            required
          />
        </Field>
        <Field label="Slug" error={fieldError(error, "slug")}>
          <TextInput
            name="slug"
            value={slug}
            onChange={(event) => {
              setSlugEdited(true);
              setSlug(event.target.value);
            }}
            required
          />
        </Field>
        <Field label="City"><TextInput name="city" placeholder="Colombo" /></Field>
        <Field label="Phone"><TextInput name="phone" placeholder="011 258 0900" /></Field>
        <Field label="Address"><TextInput name="address" /></Field>
        <Field label="Setup fee (LKR)" error={fieldError(error, "onboarding_fee")}>
          <TextInput name="onboarding_fee" value={fee} onChange={(event) => setFee(event.target.value)} required />
        </Field>
        <Field label="Owner name" error={fieldError(error, "owner_name")}><TextInput name="owner_name" required /></Field>
        <Field label="Owner email" error={fieldError(error, "owner_email")}><TextInput name="owner_email" type="email" required /></Field>
        <Field label="Owner phone"><TextInput name="owner_phone" placeholder="077 123 4567" /></Field>
        <Field label="Temporary password" error={fieldError(error, "owner_password")}><TextInput name="owner_password" required minLength={8} defaultValue="password" /></Field>
        <div className="md:col-span-2">
          <Button type="submit" disabled={pending}>{pending ? "Creating…" : "Create institute"}</Button>
        </div>
      </form>
    </div>
  );
}
