import { defineShikiSetup } from '@slidev/types'

// Dark code blocks on light slides: readable from the back of the room.
export default defineShikiSetup(() => ({
  themes: {
    dark: 'github-dark',
    light: 'github-dark',
  },
}))
