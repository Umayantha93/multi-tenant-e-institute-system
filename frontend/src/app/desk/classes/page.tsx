"use client";

import Link from "next/link";
import { useEffect, useState } from "react";
import { Badge, Button, Field, Notice, PageHeader, Select, TextInput } from "@/components/ui";
import { api, ApiError, fieldError, rows } from "@/lib/api";
import { useAuth } from "@/lib/auth";
import { classFormat, lkr, schedule } from "@/lib/format";
import type { ClassBatch, User } from "@/lib/types";

const DAYS = ["mon", "tue", "wed", "thu", "fri", "sat", "sun"];
const GRADES = ["Grade 6", "Grade 7", "Grade 8", "Grade 9", "Grade 10", "Grade 11", "O/L", "A/L"];
const DEFAULTS = {
  hall: { teacher: "60", institute: "40" },
  group: { teacher: "75", institute: "25" },
};

function complement(value: string): string {
  const number = Number(value);

  if (!Number.isFinite(number)) {
    return "";
  }

  return String(Math.round((100 - number) * 100) / 100);
}

function shareOf(fee: string, percent: string): number {
  return (Number(fee) || 0) * (Number(percent) || 0) / 100;
}

export default function ClassesPage() {
  const { user } = useAuth();
  const [classes, setClasses] = useState<ClassBatch[]>([]);
  const [teachers, setTeachers] = useState<User[]>([]);
  const [open, setOpen] = useState(false);
  const [format, setFormat] = useState<"hall" | "group">("hall");
  const [teacherPercent, setTeacherPercent] = useState(DEFAULTS.hall.teacher);
  const [institutePercent, setInstitutePercent] = useState(DEFAULTS.hall.institute);
  const [fee, setFee] = useState("3500");
  const [platformPercent, setPlatformPercent] = useState("8");
  const [formatFilter, setFormatFilter] = useState("all");
  const [teacherFilter, setTeacherFilter] = useState("");
  const [error, setError] = useState<unknown>(null);

  function load() {
    api<{ data: ClassBatch[] }>("/classes").then((result) => setClasses(rows(result)));
    api<{ data: User[] }>("/teachers").then((result) => setTeachers(rows(result))).catch(() => setTeachers([]));
  }

  useEffect(() => {
    load();
    api<{ commission_percent: string }>("/settings").then((result) => setPlatformPercent(result.commission_percent)).catch(() => undefined);
  }, []);

  function chooseFormat(value: "hall" | "group") {
    setFormat(value);
    setTeacherPercent(DEFAULTS[value].teacher);
    setInstitutePercent(DEFAULTS[value].institute);
  }

  async function submit(event: React.FormEvent<HTMLFormElement>) {
    event.preventDefault();
    const form = new FormData(event.currentTarget);
    setError(null);

    try {
      await api("/classes", {
        method: "POST",
        body: JSON.stringify({
          name: form.get("name"),
          subject: form.get("subject"),
          grade: form.get("grade"),
          format,
          teacher_id: form.get("teacher_id") || null,
          fee_amount: fee,
          fee_cadence: form.get("fee_cadence"),
          teacher_percent: teacherPercent,
          institute_percent: institutePercent,
          schedule_days: form.getAll("days"),
          start_time: form.get("start_time"),
          end_time: form.get("end_time") || null,
          location: form.get("location"),
        }),
      });
      setOpen(false);
      load();
    } catch (caught) {
      setError(caught);
    }
  }

  const visible = classes.filter((item) => {
    if (formatFilter !== "all" && item.format !== formatFilter) {
      return false;
    }

    if (teacherFilter && String(item.teacher?.id ?? "") !== teacherFilter) {
      return false;
    }

    return true;
  });

  const teacherAmount = shareOf(fee, teacherPercent);
  const instituteAmount = shareOf(fee, institutePercent);
  const platformAmount = shareOf(fee, platformPercent);
  const instituteKeeps = instituteAmount - platformAmount;
  const shortOfPlatform = Number(institutePercent) < Number(platformPercent);

  return (
    <div>
      <PageHeader
        eyebrow="Hall classes and group classes"
        title="Classes"
        action={user && ["owner", "admin"].includes(user.role) ? <Button onClick={() => setOpen((value) => !value)}>{open ? "Close" : "New class"}</Button> : null}
      />
      <p className="mb-4 max-w-3xl text-sm text-slate-600">
        One teacher can take several grades. Each class has its own split: the teacher percentage and the institute percentage add up to the class fee. The platform commission ({Number(platformPercent)}%) is taken from the institute share.
      </p>
      {open ? (
        <form onSubmit={submit} className="mb-6 grid gap-4 rounded-lg border border-line bg-white p-5 shadow-sm md:grid-cols-2">
          {error instanceof ApiError ? <div className="md:col-span-2"><Notice>{error.message}</Notice></div> : null}
          <Field label="Class name"><TextInput name="name" required placeholder="O/L Combined Maths" /></Field>
          <Field label="Subject"><TextInput name="subject" required /></Field>
          <Field label="Grade"><Select name="grade" defaultValue="O/L">{GRADES.map((grade) => <option key={grade}>{grade}</option>)}</Select></Field>
          <Field label="Format">
            <Select name="format" value={format} onChange={(event) => chooseFormat(event.target.value as "hall" | "group")}>
              <option value="hall">Hall class</option>
              <option value="group">Group class</option>
            </Select>
          </Field>
          <Field label="Teacher">
            <Select name="teacher_id" defaultValue=""><option value="">Unassigned</option>{teachers.map((teacher) => <option key={teacher.id} value={teacher.id}>{teacher.name}</option>)}</Select>
          </Field>
          <Field label="Location"><TextInput name="location" placeholder={format === "hall" ? "Hall A" : "Room 3"} /></Field>
          <Field label="Fee (LKR)"><TextInput name="fee_amount" type="number" min="0" step="0.01" required value={fee} onChange={(event) => setFee(event.target.value)} /></Field>
          <Field label="Cadence">
            <Select name="fee_cadence" defaultValue="monthly"><option value="monthly">Monthly card</option><option value="per_session">Per class</option></Select>
          </Field>
          <Field label="Teacher percentage" error={fieldError(error, "teacher_percent")}>
            <TextInput type="number" min="0" max="100" step="0.01" required value={teacherPercent} onChange={(event) => {
              setTeacherPercent(event.target.value);
              setInstitutePercent(complement(event.target.value));
            }} />
          </Field>
          <Field label="Institute percentage" error={fieldError(error, "institute_percent")}>
            <TextInput type="number" min="0" max="100" step="0.01" required value={institutePercent} onChange={(event) => {
              setInstitutePercent(event.target.value);
              setTeacherPercent(complement(event.target.value));
            }} />
          </Field>
          <Field label="Starts"><TextInput name="start_time" type="time" required defaultValue="16:00" /></Field>
          <Field label="Ends"><TextInput name="end_time" type="time" defaultValue="18:00" /></Field>
          <fieldset className="md:col-span-2">
            <legend className="mb-2 text-sm font-medium text-slate-700">Days</legend>
            <div className="flex flex-wrap gap-3">
              {DAYS.map((day) => (
                <label key={day} className="flex items-center gap-2 text-sm capitalize">
                  <input type="checkbox" name="days" value={day} defaultChecked={["mon", "wed", "fri"].includes(day)} /> {day}
                </label>
              ))}
            </div>
          </fieldset>
          <div className="md:col-span-2 rounded-md bg-slate-50 px-4 py-3 text-sm text-slate-700">
            <p>Hall classes start at 60% teacher / 40% institute. Group classes start at 75% / 25%. Change either percentage and the other follows.</p>
            <p className="mt-2">
              On {lkr(fee)}: teacher {lkr(teacherAmount)}, institute {lkr(instituteAmount)} before the platform fee. Platform {Number(platformPercent)}% is {lkr(platformAmount)}, so the institute keeps {lkr(instituteKeeps)}.
            </p>
            {shortOfPlatform ? <p className="mt-2 text-red-700">The institute share is below the {platformPercent}% platform commission.</p> : null}
          </div>
          <Button type="submit">Save class</Button>
        </form>
      ) : null}
      <div className="mb-4 flex flex-wrap gap-3">
        <Select className="max-w-48" value={formatFilter} onChange={(event) => setFormatFilter(event.target.value)}>
          <option value="all">All formats</option>
          <option value="hall">Hall classes</option>
          <option value="group">Group classes</option>
        </Select>
        <Select className="max-w-56" value={teacherFilter} onChange={(event) => setTeacherFilter(event.target.value)}>
          <option value="">All teachers</option>
          {teachers.map((teacher) => <option key={teacher.id} value={teacher.id}>{teacher.name}</option>)}
        </Select>
      </div>
      <div className="overflow-x-auto rounded-lg border border-line bg-white shadow-sm">
        <table className="w-full min-w-[44rem] text-left text-sm">
          <thead className="border-b border-line bg-slate-50 text-xs font-medium uppercase tracking-wide text-slate-500">
            <tr>
              <th className="px-4 py-3">Class</th>
              <th className="px-4 py-3">Format</th>
              <th className="px-4 py-3">Teacher</th>
              <th className="px-4 py-3">Fee</th>
              <th className="px-4 py-3">Teacher %</th>
              <th className="px-4 py-3">Institute %</th>
              <th className="px-4 py-3">Students</th>
            </tr>
          </thead>
          <tbody>
            {visible.length === 0 ? <tr><td className="px-4 py-8 text-slate-500" colSpan={7}>No classes match these filters.</td></tr> : null}
            {visible.map((item) => (
              <tr key={item.id} className="border-t border-line">
                <td className="px-4 py-3">
                  <Link href={`/desk/classes/${item.id}`} className="font-medium text-blue-700 hover:underline">{item.name}</Link>
                  <div className="text-slate-500">{item.grade} · {schedule(item.schedule_days, item.start_time, item.end_time)}</div>
                </td>
                <td className="px-4 py-3"><Badge tone={item.format === "group" ? "brass" : "moss"}>{classFormat(item.format)}</Badge></td>
                <td className="px-4 py-3">{item.teacher?.name ?? "Unassigned"}</td>
                <td className="px-4 py-3">{lkr(item.fee_amount)}<div className="text-slate-500">{item.fee_cadence === "monthly" ? "Monthly" : "Per class"}</div></td>
                <td className="px-4 py-3 tabular-nums">{item.teacher_percent}%</td>
                <td className="px-4 py-3 tabular-nums">{item.institute_percent}%</td>
                <td className="px-4 py-3">{item.enrollments_count ?? 0}</td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    </div>
  );
}
