"use client";

import { useState } from "react";
import { useRouter } from "next/navigation";
import { Button, Field, Notice, TextInput } from "@/components/ui";
import { ApiError } from "@/lib/api";
import { homeFor, useAuth } from "@/lib/auth";

const DEMOS = [
  ["Platform", "platform@einstitute.test"],
  ["BrightMind owner", "owner@brightmind.test"],
  ["Cashier", "cashier@brightmind.test"],
  ["Teacher", "nimasha@brightmind.test"],
  ["Horizon owner", "owner@horizon.test"],
];

export default function LoginPage() {
  const { login } = useAuth();
  const router = useRouter();
  const [email, setEmail] = useState("owner@brightmind.test");
  const [password, setPassword] = useState("password");
  const [error, setError] = useState<string | null>(null);
  const [pending, setPending] = useState(false);

  async function submit(event: React.FormEvent) {
    event.preventDefault();
    setPending(true);
    setError(null);

    try {
      const user = await login(email, password);
      router.push(homeFor(user));
    } catch (caught) {
      setError(caught instanceof ApiError ? caught.message : "Could not sign in.");
    } finally {
      setPending(false);
    }
  }

  return (
    <div className="flex min-h-screen items-center justify-center bg-paper px-4 py-12">
      <div className="w-full max-w-md">
        <div className="mb-6">
          <p className="text-sm font-semibold text-blue-700">eInstitute</p>
          <h1 className="mt-2 text-2xl font-semibold tracking-tight text-slate-900">Sign in</h1>
          <p className="mt-1 text-sm text-slate-600">Attendance, class fees, and teacher shares for tuition institutes.</p>
        </div>
        <form onSubmit={submit} className="space-y-4 rounded-lg border border-line bg-white p-6 shadow-sm">
          {error ? <Notice>{error}</Notice> : null}
          <Field label="Email">
            <TextInput type="email" value={email} onChange={(event) => setEmail(event.target.value)} required />
          </Field>
          <Field label="Password">
            <TextInput type="password" value={password} onChange={(event) => setPassword(event.target.value)} required />
          </Field>
          <Button type="submit" disabled={pending} className="w-full">
            {pending ? "Signing in…" : "Sign in"}
          </Button>
        </form>
        <div className="mt-4 space-y-2">
          <p className="text-sm text-slate-500">Demo password for every account is password.</p>
          <div className="flex flex-wrap gap-2">
            {DEMOS.map(([label, value]) => (
              <button
                key={value}
                type="button"
                className="rounded-md border border-slate-300 bg-white px-2.5 py-1 text-sm text-slate-700 hover:bg-slate-50"
                onClick={() => {
                  setEmail(value);
                  setPassword("password");
                }}
              >
                {label}
              </button>
            ))}
          </div>
        </div>
      </div>
    </div>
  );
}
