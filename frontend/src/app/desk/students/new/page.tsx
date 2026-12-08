"use client";

import { useRouter } from "next/navigation";
import { useState } from "react";
import { Button, Field, Notice, PageHeader, Select, TextArea, TextInput } from "@/components/ui";
import { api, ApiError, fieldError } from "@/lib/api";
import type { Student } from "@/lib/types";

const GRADES = ["Grade 6", "Grade 7", "Grade 8", "Grade 9", "Grade 10", "Grade 11", "O/L", "A/L"];

export default function NewStudentPage() {
  const router = useRouter();
  const [error, setError] = useState<unknown>(null);
  const [pending, setPending] = useState(false);

  async function submit(event: React.FormEvent<HTMLFormElement>) {
    event.preventDefault();
    const form = new FormData(event.currentTarget);
    setPending(true);
    setError(null);

    try {
      const created = await api<{ data: Student }>("/students", {
        method: "POST",
        body: JSON.stringify(Object.fromEntries(form.entries())),
      });
      router.push(`/desk/students/${created.data.id}`);
    } catch (caught) {
      setError(caught);
    } finally {
      setPending(false);
    }
  }

  return (
    <div>
      <PageHeader eyebrow="Register" title="New student" />
      <form onSubmit={submit} className="grid max-w-3xl gap-4 md:grid-cols-2">
        {error instanceof ApiError ? <div className="md:col-span-2"><Notice>{error.message}</Notice></div> : null}
        <Field label="Full name" error={fieldError(error, "full_name")}><TextInput name="full_name" required /></Field>
        <Field label="Grade" error={fieldError(error, "grade")}>
          <Select name="grade" defaultValue="O/L">{GRADES.map((grade) => <option key={grade}>{grade}</option>)}</Select>
        </Field>
        <Field label="School"><TextInput name="school" placeholder="Royal College" /></Field>
        <Field label="Student phone"><TextInput name="phone" placeholder="077 123 4567" /></Field>
        <Field label="Parent name" error={fieldError(error, "parent_name")}><TextInput name="parent_name" required /></Field>
        <Field label="Parent phone" error={fieldError(error, "parent_phone")}><TextInput name="parent_phone" placeholder="077 123 4567" required /></Field>
        <div className="md:col-span-2">
          <Field label="Notes"><TextArea name="notes" placeholder="Half card, sibling discount, transport…" /></Field>
        </div>
        <Button type="submit" disabled={pending}>{pending ? "Saving…" : "Save student"}</Button>
      </form>
    </div>
  );
}
