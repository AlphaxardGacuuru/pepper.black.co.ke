import { useState } from "react"
import type { FormEvent } from "react"
import { ArrowRight, Webhook } from "lucide-react"
import Heading from "@/components/heading"
import StatusBadge from "@/components/super/StatusBadge"
import { Button } from "@/components/ui/button"
import {
	Card,
	CardContent,
	CardDescription,
	CardHeader,
	CardTitle,
} from "@/components/ui/card"
import { DataTable } from "@/components/ui/data-table"
import { Input } from "@/components/ui/input"
import { Link } from "@/components/ui/link"
import { Skeleton } from "@/components/ui/skeleton"
import { Spinner } from "@/components/ui/spinner"
import { Head } from "@/lib/spa"
import toast from "@/lib/toast"
import {
	type Setting,
	useIntegrations,
	useSaveSetting,
	useSettings,
	useSubscribeKopokopo,
} from "@/queries/settings"
import { errorMessage } from "@/queries/super"

const LOAN_INTEREST = "loan_interest"

function words(value: string) {
	return value
		.split("_")
		.map((word) => word.charAt(0).toUpperCase() + word.slice(1))
		.join(" ")
}

function formatDate(value: string | null) {
	return value
		? new Date(value).toLocaleDateString("en-GB", {
				day: "numeric",
				month: "short",
				year: "numeric",
			})
		: "-"
}

function KopokopoCard() {
	const [page, setPage] = useState(1)
	const {
		data: integrations,
		isLoading,
		isError,
	} = useIntegrations("kopokopo", page)
	const subscribe = useSubscribeKopokopo()

	const onSubscribe = () =>
		subscribe.mutate(undefined, {
			onSuccess: (response) => toast.success(response.message),
			onError: (error) =>
				toast.error("Couldn't subscribe the webhook", {
					description: errorMessage(error, "Please try again."),
				}),
		})

	return (
		<Card>
			<CardHeader>
				<div className="flex flex-wrap items-start justify-between gap-3">
					<div>
						<CardTitle>Kopokopo</CardTitle>
						<CardDescription>
							Webhook subscriptions that record M-Pesa till payments.
						</CardDescription>
					</div>
					<Button
						size="sm"
						disabled={subscribe.isPending}
						onClick={onSubscribe}>
						{subscribe.isPending ? <Spinner /> : <Webhook />}
						Subscribe to webhook
					</Button>
				</div>
			</CardHeader>
			<CardContent>
				{isError ? (
					<p className="py-8 text-center text-sm text-muted-foreground">
						The integrations couldn't be loaded.
					</p>
				) : (
					<DataTable
						rows={integrations?.data}
						loading={isLoading}
						getKey={(integration) => String(integration.id)}
						emptyMessage="No Kopokopo webhooks yet"
						meta={integrations?.meta}
						onPageChange={setPage}
						columns={[
							{
								key: "event",
								header: "Event type",
								className: "font-medium",
								cell: (integration) => words(integration.event_type),
							},
							{
								key: "status",
								header: "Status",
								cell: (integration) => (
									<StatusBadge status={words(integration.status)} />
								),
							},
							{
								key: "created",
								header: "Created",
								className: "whitespace-nowrap",
								cell: (integration) => formatDate(integration.created_at),
							},
						]}
					/>
				)}
			</CardContent>
		</Card>
	)
}

function settingValue(settings: Setting[] | undefined, key: string): string {
	const value = settings?.find((setting) => setting.key === key)?.value

	return value === null || value === undefined ? "" : String(value)
}

function LoanInterestForm({ initial }: { initial: string }) {
	const [interest, setInterest] = useState(initial)
	const saveSetting = useSaveSetting()

	const onSubmit = (event: FormEvent<HTMLFormElement>) => {
		event.preventDefault()

		saveSetting.mutate(
			{ key: LOAN_INTEREST, value: interest },
			{
				onSuccess: (response) => toast.success(response.message),
				onError: (error) =>
					toast.error("Couldn't save the interest rate", {
						description: errorMessage(error, "Please try again."),
					}),
			}
		)
	}

	return (
		<form
			className="flex flex-col gap-3 sm:flex-row sm:items-end"
			onSubmit={onSubmit}>
			<div className="flex-1">
				<Input
					label="Interest rate (%)"
					type="number"
					min={0}
					step="0.01"
					value={interest}
					onChange={(event) => setInterest(event.target.value)}
					required
				/>
			</div>
			<Button
				type="submit"
				disabled={saveSetting.isPending}>
				{saveSetting.isPending && <Spinner />}
				Save interest rate
			</Button>
		</form>
	)
}

function LoanCard() {
	const { data: settings, isLoading, isError } = useSettings()

	return (
		<Card>
			<CardHeader>
				<CardTitle>Loans</CardTitle>
				<CardDescription>
					The default interest rate suggested on new loans.
				</CardDescription>
			</CardHeader>
			<CardContent>
				{isLoading && <Skeleton className="h-10 w-full" />}
				{isError && (
					<p className="text-sm text-muted-foreground">
						The settings couldn't be loaded.
					</p>
				)}
				{settings && (
					<LoanInterestForm initial={settingValue(settings, LOAN_INTEREST)} />
				)}
			</CardContent>
		</Card>
	)
}

export default function SuperSettings() {
	return (
		<>
			<Head title="Settings" />

			<Heading
				title="Settings"
				description="Platform-wide integrations and defaults."
			/>

			<div className="space-y-6">
				<KopokopoCard />
				<LoanCard />

				<Card>
					<CardHeader>
						<div className="flex flex-wrap items-center justify-between gap-3">
							<div>
								<CardTitle>Referrals</CardTitle>
								<CardDescription>
									Commission and minimum payout are set on the referrals page.
								</CardDescription>
							</div>
							<Link
								href="/super/referrals"
								variant="outline"
								size="sm">
								Referral settings
								<ArrowRight className="size-4" />
							</Link>
						</div>
					</CardHeader>
				</Card>
			</div>
		</>
	)
}

SuperSettings.layout = {
	breadcrumbs: [
		{ title: "Super", href: "/super/dashboard" },
		{ title: "Settings", href: "/super/settings" },
	],
}
