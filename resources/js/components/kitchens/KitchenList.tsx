import {
	Check,
	Copy,
	ExternalLink,
	MapPin,
	Phone,
	Plus,
	Store,
} from "lucide-react"
import ConfirmButton from "@/components/kitchens/ConfirmButton"
import { kes } from "@/components/kitchens/amounts"
import HeroHeading from "@/components/hero-heading"
import HeroIcon from "@/components/hero-icon"
import { Badge } from "@/components/ui/badge"
import { Button } from "@/components/ui/button"
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card"
import { Link } from "@/components/ui/link"
import { Skeleton } from "@/components/ui/skeleton"
import { Switch } from "@/components/ui/switch"
import { useClipboard } from "@/hooks/use-clipboard"
import toast from "@/lib/toast"
import {
	errorMessage,
	useDeleteKitchen,
	useKitchens,
	useUpdateKitchen,
	type Kitchen,
} from "@/queries/kitchens"
import { opensAtText } from "@/lib/opening-hours"

/** Open/closed straight from the list, so closing up is one tap. */
function OpenSwitch({ kitchen }: { kitchen: Kitchen }) {
	const updateKitchen = useUpdateKitchen(kitchen.id)

	return (
		<Switch
			aria-label={`${kitchen.name} is taking orders`}
			checked={kitchen.isOpen}
			disabled={updateKitchen.isPending}
			onCheckedChange={(isOpen) =>
				updateKitchen.mutate(
					{ isOpen },
					{
						onSuccess: () =>
							toast.success(
								isOpen
									? `${kitchen.name} is taking orders`
									: `${kitchen.name} is closed`
							),
						onError: (error) =>
							toast.error("Couldn't change that", {
								description: errorMessage(error, "Please try again."),
							}),
					}
				)
			}
		/>
	)
}

function KitchenCard({ kitchen }: { kitchen: Kitchen }) {
	const [copied, copy] = useClipboard()
	const deleteKitchen = useDeleteKitchen()

	return (
		<Card className="overflow-hidden">
			<CardHeader className="pb-3">
				<div className="flex items-start justify-between gap-3">
					<div className="min-w-0">
						<CardTitle className="truncate">{kitchen.name}</CardTitle>
						<p className="mt-1 flex items-center gap-1 text-sm text-muted-foreground">
							<MapPin className="size-3.5 shrink-0" />
							<span className="truncate">{kitchen.location}</span>
						</p>
					</div>
					<div className="flex items-center gap-2">
						<Badge
							variant={kitchen.isOpenNow ? "default" : "secondary"}
							title={
								kitchen.isOpen && !kitchen.isOpenNow
									? "Taking orders, but outside its hours"
									: undefined
							}>
							{kitchen.isOpenNow
								? "Open"
								: (opensAtText(kitchen.opensAt) ?? "Closed")}
						</Badge>
						<OpenSwitch kitchen={kitchen} />
					</div>
				</div>
			</CardHeader>
			<CardContent className="space-y-4">
				<div className="grid grid-cols-3 gap-2 text-center text-sm">
					<div className="rounded-lg bg-muted/50 p-2">
						<p className="text-lg font-semibold tabular-nums">
							{kitchen.openOrdersCount ?? 0}
						</p>
						<p className="text-xs text-muted-foreground">Open orders</p>
					</div>
					<div className="rounded-lg bg-muted/50 p-2">
						<p className="text-lg font-semibold tabular-nums">
							{kitchen.menuItemsCount ?? 0}
						</p>
						<p className="text-xs text-muted-foreground">Menu items</p>
					</div>
					<div className="rounded-lg bg-muted/50 p-2">
						<p className="text-lg font-semibold tabular-nums">
							{kitchen.deliveryFee > 0 ? kes(kitchen.deliveryFee) : "Free"}
						</p>
						<p className="text-xs text-muted-foreground">Delivery</p>
					</div>
				</div>

				{/* Share Link Start */}
				<div className="space-y-1">
					<p className="text-xs font-medium text-muted-foreground">
						Share this link with your customers
					</p>
					<div className="flex items-center gap-2 rounded-lg border bg-muted/30 p-2">
						<span className="min-w-0 flex-1 truncate font-mono text-xs">
							{kitchen.url}
						</span>
						<Button
							type="button"
							size="icon"
							variant="ghost"
							aria-label="Copy link"
							onClick={() =>
								copy(kitchen.url).then(
									(ok) => ok && toast.success("Link copied")
								)
							}>
							{copied === kitchen.url ? (
								<Check className="size-4" />
							) : (
								<Copy className="size-4" />
							)}
						</Button>
						<a
							href={kitchen.url}
							target="_blank"
							rel="noreferrer"
							aria-label="Open the menu"
							className="inline-flex size-9 items-center justify-center rounded-md hover:bg-accent">
							<ExternalLink className="size-4" />
						</a>
					</div>
				</div>
				{/* Share Link End */}

				<div className="flex flex-wrap items-center justify-between gap-2">
					<a
						href={`tel:${kitchen.phone}`}
						className="flex items-center gap-1 text-sm text-primary hover:underline">
						<Phone className="size-3.5" />
						{kitchen.phone}
					</a>
					<div className="flex gap-2">
						<Link
							href={`/admin/menu?kitchenId=${kitchen.id}`}
							variant="outline"
							size="sm"
							text="Menu"
						/>
						<Link
							href={`/admin/kitchens/${kitchen.id}/edit`}
							variant="outline"
							size="sm"
							text="Edit"
						/>
						<ConfirmButton
							title={`Delete ${kitchen.name}?`}
							description="Its menu and every order are deleted too. This can't be undone."
							confirmText="Delete kitchen"
							size="sm"
							disabled={deleteKitchen.isPending}
							onConfirm={() =>
								deleteKitchen.mutate(kitchen.id, {
									onSuccess: (response) => toast.success(response.message),
									onError: (error) =>
										toast.error(`Couldn't delete ${kitchen.name}`, {
											description: errorMessage(error, "Please try again."),
										}),
								})
							}>
							Delete
						</ConfirmButton>
					</div>
				</div>
			</CardContent>
		</Card>
	)
}

/** The user's kitchens, each with its share link and an open/closed switch. */
export default function KitchenList() {
	const { data: kitchens, isLoading } = useKitchens({ perPage: 100 })

	return (
		<div className="space-y-6">
			{/* Total Start */}
			<Card className="overflow-hidden">
				<CardContent className="flex items-center justify-between gap-4">
					<HeroHeading
						heading="Kitchens"
						data={kitchens?.meta.total}
					/>
					<HeroIcon icon="Store" />
				</CardContent>
			</Card>
			{/* Total End */}

			<div className="flex justify-end">
				<Link
					href="/admin/kitchens/create"
					variant="solid"
					size="sm"
					icon={<Plus className="size-4" />}
					text="Add kitchen"
				/>
			</div>

			{isLoading ? (
				<div className="grid gap-4 md:grid-cols-2">
					<Skeleton className="h-72 rounded-xl" />
					<Skeleton className="h-72 rounded-xl" />
				</div>
			) : kitchens?.data.length ? (
				<div className="grid gap-4 md:grid-cols-2">
					{kitchens.data.map((kitchen) => (
						<KitchenCard
							key={kitchen.id}
							kitchen={kitchen}
						/>
					))}
				</div>
			) : (
				<Card>
					<CardContent className="space-y-4 py-10 text-center">
						<Store className="mx-auto size-10 text-muted-foreground" />
						<div>
							<p className="font-medium">No kitchen yet</p>
							<p className="text-sm text-muted-foreground">
								Add your kitchen, put a few dishes on the menu and share the
								link with your neighbours.
							</p>
						</div>
						<Link
							href="/admin/kitchens/create"
							variant="solid"
							size="sm"
							icon={<Plus className="size-4" />}
							text="Add your kitchen"
						/>
					</CardContent>
				</Card>
			)}
		</div>
	)
}
