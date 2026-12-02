import { defineMermaidSetup } from '@slidev/types'

// Night theme: chalk lines on the night sky, sunset-orange highlights.
export default defineMermaidSetup(() => ({
  theme: 'base',
  themeVariables: {
    fontFamily: 'Atkinson Hyperlegible, sans-serif',
    background: 'transparent',
    primaryColor: '#0f1f3a',
    primaryBorderColor: '#e9eef6',
    primaryTextColor: '#e9eef6',
    secondaryColor: '#0f1f3a',
    tertiaryColor: '#0f1f3a',
    lineColor: '#8ea3bf',
    textColor: '#e9eef6',
    edgeLabelBackground: '#0b1730',
    actorBkg: '#2a1f22',
    actorBorder: '#ff8a3d',
    actorTextColor: '#e9eef6',
    actorLineColor: '#8ea3bf',
    signalColor: '#e9eef6',
    signalTextColor: '#e9eef6',
    labelBoxBkgColor: '#0f1f3a',
    labelTextColor: '#e9eef6',
    noteBkgColor: '#2a1f22',
    noteBorderColor: '#ff8a3d',
    noteTextColor: '#e9eef6',
  },
}))
