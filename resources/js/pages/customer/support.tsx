import { SupportPage } from "@/components/support/support-page"

/** The same help chat as in the admin portal, from the customer portal. */
export default function CustomerSupportPage() {
	return <SupportPage />
}

CustomerSupportPage.layout = {
	breadcrumbs: [
		{ title: "Dashboard", href: "/customer/dashboard" },
		{ title: "Help & support", href: "/customer/support" },
	],
}
