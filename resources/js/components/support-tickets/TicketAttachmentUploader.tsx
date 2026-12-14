import { useRef } from "react"
import { FilePond, registerPlugin } from "react-filepond"
import type { FilePondFile, FilePondServerConfigProps } from "filepond"
import FilePondPluginFileValidateSize from "filepond-plugin-file-validate-size"
import FilePondPluginFileValidateType from "filepond-plugin-file-validate-type"
import FilePondPluginImageExifOrientation from "filepond-plugin-image-exif-orientation"
import FilePondPluginImagePreview from "filepond-plugin-image-preview"
import "filepond/dist/filepond.min.css"
import "filepond-plugin-image-preview/dist/filepond-plugin-image-preview.css"
import Axios from "@/lib/axios"
import { errorMessage } from "@/queries/kitchens"

registerPlugin(
	FilePondPluginFileValidateSize,
	FilePondPluginFileValidateType,
	FilePondPluginImageExifOrientation,
	FilePondPluginImagePreview
)

/** The field FilePondController::storeSupportTicketAttachment() reads. */
const FIELD = "filepond-support-ticket-attachments"
const ENDPOINT = "api/filepond/support-tickets/attachments"

/** What the endpoint accepts (jpg, png, pdf, doc, docx up to 10 MB). */
const ACCEPTED_TYPES = [
	"image/jpeg",
	"image/png",
	"application/pdf",
	"application/msword",
	"application/vnd.openxmlformats-officedocument.wordprocessingml.document",
]

type Props = {
	/** Called with the temporary upload ids the ticket should claim. */
	onChange: (temporaryUploadIds: number[]) => void
	/** Called while files are uploading, so the form can wait. */
	onBusyChange?: (busy: boolean) => void
}

/**
 * Uploads ticket attachments as temporary uploads (through our Axios
 * client, so the token and portal headers go along); the ticket claims
 * them by id when it's saved.
 */
export default function TicketAttachmentUploader({
	onChange,
	onBusyChange,
}: Props) {
	const filesRef = useRef<FilePondFile[]>([])

	const server: FilePondServerConfigProps["server"] = {
		process: (_fieldName, file, _metadata, load, error, progress, abort) => {
			const controller = new AbortController()
			const formData = new FormData()
			formData.append(FIELD, file, file.name)

			Axios.post<string | number>(ENDPOINT, formData, {
				signal: controller.signal,
				onUploadProgress: (event) =>
					progress(!!event.total, event.loaded, event.total ?? 0),
			})
				.then((res) => load(String(res.data)))
				.catch((err: unknown) => error(errorMessage(err, "Upload failed")))

			return {
				abort: () => {
					controller.abort()
					abort()
				},
			}
		},
		revert: (uploadId, load, error) => {
			Axios.delete(`${ENDPOINT}/${uploadId}`)
				.then(() => load())
				.catch(() => error("Couldn't remove the file"))
		},
	}

	/** Report the uploaded ids (FilePond sets serverId once an upload loads). */
	const sync = (items: FilePondFile[] = filesRef.current) => {
		filesRef.current = items
		onChange(
			items
				.map((item) => Number(item.serverId))
				.filter((id) => Number.isInteger(id) && id > 0)
		)
		// FileStatus: 3 = processing, 9 = processing queued.
		onBusyChange?.(items.some((item) => [3, 9].includes(item.status)))
	}

	return (
		<FilePond
			onupdatefiles={(items) => sync(items)}
			onprocessfile={() => sync()}
			onprocessfilerevert={() => sync()}
			onprocessfilestart={() => onBusyChange?.(true)}
			name={FIELD}
			allowMultiple
			maxFiles={10}
			maxFileSize="10MB"
			acceptedFileTypes={ACCEPTED_TYPES}
			labelFileTypeNotAllowed="Only images, PDFs and Word documents"
			labelIdle='Drag & drop files or <span class="filepond--label-action">Browse</span>'
			imagePreviewMaxHeight={120}
			credits={false}
			server={server}
		/>
	)
}
