import { useState } from "react"
import { Search } from "lucide-react"
import PersonCell from "@/components/super/PersonCell"
import { useDebouncedValue } from "@/components/super/use-debounced-value"
import { DataTable } from "@/components/ui/data-table"
import {
	Card,
	CardContent,
	CardDescription,
	CardHeader,
	CardTitle,
} from "@/components/ui/card"
import { Input } from "@/components/ui/input"
import { Head } from "@/lib/spa"
import { useSuperReferrals, type SuperReferrer } from "@/queries/super"

/** Who brought whom to Black Pepper, and how many of them run a kitchen. */
export default function SuperReferralsPage() {
	const [search, setSearch] = useState("")
	const [page, setPage] = useState(1)
	const debouncedSearch = useDebouncedValue(search.trim())
	const { data, isLoading } = useSuperReferrals(debouncedSearch, page)

	return (
		<>
			<Head title="Referrals" />

			<Card className="gap-4 py-4 sm:py-6">
				<CardHeader className="px-4 sm:px-6">
					<CardTitle className="text-base">Referrers</CardTitle>
					<CardDescription>
						Active referrals have set up a kitchen.
					</CardDescription>
				</CardHeader>
				<CardContent className="space-y-4 px-4 sm:px-6">
					<div className="relative">
						{/* Search Start */}
						<Input
							label="Search by name"
							value={search}
							inputMode="search"
							onChange={(event) => {
								setSearch(event.target.value)
								setPage(1)
							}}
						/>
						{/* Search End */}
						<Search className="pointer-events-none absolute top-1/2 right-4 size-4 -translate-y-1/2 text-muted-foreground" />
					</div>
					<DataTable<SuperReferrer>
						rows={data?.data}
						loading={isLoading}
						getKey={(row) => row.userId}
						meta={data?.meta}
						onPageChange={setPage}
						emptyMessage={
							debouncedSearch
								? `No referrers match "${debouncedSearch}"`
								: "Nobody has referred anyone yet"
						}
						columns={[
							{
								key: "referrer",
								header: "Referrer",
								cell: (row) => (
									<PersonCell
										name={row.name}
										avatar={row.avatar}
										detail={row.phone ?? row.email}
									/>
								),
							},
							{
								key: "referrals",
								header: "Referrals",
								cell: (row) => (
									<span className="tabular-nums">{row.referralsCount}</span>
								),
							},
							{
								key: "active",
								header: "Active",
								cell: (row) => (
									<span className="tabular-nums">
										{row.activeReferralsCount}
									</span>
								),
							},
						]}
					/>
				</CardContent>
			</Card>
		</>
	)
}

SuperReferralsPage.layout = {
	breadcrumbs: [
		{ title: "Dashboard", href: "/super/dashboard" },
		{ title: "Referrals", href: "/super/referrals" },
	],
}
