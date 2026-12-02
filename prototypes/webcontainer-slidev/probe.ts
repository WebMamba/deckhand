// PROTOTYPE probe: tells the page what the slide on screen says, since the page cannot
// read a cross-origin iframe. Mounted as the deck's setup/main.ts.
export default () => {
  if (window.parent === window) return
  let last = ''
  const report = () => {
    const text = (document.querySelector('.slidev-page') as HTMLElement | null)?.innerText ?? ''
    if (text !== last) {
      last = text
      window.parent.postMessage({ source: 'proto-probe', text }, '*')
    }
  }
  new MutationObserver(report).observe(document.documentElement, { subtree: true, childList: true, characterData: true })
  report()
}
