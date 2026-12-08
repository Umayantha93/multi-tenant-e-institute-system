"use client";

import Link from "next/link";
import { useEffect, useState } from "react";
import { Badge, Button, Field, PageHeader, TextInput } from "@/components/ui";
import { api, rows } from "@/lib/api";
import { classFormat } from "@/lib/format";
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
      <PageHeader eyebrow="Assignments" title="Teachers" />
      <p className="mb-4 max-w-3xl text-sm text-slate-600">
        A teacher is not locked to one grade or one kind of class. Add the person here, then set the percentage on each hall class or group class they teach.
      </p>
      <div className="grid gap-6 lg:grid-cols-[1fr_20rem]">
        <div className="space-y-3">
          {teachers.map((teacher) => (
            <article key={teacher.id} className="rounded-lg border border-line bg-white p-5 shadow-sm">
              <div className="flex flex-wrap items-start justify-between gap-3">
                <div>
                  <h2 className="text-base font-semibold">{teacher.name}</h2>
                  <p className="text-sm text-slate-500">{teacher.email}</p>
                </div>
                <Badge>{teacher.classes_count ?? teacher.classes?.length ?? 0} classes</Badge>
              </div>
              {(teacher.classes ?? []).length === 0 ? <p className="mt-3 text-sm text-slate-500">No classes assigned yet.</p> : (
                <table className="mt-3 w-full text-left text-sm">
                  <tbody>
                    {teacher.classes?.map((item) => (
                      <tr key={item.id} className="border-t border-line">
                        <td className="py-2 pr-3">
                          <Link href={`/desk/classes/${item.id}`} className="font-medium text-blue-700 hover:underline">{item.name}</Link>
                          <div className="text-slate-500">{item.grade}</div>
                        </td>
                        <td className="py-2 pr-3">{classFormat(item.format)}</td>
                        <td className="py-2 text-right tabular-nums">{item.teacher_percent}% teacher · {item.institute_percent}% institute</td>
                      </tr>
                    ))}
                  </tbody>
                </table>
              )}
            </article>
          ))}
        </div>
        <form onSubmit={submit} className="h-fit space-y-3 rounded-lg border border-line bg-white p-5 shadow-sm">
          <h2 className="text-base font-semibold">Add a teacher</h2>
          <Field label="Name"><TextInput name="name" required /></Field>
          <Field label="Email"><TextInput name="email" type="email" required /></Field>
          <Field label="Phone"><TextInput name="phone" placeholder="077 123 4567" /></Field>
          <Field label="Password"><TextInput name="password" required minLength={8} defaultValue="password" /></Field>
          <Button type="submit">Save teacher</Button>
        </form>
      </div>
    </div>
  );
}
