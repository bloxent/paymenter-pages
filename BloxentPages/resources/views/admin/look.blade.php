<style>
.bxa { --ink: var(--gray-950); --soft: var(--gray-600); --box: #fff; --line: var(--gray-200); display: grid; gap: 1rem; color: var(--ink); min-width: 0; }
.dark .bxa { --ink: #fff; --soft: var(--gray-400); --box: var(--gray-900); --line: var(--gray-800); }
.bxa-box { background: var(--box); border: 1px solid var(--line); border-radius: .75rem; padding: 1.25rem; min-width: 0; margin: 0; }
.bxa h2 { font-weight: 600; } .bxa p { color: var(--soft); font-size: .875rem; line-height: 1.5; }
.bxa-row { display: flex; flex-wrap: wrap; align-items: center; gap: .5rem 1rem; }
.bxa :is(input[type=search], select) { background: var(--box); color: var(--ink); border: 1px solid var(--line); border-radius: .5rem; padding: .5rem .75rem; font-size: .875rem; min-width: min(18rem, 100%); }
.bxa-link { color: var(--primary-600); font-size: .875rem; font-weight: 500; } .dark .bxa-link { color: var(--primary-400); } .bxa-link:hover { text-decoration: underline; }
.bxa-cut { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.bxa-pictures { display: grid; gap: 1rem; grid-template-columns: repeat(auto-fill, minmax(13rem, 1fr)); }
.bxa-pictures figure { padding: 0; overflow: hidden; } .bxa-pictures img { width: 100%; aspect-ratio: 16 / 10; object-fit: cover; display: block; background: var(--line); } .bxa-pictures figcaption { padding: .75rem .9rem .9rem; display: grid; gap: .15rem; }
.bxa table { width: 100%; font-size: .875rem; } .bxa th { text-align: start; font-weight: 500; color: var(--soft); } .bxa :is(th, td) { padding: .7rem .75rem; border-bottom: 1px solid var(--line); vertical-align: top; } .bxa tr:last-child td { border-bottom: 0; } .bxa :is(th, td):first-child { padding-inline-start: 0; } .bxa :is(th, td):last-child { padding-inline-end: 0; text-align: end; white-space: nowrap; }
.bxa-dot { display: inline-flex; align-items: center; gap: .45rem; white-space: nowrap; } .bxa-dot::before { content: ''; width: .5rem; height: .5rem; border-radius: 999px; background: var(--gray-400); } .bxa-dot.is-good::before { background: var(--success-500); } .bxa-dot.is-wait::before { background: var(--warning-500); }
.bxa-tabs { display: flex; gap: .25rem; flex-wrap: wrap; } .bxa-tabs button { padding: .45rem .8rem; border-radius: .5rem; font-size: .875rem; font-weight: 500; color: var(--soft); border: 1px solid transparent; } .bxa-tabs button[aria-pressed=true] { color: var(--ink); border-color: var(--primary-500); }
.bxa-bars { display: flex; align-items: end; gap: 2px; height: 7rem; } .bxa-bars i { flex: 1; min-height: 2px; background: var(--primary-500); border-radius: 3px 3px 0 0; } .bxa-bars i.is-none { background: var(--line); }
.bxa-found { border: 1px solid var(--line); border-radius: .75rem; padding: 1rem 1.15rem; max-width: 38rem; } .bxa-found strong { display: block; font-size: 1.1rem; font-weight: 500; color: var(--primary-600); overflow-wrap: anywhere; } .dark .bxa-found strong { color: var(--primary-400); } .bxa-found span { font-size: .8rem; color: var(--soft); overflow-wrap: anywhere; }
</style>
