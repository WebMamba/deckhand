import { Controller } from '@hotwired/stimulus';
import { marked } from 'marked';
import DOMPurify from 'dompurify';
import { agent } from '../agent.js';
import { slidev } from '../slidev.js';

/**
 * Deckhand's chat, on top of the slides: renders what the agent (assets/agent.js) does,
 * and gets out of the way while it writes.
 *
 *  - open      → the drawer: the conversation, the outline to accept, the input
 *  - collapsed → the pill: what Deckhand is doing right now ("✍️ p.4 — Why AG-UI?")
 *
 * While a run changes the deck, the drawer folds into the pill so the slides show, and
 * Slidev follows each slide the agent touches — unless the speaker pinned the page they
 * are on. It opens again when the turn is over, or when the agent asks something.
 */
export default class extends Controller {
    static targets = ['drawer', 'pill', 'pillText', 'pin', 'messages', 'input', 'submit', 'placeholder', 'status', 'userTemplate', 'assistantTemplate', 'reasoningTemplate'];

    static toolLabels = {
        ask_speaker: '❓ Question',
        choose_theme: '🎨 Look',
        propose_outline: '🧭 Outline',
        list_files: '📁 Files',
        read_file: '📄 Read',
        write_file: '💾 Write',
        edit_file: '✏️ Edit',
        delete_file: '🗑️ Delete',
        set_deck_title: '🏷️ Title',
        set_deck_theme: '🎨 Theme',
        create_theme: '🖌️ New theme',
        set_progress_bar: '📶 Progress bar',
        add_slide: '✍️ New slide',
        update_slide: '✏️ Slide',
        move_slide: '↕️ Move',
        remove_slide: '🗑️ Remove',
        clear_deck: '🧹 New deck',
        get_current_slide: '👀 Current slide',
        go_to_slide: '➡️ Go to',
    };

    connect() {
        this.texts = new Map();       // messageId → { el, markdown, frame }
        this.reasonings = new Map();  // messageId → { details, summary, body, text, startedAt, frame }
        this.toolLines = new Map();   // toolCallId → { line, label, name }
        this.lastToolCallId = null;
        this.slides = null;           // the deck as last seen: what changed is where Slidev goes
        this.waiting = false;
        this.question = null;         // the interrupt the chat field answers, while one waits
        this.pinned = false;
        this.open = true;

        this.offs = [
            agent.onUserMessage(({ message }) => this.userMessage(message)),
            agent.onBusy(() => this.busy()),
            agent.onRunFinished((event) => this.runFinished(event)),
            agent.onRunError(({ message }) => this.showError(message)),
            agent.onError(({ message }) => this.showError(message)),
            agent.onIdle(() => this.idle()),
            agent.onTextMessageStart((event) => this.textStart(event)),
            agent.onTextMessageContent((event) => this.textContent(event)),
            agent.onTextMessageEnd((event) => this.textEnd(event)),
            agent.onReasoningStart((event) => this.reasoningStart(event)),
            agent.onReasoningMessageContent((event) => this.reasoningContent(event)),
            agent.onReasoningEnd((event) => this.reasoningEnd(event)),
            agent.onToolCallStart((event) => this.toolCallStart(event)),
            agent.onToolCallEnd((event) => this.toolCallEnd(event)),
            agent.onActivityChanged(() => this.activity()),
            // A run opens with a snapshot of slides.md, maybe edited in the IDE since: what
            // it changes is not the agent's doing.
            agent.onStateSnapshot(() => { this.fromFile = true; }),
            agent.onStateChanged(({ state }) => this.deckChanged(state)),
        ];

        this.onKeydown = (event) => {
            if ((event.metaKey || event.ctrlKey) && event.key.toLowerCase() === 'k') {
                event.preventDefault();
                this.toggle();
            }
        };
        this.onToggle = () => this.toggle();
        window.addEventListener('keydown', this.onKeydown);
        slidev.addEventListener('toggle-chat', this.onToggle);
        this.render();
    }

    disconnect() {
        this.offs.forEach((off) => off());
        window.removeEventListener('keydown', this.onKeydown);
        slidev.removeEventListener('toggle-chat', this.onToggle);
    }

    // — Drawer, pill, pin —

    toggle() {
        this.open = !this.open;
        this.render();
        if (this.open) this.inputTarget.focus();
    }

    show() {
        this.open = true;
        this.render();
    }

    togglePin() {
        this.pinned = !this.pinned;
        this.pinTargets.forEach((pin) => pin.toggleAttribute('data-pinned', this.pinned));
    }

    render() {
        this.drawerTarget.toggleAttribute('data-open', this.open);
        this.pillTarget.toggleAttribute('data-open', !this.open);
    }

    /** The pill says what Deckhand is doing; it pulses while it works. */
    say(text) {
        this.pillTextTarget.textContent = text;
    }

    /** Enter without Shift submits; Shift+Enter inserts a newline. */
    /**
     * Sent while a question waits (an interrupt asking for `{ answer }`): the field answers
     * it with an `ag-ui:resume` event, instead of starting a conversation turn.
     */
    answer(event) {
        if (this.question === null) return;
        event.preventDefault();
        event.stopImmediatePropagation();
        const answer = this.inputTarget.value.trim();
        if (answer === '') return;

        const card = this.messagesTarget.querySelector(`[data-ag-ui-interrupt-id="${this.question}"]`);
        const shown = card?.querySelector('[data-role="answer"]');
        if (shown) shown.textContent = `→ ${answer}`;
        card?.querySelectorAll('button').forEach((button) => { button.disabled = true; });
        this.inputTarget.value = '';
        this.dispatch('resume', { prefix: 'ag-ui', detail: { interruptId: this.question, payload: { answer } } });
    }

    maybeSend(event) {
        if (event.shiftKey) return;
        event.preventDefault();
        event.target.form.requestSubmit();
    }

    /** A button of an interrupt's component: show the choice, lock the card. */
    chose(event) {
        event.target.closest('[data-ag-ui-interrupt-id]')?.querySelectorAll('button, input, textarea').forEach((field) => { field.disabled = true; });
        event.target.setAttribute('data-chosen', '');
    }

    // — Lifecycle —

    userMessage({ content }) {
        if (this.hasPlaceholderTarget) this.placeholderTarget.remove();
        const node = this.userTemplateTarget.content.firstElementChild.cloneNode(true);
        node.querySelector('[data-role="text"]').textContent = content;
        this.messagesTarget.appendChild(node);
        this.bubble = this.appendAssistantBubble();
    }

    runFinished({ outcome }) {
        this.waiting = outcome?.type === 'interrupt';
        const question = this.waiting ? outcome.interrupts.find((interrupt) => interrupt.responseSchema?.required?.includes('answer')) : null;
        this.question = question?.id ?? null;
    }

    busy() {
        this.waiting = false;
        this.question = null;
        this.setBusy(true);
        this.say('💭 Thinking…');
    }

    /** The turn is over, or waits for the speaker: back to the conversation. */
    idle() {
        this.bubble?.querySelectorAll('.streaming-cursor').forEach((el) => el.classList.remove('streaming-cursor'));
        this.setBusy(false);
        this.say(this.waiting ? '✋ Deckhand needs you' : '⌘K Deckhand');
        this.show();
        if (!this.waiting) this.inputTarget.focus();
    }

    // — Text —

    textStart({ messageId }) {
        if (this.texts.has(messageId)) return;
        this.texts.set(messageId, { el: this.append('div', 'assistant-text streaming-cursor'), markdown: '', frame: null });
    }

    textContent({ messageId, delta }) {
        const text = this.texts.get(messageId);
        if (!text) return;
        text.markdown += delta;
        text.frame ??= requestAnimationFrame(() => {
            text.frame = null;
            this.renderMarkdown(text);
        });
    }

    textEnd({ messageId }) {
        const text = this.texts.get(messageId);
        if (!text) return;
        if (text.frame) cancelAnimationFrame(text.frame);
        text.frame = null;
        this.renderMarkdown(text);
        text.el.classList.remove('streaming-cursor');
    }

    // — Reasoning: its summary shows the sentence being written, then how long it took —

    reasoningStart({ messageId }) {
        this.bubble ??= this.appendAssistantBubble();
        const details = this.reasoningTemplateTarget.content.firstElementChild.cloneNode(true);
        this.bubble.appendChild(details);
        this.reasonings.set(messageId, { details, summary: details.querySelector('[data-role="summary"]'), body: details.querySelector('[data-role="body"]'), text: '', startedAt: performance.now(), frame: null });
    }

    reasoningContent({ delta }) {
        const reasoning = Array.from(this.reasonings.values()).at(-1);
        if (!reasoning) return;
        reasoning.body.append(delta);
        reasoning.text += delta;
        reasoning.frame ??= requestAnimationFrame(() => {
            reasoning.frame = null;
            const excerpt = this.constructor.excerpt(reasoning.text);
            if (excerpt === '') return;
            reasoning.summary.classList.remove('animate-pulse');
            reasoning.summary.textContent = `💭 ${excerpt}`;
            this.say(`💭 ${this.constructor.excerpt(reasoning.text, 60)}`);
            this.scrollToBottom();
        });
    }

    reasoningEnd({ messageId }) {
        const reasoning = this.reasonings.get(messageId);
        if (!reasoning) return;
        if (reasoning.frame) cancelAnimationFrame(reasoning.frame);
        reasoning.frame = null;
        const seconds = Math.max(1, Math.round((performance.now() - reasoning.startedAt) / 1000));
        reasoning.summary.textContent = `💭 Thought for ${seconds}s`;
        reasoning.summary.classList.remove('animate-pulse');
    }

    static excerpt(text, max = 120) {
        const sentences = text.split(/(?<=[.!?:])\s+|\n+/).map((s) => s.trim()).filter(Boolean);
        let excerpt = sentences.at(-1) ?? '';
        if (excerpt.length < 30 && sentences.length > 1) excerpt = `${sentences.at(-2)} ${excerpt}`;
        excerpt = excerpt.replace(/^[#*\-\s]+/, '').replaceAll('**', '');
        if (excerpt.length <= max) return excerpt;
        const tail = excerpt.slice(-max);
        return `…${tail.slice(tail.indexOf(' ') + 1)}`;
    }

    // — Tool calls: a line each, which is also the call's activity slot —

    toolCallStart({ toolCallId, toolCallName }) {
        const slot = this.append('div', '');
        slot.dataset.agUiActivity = `act_${toolCallId}`;

        const line = document.createElement('div');
        line.className = 'tool-call';
        const dot = document.createElement('span');
        dot.className = 'tool-dot animate-pulse';
        const label = document.createElement('span');
        label.textContent = this.constructor.toolLabels[toolCallName] ?? toolCallName;
        line.append(dot, label);
        slot.append(line);

        this.toolLines.set(toolCallId, { line, label, name: toolCallName });
        this.lastToolCallId = toolCallId;
        this.say(`${label.textContent}…`);
        this.scrollToBottom();
    }

    toolCallEnd({ toolCallId }) {
        this.toolLines.get(toolCallId)?.line.querySelector('.tool-dot').classList.remove('animate-pulse');
    }

    /** A component arrived — an outline or a confirmation to answer: the speaker must see it. */
    activity() {
        if (this.messagesTarget.querySelector('[data-ag-ui-interrupt-id]')) this.show();
        this.scrollToBottom();
    }

    // — The deck —

    /**
     * The shared state changed: find the slide that did, say it on the tool's line and in
     * the pill, and — during a run, unless pinned — fold the drawer and show that slide.
     */
    deckChanged(state) {
        const slides = state?.slides ?? [];
        const before = this.slides;
        const themeBefore = this.theme;
        this.slides = slides;
        this.theme = JSON.stringify([state?.theme, state?.customTheme ?? null]);
        const progressBefore = this.progress;
        this.progress = JSON.stringify(state?.progress ?? null);
        const fromFile = this.fromFile;
        this.fromFile = false;
        if (before === null || fromFile || !agent.busy) return;

        if (this.progress !== progressBefore) {
            const { track, traveller } = state.progress;
            const what = track === 'none' ? 'hidden' : `${traveller === 'dot' ? 'a dot' : traveller} on ${track}`;
            const call = this.toolLines.get(this.lastToolCallId);
            if (call) call.label.textContent = `${this.constructor.toolLabels[call.name] ?? call.name} · ${what}`;
            this.say(`📶 ${what}`);
            return;
        }

        if (this.theme !== themeBefore) {
            const call = this.toolLines.get(this.lastToolCallId);
            if (call) call.label.textContent = `${this.constructor.toolLabels[call.name] ?? call.name} · ${state.theme}`;
            this.say(`🎨 ${state.theme}`);
            return;
        }

        const previous = new Map(before.map((slide) => [slide.id, JSON.stringify(slide)]));
        const index = slides.findIndex((slide) => previous.get(slide.id) !== JSON.stringify(slide));
        const moved = index === -1 ? slides.findIndex((slide, i) => before[i]?.id !== slide.id) : index;
        if (moved === -1) return; // a removal, or the title

        const page = moved + 1;
        const text = `p.${page} — ${this.constructor.headline(slides[moved].markdown)}`;
        const call = this.toolLines.get(this.lastToolCallId);
        if (call) call.label.textContent = `${this.constructor.toolLabels[call.name] ?? call.name} · ${text}`;
        this.say(`✍️ ${text}`);

        if (this.open) {
            this.open = false;
            this.render();
        }
        if (!this.pinned) slidev.go(page);
    }

    static headline(markdown) {
        const line = markdown.split('\n').map((l) => l.replace(/^#+\s*/, '').trim()).find(Boolean) ?? '';
        return line.length > 48 ? `${line.slice(0, 47)}…` : line;
    }

    // — Rendering —

    renderMarkdown(text) {
        text.el.innerHTML = DOMPurify.sanitize(marked.parse(text.markdown, { gfm: true, breaks: true }));
        this.scrollToBottom();
    }

    append(tag, className) {
        this.bubble ??= this.appendAssistantBubble();
        const el = document.createElement(tag);
        el.className = className;
        this.bubble.appendChild(el);
        return el;
    }

    appendAssistantBubble() {
        const node = this.assistantTemplateTarget.content.firstElementChild.cloneNode(true);
        this.messagesTarget.appendChild(node);
        this.scrollToBottom();
        return node.querySelector('[data-role="body"]');
    }

    showError(message) {
        const el = this.append('div', 'mt-2 text-xs text-red-600');
        el.textContent = `⚠ ${message}`;
        this.show();
    }

    setBusy(busy) {
        const locked = busy || (this.waiting && this.question === null);
        this.submitTarget.disabled = locked;
        this.inputTarget.disabled = locked;
        this.inputTarget.placeholder = this.question !== null ? 'Your answer, or pick one above…' : this.waiting ? 'Answer Deckhand above…' : 'A talk on Symfony Messenger, 20 minutes…';
        this.pillTarget.toggleAttribute('data-busy', busy);
        this.statusTarget.toggleAttribute('data-busy', locked);
    }

    scrollToBottom() {
        requestAnimationFrame(() => {
            this.messagesTarget.scrollTop = this.messagesTarget.scrollHeight;
        });
    }
}
