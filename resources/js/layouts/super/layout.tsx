import type { PropsWithChildren } from "react"

/** Super admin pages; the sidebar holds their navigation. */
export default function SuperLayout({ children }: PropsWithChildren) {
	return <div className="space-y-6 py-2 md:px-2 md:py-4">{children}</div>
}
