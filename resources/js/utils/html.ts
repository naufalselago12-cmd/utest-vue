export function htmlToPlainText(html: string, preserveBreaks = false): string {
    if (!html) return '';
    const input = preserveBreaks
        ? html.replace(/<br\s*\/?>/gi, '\n').replace(/<\/p>\s*<p[^>]*>/gi, '\n\n')
        : html;
    const doc = new DOMParser().parseFromString(input, 'text/html');
    return (doc.body.textContent ?? '').trim();
}
