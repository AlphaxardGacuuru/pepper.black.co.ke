import {
	Check,
	Copy,
	ExternalLink,
	MapPin,
	Phone,
	Plus,
	Store as StoreIcon,
} from "lucide-react"
import ConfirmButton from "@/components/stores/ConfirmButton"
import { kes } from "@/components/stores/amounts"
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
	useDeleteStore,
	useStores,
	useUpdateStore,
	type Store,
} from "@/queries/stores"
import { opensAtText } from "@/lib/opening-hours"

/** Open/closed straight from the list, so closing up is one tap. */
function OpenSwitch({ store }: { store: Store }) {
	const updateStore = useUpdateStore(store.id)

	return (
		<Switch
			aria-label={`${store.name} is taking orders`}
			checked={store.isOpen}
			disabled={updateStore.isPending}
			onCheckedChange={(isOpen) =>
				updateStore.mutate(
					{ isOpen },
					{
						onSuccess: () =>
							toast.success(
								isOpen
									? `${store.name} is taking orders`
									: `${store.name} is closed`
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

function StoreCard({ store }: { store: Store }) {
	const [copied, copy] = useClipboard()
	const deleteStore = useDeleteStore()

	return (
		<Card className="overflow-hidden">
			<CardHeader className="pb-3">
				<div className="flex items-start justify-between gap-3">
					<div className="min-w-0">
						<CardTitle className="truncate">{store.name}</CardTitle>
						<p className="mt-1 flex items-center gap-1 text-sm text-muted-foreground">
							<MapPin className="size-3.5 shrink-0" />
							<span className="truncate">{store.location}</span>
						</p>
					</div>
					<div className="flex items-center gap-2">
						<Badge
							variant={store.isOpenNow ? "default" : "secondary"}
							title={
								store.isOpen && !store.isOpenNow
									? "Taking orders, but outside its hours"
									: undefined
							}>
							{store.isOpenNow
								? "Open"
								: (opensAtText(store.opensAt) ?? "Closed")}
						</Badge>
						<OpenSwitch store={store} />
					</div>
				</div>
			</CardHeader>
			<CardContent className="space-y-4">
				<div className="grid grid-cols-3 gap-2 text-center text-sm">
					<div className="rounded-lg bg-muted/50 p-2">
						<p className="text-lg font-semibold tabular-nums">
							{store.openOrdersCount ?? 0}
						</p>
						<p className="text-xs text-muted-foreground">Open orders</p>
					</div>
					<div className="rounded-lg bg-muted/50 p-2">
						<p className="text-lg font-semibold tabular-nums">
							{store.menuItemsCount ?? 0}
						</p>
						<p className="text-xs text-muted-foreground">Menu items</p>
					</div>
					<div className="rounded-lg bg-muted/50 p-2">
						<p className="text-lg font-semibold tabular-nums">
							{store.deliveryFee > 0 ? kes(store.deliveryFee) : "Free"}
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
							{store.url}
						</span>
						<Button
							type="button"
							size="icon"
							variant="ghost"
							aria-label="Copy link"
							onClick={() =>
								copy(store.url).then((ok) => ok && toast.success("Link copied"))
							}>
							{copied === store.url ? (
								<Check className="size-4" />
							) : (
								<Copy className="size-4" />
							)}
						</Button>
						<a
							href={store.url}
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
						href={`tel:${store.phone}`}
						className="flex items-center gap-1 text-sm text-primary hover:underline">
						<Phone className="size-3.5" />
						{store.phone}
					</a>
					<div className="flex gap-2">
						<Link
							href={`/admin/menu?storeId=${store.id}`}
							variant="outline"
							size="sm"
							text="Menu"
						/>
						<Link
							href={`/admin/stores/${store.id}/edit`}
							variant="outline"
							size="sm"
							text="Edit"
						/>
						<ConfirmButton
							title={`Delete ${store.name}?`}
							description="Its menu and every order are deleted too. This can't be undone."
							confirmText="Delete store"
							size="sm"
							disabled={deleteStore.isPending}
							onConfirm={() =>
								deleteStore.mutate(store.id, {
									onSuccess: (response) => toast.success(response.message),
									onError: (error) =>
										toast.error(`Couldn't delete ${store.name}`, {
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

/** The user's stores, each with its share link and an open/closed switch. */
export default function StoreList() {
	const { data: stores, isLoading } = useStores({ perPage: 100 })

	return (
		<div className="space-y-6">
			{/* Total Start */}
			<Card className="overflow-hidden">
				<CardContent className="flex items-center justify-between gap-4">
					<HeroHeading
						heading="Stores"
						data={stores?.meta.total}
					/>
					<HeroIcon icon="Store" />
				</CardContent>
			</Card>
			{/* Total End */}

			<div className="flex justify-end">
				<Link
					href="/admin/stores/create"
					variant="outline"
					size="sm"
					icon={<Plus className="size-4" />}
					text="Add store"
				/>
			</div>

			{isLoading ? (
				<div className="grid gap-4 md:grid-cols-2">
					<Skeleton className="h-72 rounded-xl" />
					<Skeleton className="h-72 rounded-xl" />
				</div>
			) : stores?.data.length ? (
				<div className="grid gap-4 md:grid-cols-2">
					{stores.data.map((store) => (
						<StoreCard
							key={store.id}
							store={store}
						/>
					))}
				</div>
			) : (
				<Card>
					<CardContent className="space-y-4 py-10 text-center">
						<StoreIcon className="mx-auto size-10 text-muted-foreground" />
						<div>
							<p className="font-medium">No store yet</p>
							<p className="text-sm text-muted-foreground">
								Add your store, put a few dishes on the menu and share the link
								with your neighbours.
							</p>
						</div>
						<Link
							href="/admin/stores/create"
							variant="outline"
							size="sm"
							icon={<Plus className="size-4" />}
							text="Add your store"
						/>
					</CardContent>
				</Card>
			)}
		</div>
	)
}
