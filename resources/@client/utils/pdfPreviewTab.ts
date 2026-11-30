export function openLoadingTab(loadingText = 'Menyiapkan dokumen...'): Window | null {
  const tab = window.open('', '_blank')
  if (!tab) return null

  tab.document.title = 'Menyiapkan dokumen...'
  tab.document.head.insertAdjacentHTML('beforeend', `<style>
    html, body {
      margin: 0;
      height: 100%;
      display: flex;
      align-items: center;
      justify-content: center;
      font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
      background: #f8fafc;
      color: #475569;
    }
    .wrap { display: flex; flex-direction: column; align-items: center; gap: 12px; }
    .spinner {
      width: 32px;
      height: 32px;
      border: 3px solid #cbd5e1;
      border-top-color: #2563eb;
      border-radius: 50%;
      animation: spin 0.8s linear infinite;
    }
    @keyframes spin { to { transform: rotate(360deg); } }
  </style>`)
  tab.document.body.innerHTML = `<div class="wrap">
    <div class="spinner"></div>
    <div>${loadingText}</div>
  </div>`

  return tab
}

export function openPdfLoadingTab(): Window | null {
  return openLoadingTab('Menyiapkan dokumen PDF...')
}

export function downloadPdfBlob(data: BlobPart, contentDisposition: string | undefined, fallbackFilename: string): void {
  const encoded = contentDisposition?.match(/filename\*=UTF-8''([^;]+)/i)?.[1]
  const plain = contentDisposition?.match(/filename="?([^";]+)"?/i)?.[1]

  let filename = plain || fallbackFilename
  if (encoded) {
    try {
      filename = decodeURIComponent(encoded)
    } catch {
      filename = plain || fallbackFilename
    }
  }

  const url = URL.createObjectURL(new Blob([data], { type: 'application/pdf' }))
  const anchor = document.createElement('a')
  anchor.href = url
  anchor.download = filename
  document.body.appendChild(anchor)
  anchor.click()
  anchor.remove()
  setTimeout(() => URL.revokeObjectURL(url), 1000)
}
