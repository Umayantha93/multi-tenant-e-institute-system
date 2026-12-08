"use client";

import Link from "next/link";
import { useEffect, useState } from "react";
import { Button, Field, PageHeader, Select, TextInput } from "@/components/ui";
import { api, rows } from "@/lib/api";
import { useAuth } from "@/lib/auth";
import { lkr, schedule } from "@/lib/format";
import type { ClassBatch, Page, User } from "@/lib/types";

const DAYS = ["mon", "tue", "wed", "thu", "fri", "sat", "sun"];
const GRADES = ["Grade 6", "Grade 7", "Grade 8", "Grade 9", "Grade 10", "Grade 11", "O/L", "A/L"];

export default function ClassesPage() {
  const { user } = useAuth();
  const [classes, setClasses] = useState<ClassBatch[]>([]);
  const [teachers, setTeachers] = useState<User[]>([]);
  const [open, setOpen] = useState(false);

  function load() {
    api<{ data: ClassBatch[] }>("/classes").then((result) => setClasses(rows(result)));
    api<{ data: User[] }>("/teachers").then((result) => setTeachers(rows(result))).catch(() => setTeachers([]));
  }

  useEffect(() => {
    load();
  }, []);

  async function submit(event: React.FormEvent<HTMLFormElement>) {
    event.preventDefault();
    const form = new FormData(event.currentTarget);
    await api("/classes", {
      method: "POST",
      body: JSON.stringify({
        name: form.get("name"),
        subject: form.get("subject"),
        grade: form.get("grade"),
        teacher_id: form.get("teacher_id") || null,
        fee_amount: form.get("fee_amount"),
        fee_cadence: form.get("fee_cadence"),
        schedule_days: form.getAll("days"),
        start_time: form.get("start_time"),
        end_time: form.get("end_time") || null,
        location: form.get("location"),
      }),
    });
    setOpen(false);
    load();
  }

  return (
    <div>
      <PageHeader eyebrow="Batches" title="Classes" action={user && ["owner", "admin"].includes(user.role) ? <Button onClick={() => setOpen((value) => !value)}>{open ? "Close" : "New class"}</Button> : null} />
      {open ? (
        <form onSubmit={submit} className="mb-6 grid gap-4 rounded-2xl border border-line bg-card p-5 md:grid-cols-2">
          <Field label="Class name"><TextInput name="name" required placeholder="O/L Combined Maths" /></Field>
          <Field label="Subject"><TextInput name="subject" required /></Field>
          <Field label="Grade"><Select name="grade" defaultValue="O/L">{GRADES.map((grade) => <option key={grade}>{grade}</option>)}</Select></Field>
          <Field label="Teacher">
            <Select name="teacher_id" defaultValue=""><option value="">Unassigned</option>{teachers.map((teacher) => <option key={teacher.id} value={teacher.id}>{teacher.name}</option>)}</Select>
          </Field>
          <Field label="Fee (LKR)"><TextInput name="fee_amount" type="number" min="0" step="0.01" required defaultValue="3500" /></Field>
          <Field label="Cadence">
            <Select name="fee_cadence" defaultValue="monthly"><option value="monthly">Monthly card</option><option value="per_session">Per class</option></Select>
          </Field>
          <Field label="Starts"><TextInput name="start_time" type="time" required defaultValue="16:00" /></Field>
          <Field label="Ends"><TextInput name="end_time" type="time" defaultValue="18:00" /></Field>
          <Field label="Location"><TextInput name="location" placeholder="Hall A" /></Field>
          <fieldset className="md:col-span-2">
            <legend className="mb-2 text-sm text-ink/70">Days</legend>
            <div className="flex flex-wrap gap-3">
              {DAYS.map((day) => (
                <label key={day} className="flex items-center gap-2 text-sm capitalize">
                  <input type="checkbox" name="days" value={day} defaultChecked={["mon", "wed", "fri"].includes(day)} /> {day}
                </label>
              ))}
            </div>
          </fieldset>
          <Button type="submit">Save class</Button>
        </form>
      ) : null}
      <div className="grid gap-4 md:grid-cols-2">
        {classes.map((item) => (
          <Link key={item.id} href={`/desk/classes/${item.id}`} className="rounded-2xl border border-line bg-card p-5 hover:border-palm">
            <p className="text-xs uppercase tracking-[0.16em] text-brass">{item.grade}</p>
            <h2 className="font-serif text-2xl">{item.name}</h2>
            <p className="mt-2 text-sm text-ink/70">{schedule(item.schedule_days, item.start_time, item.end_time)}</p>
            <p className="mt-3 text-sm">{lkr(item.fee_amount)} · {item.fee_cadence === "monthly" ? "monthly" : "per class"} · {item.enrollments_count ?? 0} students</p>
            <p className="text-sm text-ink/50">{item.teacher?.name ?? "No teacher"}{item.location ? ` · ${item.location}` : ""}</p>
          </Link>
        ))}
      </div>
    </div>
  );
}
