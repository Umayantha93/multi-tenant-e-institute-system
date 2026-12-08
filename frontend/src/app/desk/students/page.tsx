"use client";

import Link from "next/link";
import { useEffect, useState } from "react";
import { Badge, PageHeader, TextInput } from "@/components/ui";
import { api, rows } from "@/lib/api";
import { useAuth } from "@/lib/auth";
import { phone } from "@/lib/format";
import type { Page, Student } from "@/lib/types";

export default function StudentsPage() {
  const { user } = useAuth();
  const [query, setQuery] = useState("");
  const [students, setStudents] = useState<Student[]>([]);

  useEffect(() => {
    const handle = setTimeout(() => {
      api<Page<Student>>(`/students?q=${encodeURIComponent(query)}`).then((page) => setStudents(rows(page)));
    }, 200);

    return () => clearTimeout(handle);
  }, [query]);

  return (
    <div>
      <PageHeader eyebrow="Register" title="Students" action={user && ["owner", "admin"].includes(user.role) ? <Link href="/desk/students/new" className="rounded-lg bg-mist px-4 py-2.5 text-sm text-palm-deep">Add student</Link> : null} />
      <TextInput value={query} onChange={(event) => setQuery(event.target.value)} placeholder="Search name, admission number, or parent phone" className="mb-4" />
      <div className="overflow-hidden rounded-2xl border border-line bg-card">
        <table className="w-full text-left text-sm">
          <thead className="bg-paper text-ink/60">
            <tr>
              <th className="px-4 py-3 font-medium">Student</th>
              <th className="px-4 py-3 font-medium">Grade</th>
              <th className="px-4 py-3 font-medium">Parent</th>
              <th className="px-4 py-3 font-medium">Status</th>
            </tr>
          </thead>
          <tbody>
            {students.map((student) => (
              <tr key={student.id} className="border-t border-line">
                <td className="px-4 py-3">
                  <Link href={`/desk/students/${student.id}`} className="font-medium hover:underline">{student.full_name}</Link>
                  <div className="text-ink/50">{student.admission_number}</div>
                </td>
                <td className="px-4 py-3">{student.grade}<div className="text-ink/50">{student.school}</div></td>
                <td className="px-4 py-3">{student.parent_name}<div className="text-ink/50">{phone(student.parent_phone)}</div></td>
                <td className="px-4 py-3"><Badge tone={student.status === "active" ? "moss" : "line"}>{student.status}</Badge></td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    </div>
  );
}
