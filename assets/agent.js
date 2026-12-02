import { AgUiClient } from '@webmamba/ag-ui-bundle';
import { slidev } from './slidev.js';

/**
 * Deckhand: the page's AG-UI client, created once when the page loads. Whatever needs it
 * imports it — to subscribe to what the agent does, or to talk to it.
 */
export const agent = new AgUiClient({
    endpoint: document.querySelector('meta[name="ag-ui-endpoint"]').content,
});

/** Frontend tools: the browser runs them, it is the one that knows what is on screen. */
agent.registerTool('get_current_slide', {
    description: 'Get the page the speaker is looking at in Slidev, and its slide id. Use it for "this slide", "here", "the current one".',
    parameters: { type: 'object', properties: {} },
}, () => {
    const slide = agent.state?.slides?.[slidev.page - 1];

    return slide
        ? { page: slidev.page, id: slide.id, layout: slide.layout }
        : { page: slidev.page, note: 'The deck is empty: Slidev shows a placeholder.' };
});

agent.registerTool('go_to_slide', {
    description: 'Show the speaker a page of the deck in Slidev.',
    parameters: {
        type: 'object',
        properties: { page: { type: 'integer', description: 'The page, from 1.' } },
        required: ['page'],
    },
}, ({ page }) => {
    slidev.go(page);

    return `Slidev shows page ${page}.`;
});
