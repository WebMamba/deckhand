/**
 * The Slidev iframe, seen from the page: which page it shows, and a way to show another.
 * They talk through postMessage — Slidev runs on its own port — with the bridge in
 * slidev/global-top.vue.
 */
class Slidev extends EventTarget {
    page = 1;
    total = 0;
    #frame = null;
    #origin = null;
    #pending = null; // a page Slidev does not have yet: the file was just written

    attach(frame) {
        this.#frame = frame;
        this.#origin = new URL(frame.src).origin;
        const onMessage = (event) => this.#receive(event);
        window.addEventListener('message', onMessage);

        return () => window.removeEventListener('message', onMessage);
    }

    /** Shows a page, from 1 — as soon as Slidev has it, when the file was just written. */
    go(page) {
        if (page > this.total) {
            this.#pending = page;
            return;
        }
        this.#pending = null;
        this.#frame?.contentWindow.postMessage({ source: 'deckhand-page', type: 'go', page }, this.#origin);
    }

    #receive(event) {
        if (event.source !== this.#frame?.contentWindow || event.data?.source !== 'deckhand-slidev') return;

        if (event.data.type === 'page') {
            this.page = event.data.page;
            this.total = event.data.total;
            if (this.#pending !== null && this.#pending <= this.total) this.go(this.#pending);
            this.dispatchEvent(new CustomEvent('page', { detail: { page: this.page, total: this.total } }));
        }
        if (event.data.type === 'toggle-chat') this.dispatchEvent(new CustomEvent('toggle-chat'));
    }
}

export const slidev = new Slidev();
