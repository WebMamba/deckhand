import { Controller } from '@hotwired/stimulus';
import { slidev } from '../slidev.js';

/** On the Slidev iframe: the page talks to it through assets/slidev.js. */
export default class extends Controller {
    connect() {
        this.detach = slidev.attach(this.element);
    }

    disconnect() {
        this.detach();
    }
}
