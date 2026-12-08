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
    return <p className="p-10 text-ink/60">Opening the desk…</p>;
  }

  const visible = items.filter((item) => !item.roles || item.roles.includes(user.role));

  return (
    <div className="min-h-screen lg:grid lg:grid-cols-[17rem_1fr]">
      <aside className="no-print bg-mist text-palm-deep">
        <div className="flex items-center justify-between px-5 py-5 lg:block">
          <Link href={homeFor(user)} className="block">
            <span className="font-serif text-2xl">eInstitute</span>
            <span className="mt-1 block text-xs uppercase tracking-[0.16em] text-palm">{area}</span>
          </Link>
          <p className="mt-4 hidden text-sm text-palm-deep/70 lg:block">{user.tenant?.name ?? user.name}</p>
        </div>
        <nav className="flex gap-2 overflow-x-auto px-3 pb-4 lg:block lg:space-y-1 lg:px-3">
          {visible.map((item) => {
            const active = pathname === item.href || (item.href !== "/desk" && item.href !== "/platform" && pathname.startsWith(item.href));

            return (
              <Link
                key={item.href}
                href={item.href}
                className={`block whitespace-nowrap rounded-lg px-3 py-2 text-sm ${active ? "bg-card text-palm-deep" : "text-palm-deep/75 hover:bg-white/70"}`}
              >
                {item.label}
              </Link>
            );
          })}
        </nav>
      </aside>
      <div>
        <header className="no-print flex items-center justify-between border-b border-line px-5 py-4 lg:px-8">
          <p className="text-sm text-ink/70">{user.name} · {user.role?.replaceAll("_", " ")}</p>
          <button
            className="text-sm text-ink/70 underline-offset-4 hover:underline"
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
