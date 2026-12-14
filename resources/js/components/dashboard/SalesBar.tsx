import { Bar, BarChart, CartesianGrid, XAxis, YAxis } from "recharts"
import {
	ChartContainer,
	ChartTooltip,
	ChartTooltipContent,
} from "@/components/ui/chart"
import type { SalesDay } from "@/queries/dashboard"

const chartConfig = {
	sales: { label: "Sales (KES)", color: "var(--primary)" },
}

/** The last 7 days of sales, one bar a day. One series, so the title names it. */
export default function SalesBar({ days }: { days: SalesDay[] }) {
	const chartData = days.map((day) => ({
		day: new Date(`${day.date}T00:00:00`).toLocaleDateString("en-KE", {
			weekday: "short",
		}),
		sales: day.sales,
		orders: day.orders,
	}))

	return (
		<div className="h-64 w-full">
			<ChartContainer
				config={chartConfig}
				className="h-full w-full">
				<BarChart
					data={chartData}
					margin={{ top: 8, right: 8, left: 0, bottom: 0 }}>
					<CartesianGrid
						vertical={false}
						strokeOpacity={0.4}
					/>
					<XAxis
						dataKey="day"
						tickLine={false}
						axisLine={false}
						tickMargin={8}
					/>
					<YAxis
						tickLine={false}
						axisLine={false}
						width={48}
						tickFormatter={(value: number) => value.toLocaleString("en-US")}
					/>
					<ChartTooltip
						cursor={{ fillOpacity: 0.1 }}
						content={<ChartTooltipContent />}
					/>
					<Bar
						dataKey="sales"
						fill="var(--color-sales)"
						radius={[4, 4, 0, 0]}
						maxBarSize={32}
					/>
				</BarChart>
			</ChartContainer>
		</div>
	)
}
