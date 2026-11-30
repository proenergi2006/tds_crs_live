import axios from 'axios'

import { useNotification } from '@/components/SystemDesign/Notification/useNotification'

import { openLoadingTab } from '@/utils/pdfPreviewTab'
import { FORBIDDEN_ACTION_MESSAGE } from '@/utils/http-error-route'

async function readBlobMessage(data: unknown): Promise<string | null> {
  if (!(data instanceof Blob)) return null

  try {
    const parsed = JSON.parse(await data.text())

    return typeof parsed?.message === 'string' && parsed.message !== '' ? parsed.message : null
  } catch {
    return null
  }
}

export async function openPrivateFile(url: string, loadingText?: string): Promise<void> {
  const { error: notifyError } = useNotification()
  const tab = openLoadingTab(loadingText)

  try {
    const response = await axios.get<Blob>(url, { responseType: 'blob' })
    const objectUrl = URL.createObjectURL(response.data)

    if (tab) {
      tab.location.href = objectUrl
    } else {
      window.open(objectUrl, '_blank')
    }

    setTimeout(() => URL.revokeObjectURL(objectUrl), 60_000)
  } catch (e: any) {
    tab?.close()

    const status = e?.response?.status
    const backendMessage = await readBlobMessage(e?.response?.data)
    const message = status === 404
      ? 'Dokumen tidak ditemukan.'
      : status === 403
        ? FORBIDDEN_ACTION_MESSAGE
        : backendMessage ?? 'Gagal membuka dokumen.'

    notifyError('Gagal', message)
  }
}
