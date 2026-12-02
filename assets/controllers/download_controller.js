import { Controller } from '@hotwired/stimulus';

/**
 * The download button: Slidev prints the deck to PDF on the server, which takes some
 * seconds — the button says so, then hands the file over.
 */
export default class extends Controller {
    static values = { url: String };

    async download(event) {
        event.preventDefault();
        if (this.element.hasAttribute('data-busy')) return;

        this.element.setAttribute('data-busy', '');
        try {
            const response = await fetch(this.urlValue);
            if (!response.ok) throw new Error(`The export failed (${response.status}).`);
            const name = /filename="?([^";]+)"?/.exec(response.headers.get('Content-Disposition') ?? '')?.[1] ?? 'deck.pdf';
            const link = Object.assign(document.createElement('a'), { href: URL.createObjectURL(await response.blob()), download: name });
            link.click();
            URL.revokeObjectURL(link.href);
        } catch (error) {
            alert(error.message);
        } finally {
            this.element.removeAttribute('data-busy');
        }
    }
}
