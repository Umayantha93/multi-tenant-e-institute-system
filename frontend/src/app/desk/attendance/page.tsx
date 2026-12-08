"use client";

import { useEffect, useRef, useState } from "react";
import { Button, Card, Field, Notice, PageHeader, TextInput } from "@/components/ui";
import { api, ApiError, rows } from "@/lib/api";
import { todayInput } from "@/lib/format";

type Scan = {
  already_recorded: boolean;
  data: {
    student?: { full_name: string; admission_number: string };
    class?: { name: string };
  };
};

type Row = {
  id: number;
  student?: { full_name: string; admission_number: string };
  class?: { name: string };
  method: string;
};

export default function AttendancePage() {
  const [date, setDate] = useState(todayInput());
  const [rowsToday, setRowsToday] = useState<Row[]>([]);
  const [scan, setScan] = useState<Scan | null>(null);
  const [error, setError] = useState<string | null>(null);
  const [cameraOn, setCameraOn] = useState(false);
  const scanner = useRef<{ stop: () => Promise<void> } | null>(null);
  const handled = useRef("");

  function load(next = date) {
    api<{ data: Row[] }>(`/attendance?date=${next}`).then((result) => setRowsToday(rows(result)));
  }

  useEffect(() => {
    load(date);
  }, [date]);

  async function mark(token: string) {
    if (!token || handled.current === token) {
      return;
    }

    handled.current = token;
    setError(null);

    try {
      const result = await api<Scan>("/attendance", {
        method: "POST",
        body: JSON.stringify({ token, attended_on: date }),
      });
      setScan(result);
      load(date);
    } catch (caught) {
      handled.current = "";
      setError(caught instanceof ApiError ? caught.message : "That card could not be read.");
    }
  }

  async function startCamera() {
    const { Html5Qrcode } = await import("html5-qrcode");
    const reader = new Html5Qrcode("qr-reader");
    scanner.current = reader;
    setCameraOn(true);
    await reader.start(
      { facingMode: "environment" },
      { fps: 10, qrbox: 220 },
      (text) => {
        void mark(text);
      },
      () => undefined,
    );
  }

  async function stopCamera() {
    await scanner.current?.stop().catch(() => undefined);
    scanner.current = null;
    setCameraOn(false);
    handled.current = "";
  }

  useEffect(() => {
    return () => {
      void scanner.current?.stop().catch(() => undefined);
    };
  }, []);

  return (
    <div>
      <PageHeader eyebrow="Front desk" title="Attendance" />
      <div className="grid gap-6 lg:grid-cols-[22rem_1fr]">
        <Card>
          <div id="qr-reader" className="overflow-hidden rounded-xl bg-ink/5" />
          <div className="mt-4 flex gap-2">
            {cameraOn ? <Button variant="ghost" onClick={stopCamera}>Stop camera</Button> : <Button onClick={startCamera}>Open camera</Button>}
          </div>
          <form
            className="mt-4 space-y-3"
            onSubmit={(event) => {
              event.preventDefault();
              const form = new FormData(event.currentTarget);
              void mark(String(form.get("token") ?? ""));
              event.currentTarget.reset();
              handled.current = "";
            }}
          >
            <Field label="Or paste the card code">
              <TextInput name="token" placeholder="Scan result" />
            </Field>
            <Button type="submit" variant="ghost">Mark present</Button>
          </form>
          {error ? <div className="mt-4"><Notice>{error}</Notice></div> : null}
          {scan ? (
            <div className={`mt-4 rounded-xl px-4 py-3 ${scan.already_recorded ? "bg-[#f4ead2]" : "bg-moss"}`}>
              <p className="font-medium">{scan.data.student?.full_name}</p>
              <p className="text-sm">{scan.data.class?.name} · {scan.already_recorded ? "Already marked today" : "Marked present"}</p>
            </div>
          ) : null}
        </Card>
        <div>
          <Field label="Date">
            <TextInput type="date" value={date} onChange={(event) => setDate(event.target.value)} className="max-w-xs" />
          </Field>
          <ul className="mt-4 divide-y divide-line rounded-2xl border border-line bg-card">
            {rowsToday.length === 0 ? <li className="px-4 py-8 text-center text-ink/60">No one marked yet.</li> : null}
            {rowsToday.map((row) => (
              <li key={row.id} className="flex items-center justify-between px-4 py-3">
                <div>
                  <p className="font-medium">{row.student?.full_name}</p>
                  <p className="text-sm text-ink/60">{row.class?.name} · {row.student?.admission_number}</p>
                </div>
                <span className="text-xs uppercase tracking-wide text-ink/50">{row.method}</span>
              </li>
            ))}
          </ul>
        </div>
      </div>
    </div>
  );
}
