import { SupportPage } from "@/components/support/support-page"

/** The kitchen owner's help chat with Black Pepper. */
export default function AdminSupportPage() {
	return <SupportPage />
}

AdminSupportPage.layout = {
	breadcrumbs: [
		{ title: "Dashboard", href: "/admin/dashboard" },
		{ title: "Help & support", href: "/admin/support" },
	],
}
