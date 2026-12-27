/** Looks like a secondary button. A real link lets the browser save the file by itself, however large it is. */
export function DownloadLink({ href, children }: { href: string; children: string }) {
  return (
    <a href={href} download className="inline-flex items-center rounded-md border border-control px-4 py-2 text-sm font-medium whitespace-nowrap hover:bg-selected pointer-coarse:min-h-11">
      {children}
    </a>
  )
}
