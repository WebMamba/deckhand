import { startStimulusApp } from '@symfony/stimulus-bundle';
import { agUiController } from '@webmamba/ag-ui-bundle';
import { agent } from './agent.js';

const app = startStimulusApp();
// The bundle's ag-ui controller, made for the page's client: it attaches the client to
// its element, and turns the chat's form and the components' buttons into calls.
app.register('ag-ui', agUiController(agent));
