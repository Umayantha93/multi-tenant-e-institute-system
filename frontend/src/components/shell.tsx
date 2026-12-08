"use client";

import Link from "next/link";
import { usePathname, useRouter } from "next/navigation";
import { homeFor, useRequireUser } from "@/lib/auth";
import type { Role } from "@/lib/types";

type Item = { href: string; label: string; roles?: Role[] };

export function Shell({
  area,
  items,
  roles,
  children,
}: {
  area: string;
  items: Item[];
  roles: string;
  children: React.ReactNode;
}) {
  const { user, ready, logout } = useRequireUser(roles);
  const pathname = usePathname();
  const router = useRouter();

  if (!ready || !user) {
    return <p className="p-10 text-sm text-slate-500">Loading…</p>;
  }

  const visible = items.filter((item) => !item.roles || item.roles.includes(user.role));

  return (
    <div className="min-h-screen lg:grid lg:grid-cols-[15.5rem_1fr]">
      <aside className="no-print border-b border-slate-800 bg-slate-900 text-slate-100 lg:border-b-0 lg:border-r">
        <div className="flex items-center justify-between px-4 py-4 lg:block">
          <Link href={homeFor(user)} className="block">
            <span className="text-base font-semibold tracking-tight">eInstitute</span>
            <span className="mt-0.5 block text-xs text-slate-400">{area}</span>
          </Link>
          <p className="mt-3 hidden text-sm text-slate-300 lg:block">{user.tenant?.name ?? user.name}</p>
        </div>
        <nav className="flex gap-1 overflow-x-auto px-2 pb-3 lg:block lg:space-y-0.5 lg:px-2">
          {visible.map((item) => {
            const active = pathname === item.href || (item.href !== "/desk" && item.href !== "/platform" && pathname.startsWith(item.href));

            return (
              <Link
                key={item.href}
                href={item.href}
                className={`block whitespace-nowrap rounded-md px-3 py-2 text-sm ${active ? "bg-slate-800 font-medium text-white" : "text-slate-300 hover:bg-slate-800/70 hover:text-white"}`}
              >
                {item.label}
              </Link>
            );
          })}
        </nav>
      </aside>
      <div className="min-w-0">
        <header className="no-print flex h-14 items-center justify-between border-b border-line bg-white px-5 lg:px-8">
          <p className="text-sm text-slate-600">{user.name} · {user.role?.replaceAll("_", " ")}</p>
          <button
            className="text-sm font-medium text-slate-600 hover:text-slate-900"
            onClick={async () => {
              await logout();
              router.replace("/");
            }}
          >
            Sign out
          </button>
        </header>
        <main className="px-5 py-6 lg:px-8 lg:py-8">{children}</main>
      </div>
    </div>
  );
}
