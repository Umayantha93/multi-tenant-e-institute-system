"use client";

import { Shell } from "@/components/shell";
import type { Role } from "@/lib/types";

const ITEMS: { href: string; label: string; roles?: Role[] }[] = [
  { href: "/desk", label: "Today" },
  { href: "/desk/students", label: "Students" },
  { href: "/desk/classes", label: "Classes" },
  { href: "/desk/attendance", label: "Attendance", roles: ["owner", "admin", "cashier", "teacher"] },
  { href: "/desk/fees", label: "Fees", roles: ["owner", "admin", "cashier"] },
  { href: "/desk/teachers", label: "Teachers", roles: ["owner", "admin"] },
  { href: "/desk/payouts", label: "Payouts", roles: ["owner", "admin", "teacher"] },
  { href: "/desk/messages", label: "WhatsApp", roles: ["owner", "admin"] },
  { href: "/desk/reports", label: "Reports", roles: ["owner", "admin", "teacher"] },
  { href: "/desk/settings", label: "Institute", roles: ["owner", "admin"] },
];

export default function DeskLayout({ children }: { children: React.ReactNode }) {
  return (
    <Shell area="Institute desk" roles="owner,admin,cashier,teacher" items={ITEMS}>
      {children}
    </Shell>
  );
}
