import { Controller } from '@hotwired/stimulus';

/**
 * The outline card: the speaker edits the title, the length and the parts, then answers
 * the interrupt with an `ag-ui:resume` event, in AG-UI's "approve with edits" shape:
 * `{ approved, editedArgs }`, the edited outline replacing the proposed one whole.
 */
export default class extends Controller {
    static targets = ['title', 'minutes', 'parts', 'part'];

    connect() {
        this.renumber();
        this.partTargets.forEach((field) => this.size(field));
    }

    write() {
        this.answer({
            approved: true,
            editedArgs: {
                title: this.titleTarget.value.trim(),
                minutes: Number.parseInt(this.minutesTarget.value, 10) || 0,
                parts: this.partTargets.map((field) => field.value.trim()).filter((part) => part !== ''),
            },
        });
    }

    decline() {
        this.answer({ approved: false });
    }

    answer(payload) {
        const interruptId = this.element.closest('[data-ag-ui-interrupt-id]')?.dataset.agUiInterruptId;
        this.dispatch('resume', { prefix: 'ag-ui', detail: { interruptId, payload } });
    }

    add() {
        const last = this.partsTarget.lastElementChild;
        const part = last.cloneNode(true);
        const field = part.querySelector('textarea');
        field.value = '';
        this.partsTarget.appendChild(part);
        this.renumber();
        field.focus();
    }

    remove(event) {
        if (this.partsTarget.children.length === 1) return;
        event.target.closest('li').remove();
        this.renumber();
    }

    up(event) {
        const part = event.target.closest('li');
        part.previousElementSibling?.before(part);
        this.renumber();
    }

    down(event) {
        const part = event.target.closest('li');
        part.nextElementSibling?.after(part);
        this.renumber();
    }

    fit(event) {
        this.size(event.target);
    }

    size(field) {
        field.style.height = 'auto';
        field.style.height = `${field.scrollHeight}px`;
    }

    renumber() {
        [...this.partsTarget.children].forEach((part, i) => {
            part.querySelector('.outline-number').textContent = `${i + 1}.`;
        });
    }
}
