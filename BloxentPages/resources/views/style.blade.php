@once('bxpages-style')
<style>
.bxp { gap: 2.25rem; }
.bxp-read { width: 100%; max-width: 46rem; }
.bxp-lead { font-size: 1.125rem; color: var(--color-muted); max-width: 46rem; }
.bxp-top { --bx-ratio: 21 / 9; }
.bxp-name { font-size: clamp(1.3rem, 1.1rem + .8vw, 1.7rem); font-weight: 700; line-height: 1.25; text-wrap: balance; }
.bxp-open { display: grid; gap: 1.5rem; align-items: center; }
.bxp-open h1, .bxp-open h2 { font-size: clamp(1.9rem, 1.2rem + 3vw, 3.4rem); font-weight: 800; line-height: 1.1; text-wrap: balance; }
.bxp-side { display: grid; gap: 1.5rem; align-items: center; }
@media (min-width: 56rem) {
  .bxp-open.has-picture { grid-template-columns: minmax(0, 1fr) minmax(0, 1.1fr); }
  .bxp-side { grid-template-columns: repeat(2, minmax(0, 1fr)); }
  .bxp-side.is-turned > :first-child { order: 2; }
}
.bxp-card { display: flex; flex-direction: column; gap: .5rem; height: 100%; color: inherit; transition: border-color .15s, transform .12s; }
a.bxp-card:hover { border-color: var(--color-primary); }
a.bxp-card:active { transform: scale(.985); }
.bxp-card .bx-picture { margin-bottom: .35rem; }
.bxp-price { margin-top: auto; padding-top: .5rem; font-weight: 700; }
.bxp-facts { display: grid; gap: 1rem; grid-template-columns: repeat(auto-fit, minmax(9rem, 1fr)); }
.bxp-facts dd { font-size: clamp(1.5rem, 1.2rem + 1.2vw, 2.2rem); font-weight: 800; line-height: 1.15; }
.bxp-facts div { display: flex; flex-direction: column-reverse; }
.bxp details > summary { list-style: none; display: flex; justify-content: space-between; gap: 1rem; padding-block: .1rem; }
.bxp details > summary::-webkit-details-marker { display: none; }
.bxp details > summary::after { content: ''; flex: none; width: .5rem; height: .5rem; margin: .35rem .25rem 0; border: solid currentColor; border-width: 0 2px 2px 0; transform: rotate(45deg); transition: transform .15s; }
.bxp details[open] > summary::after { transform: translateY(.25rem) rotate(225deg); }
.bxp details .bx-prose { padding-top: .6rem; }
.bxp-film { position: relative; aspect-ratio: 16 / 9; border-radius: var(--bx-round); overflow: hidden; background: var(--bx-fill); border: 1px solid var(--bx-line); display: grid; place-content: center; justify-items: center; gap: .75rem; padding: 1rem; text-align: center; }
.bxp-film iframe { position: absolute; inset: 0; width: 100%; height: 100%; border: 0; }
.bxp-search { width: 100%; background: var(--bx-in); color: inherit; border: 1px solid var(--bx-line); border-radius: var(--bx-small); padding: .7rem .9rem; font: inherit; }
.bxp-foot { width: 100%; max-width: 84rem; margin-inline: auto; padding: 1.5rem 1rem; }
.bxp-foot nav { display: flex; flex-wrap: wrap; gap: 1.5rem 3rem; justify-content: center; }
.bxp-foot .bx-link { color: var(--color-muted); font-size: .875rem; }
.bxp-foot .bx-link:hover { color: var(--color-base); }
.bxp-call { text-align: center; display: grid; justify-items: center; gap: 1rem; }
</style>
@endonce
