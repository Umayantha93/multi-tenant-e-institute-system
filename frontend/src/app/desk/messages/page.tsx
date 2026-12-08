"use client";

import { useEffect, useState } from "react";
import { Button, Field, Notice, PageHeader, Select, TextArea } from "@/components/ui";
import { api, rows } from "@/lib/api";
import { phone } from "@/lib/format";
import type { ClassBatch, Student } from "@/lib/types";

type LinkRow = { student_id: number; name: string; parent_name: string; phone: string; url: string | null };

export default function MessagesPage() {
  const [classes, setClasses] = useState<ClassBatch[]>([]);
  const [classId, setClassId] = useState("");
  const [students, setStudents] = useState<Student[]>([]);
  const [selected, setSelected] = useState<number[]>([]);
  const [links, setLinks] = useState<LinkRow[]>([]);
  const [message, setMessage] = useState("Hello {parent}, this is {institute}. Please note a change for {name}'s {class}.");

  useEffect(() => {
    api<{ data: ClassBatch[] }>("/classes").then((result) => setClasses(rows(result)));
  }, []);

  useEffect(() => {
    if (!classId) {
      setStudents([]);
      return;
    }

    api<{ data: ClassBatch }>(`/classes/${classId}`).then((result) => {
      const enrolled = (result.data.enrollments ?? [])
        .filter((enrollment) => enrollment.status === "active" && enrollment.student)
        .map((enrollment) => enrollment.student as Student);
      setStudents(enrolled);
      setSelected(enrolled.map((student) => student.id));
    });
  }, [classId]);

  async function generate(event: React.FormEvent) {
    event.preventDefault();
    const result = await api<{ links: LinkRow[] }>("/messages/whatsapp", {
      method: "POST",
      body: JSON.stringify({ class_batch_id: Number(classId), student_ids: selected, message }),
    });
    setLinks(result.links);
  }

  return (
    <div>
      <PageHeader eyebrow="Parents" title="WhatsApp" />
      <form onSubmit={generate} className="grid gap-4 lg:grid-cols-[18rem_1fr]">
        <div className="space-y-3">
          <Field label="Class">
            <Select value={classId} onChange={(event) => setClassId(event.target.value)} required>
              <option value="">Choose</option>
              {classes.map((item) => <option key={item.id} value={item.id}>{item.name}</option>)}
            </Select>
          </Field>
          <div className="max-h-80 space-y-2 overflow-auto rounded-2xl border border-line bg-card p-3">
            {students.map((student) => (
              <label key={student.id} className="flex gap-2 text-sm">
                <input
                  type="checkbox"
                  checked={selected.includes(student.id)}
                  onChange={(event) => {
                    setSelected((current) => event.target.checked ? [...current, student.id] : current.filter((id) => id !== student.id));
                  }}
                />
                <span>{student.full_name}<span className="block text-ink/50">{phone(student.parent_phone)}</span></span>
              </label>
            ))}
          </div>
        </div>
        <div className="space-y-3">
          <Field label="Message">
            <TextArea value={message} onChange={(event) => setMessage(event.target.value)} />
          </Field>
          <p className="text-sm text-ink/60">Use {"{name}"}, {"{parent}"}, {"{class}"}, and {"{institute}"}. Each link opens WhatsApp with the parent's number.</p>
          <Button type="submit" disabled={!classId}>Create links</Button>
          {links.some((link) => !link.url) ? <Notice>A parent phone could not be turned into a WhatsApp number.</Notice> : null}
          <ul className="space-y-2">
            {links.map((link) => (
              <li key={link.student_id} className="flex items-center justify-between rounded-xl border border-line bg-card px-4 py-3">
                <div>
                  <p className="font-medium">{link.name}</p>
                  <p className="text-sm text-ink/60">{link.parent_name} · {phone(link.phone)}</p>
                </div>
                {link.url ? <a className="text-sm text-palm" href={link.url} target="_blank" rel="noreferrer">Open WhatsApp</a> : <span className="text-sm text-clay">No number</span>}
              </li>
            ))}
          </ul>
        </div>
      </form>
    </div>
  );
}
