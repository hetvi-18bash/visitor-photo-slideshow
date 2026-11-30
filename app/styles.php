<style>
    * { box-sizing: border-box; }
    :root {
        color-scheme: light;
        font-family: system-ui, sans-serif;
        color: #202b24;
        background: #f3f2ea;
        line-height: 1.5;
    }
    body { margin: 0; }
    a { color: #125747; text-underline-offset: .2em; }
    :focus-visible { outline: 3px solid #1a7762; outline-offset: 4px; }
    .shell { width: min(100% - 2rem, 69rem); margin: clamp(1rem, 4vh, 2.5rem) auto; }
    .top { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .5rem 1rem; margin-bottom: 1.1rem; }
    .top strong { font-weight: 700; }
    .display-link { padding: .55rem .9rem; border: 1px solid #7c9989; border-radius: .5rem; font-weight: 650; text-decoration: none; }
    .display-link:hover { background: #e3ebe1; }
    .layout { display: grid; grid-template-columns: minmax(0, .9fr) minmax(0, 1.1fr); overflow: hidden; border: 1px solid #d3ddd2; border-radius: 1.2rem; box-shadow: 0 18px 44px #233a2212; }
    .intro { display: flex; flex-direction: column; justify-content: center; padding: clamp(1.75rem, 5vw, 4.1rem); color: #f5f1e3; background: #173c33; }
    .intro h1 { font-family: Georgia, serif; font-size: clamp(2.9rem, 5.9vw, 5.25rem); font-weight: 500; letter-spacing: -.06em; line-height: .98; }
    .intro > p { max-width: 28ch; margin: 1.4rem 0 0; color: #dae6db; font-size: clamp(1rem, 1.7vw, 1.18rem); }
    .returning { max-width: 32ch; margin-top: clamp(1.5rem, 6vh, 3rem); padding-top: 1.15rem; border-top: 1px solid #728f80; }
    .returning h2 { margin: 0; font-size: 1rem; }
    .returning p { margin: .35rem 0 0; color: #d1e0d4; font-size: .95rem; }
    .card {
        min-width: 0;
        padding: clamp(1.2rem, 3.5vw, 2.5rem);
        background: #fffef9;
    }
    h1 { margin: 0; font-size: clamp(2rem, 5vw, 3.1rem); letter-spacing: -.05em; line-height: 1.1; }
    form { display: grid; gap: 1.05rem; }
    .field label { display: block; font-weight: 650; margin-bottom: .35rem; }
    .field input { width: 100%; padding: .72rem; border: 1px solid #8da6a1; border-radius: .55rem; color: inherit; }
    input, button { font: inherit; }
    input[type=file] { min-width: 0; padding: .8rem; background: #f1f6ee; border-style: dashed; }
    input::file-selector-button { color: #125747; padding: .4rem .65rem; margin-right: .65rem; background: #e1eee6; border: 0; border-radius: .3rem; font: inherit; cursor: pointer; }
    .optional, .hint { color: #495c59; font-size: .89rem; font-weight: 400; }
    .hint { margin: .35rem 0 0; }
    .details { min-width: 0; margin: 0; padding: .75rem 1rem 1rem; border: 1px solid #d7e3da; border-radius: .55rem; }
    .details legend { padding-inline: .3rem; font-weight: 650; }
    .detail-fields { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1.55fr); gap: .8rem; }
    @media (max-width: 46rem) {
        .layout { grid-template-columns: 1fr; }
        .wide-break { display: none; }
        .intro > p, .returning { max-width: 50ch; }
        .returning { margin-top: 1.15rem; }
    }
    @media (max-width: 28rem) { .detail-fields { grid-template-columns: 1fr; } }
    .consent { display: flex; align-items: flex-start; gap: .7rem; padding: .85rem; background: #eff4ef; border-radius: .55rem; font-size: .93rem; }
    .consent input { flex: none; width: 1.15rem; height: 1.15rem; margin: .2rem 0 0; accent-color: #125747; }
    button { padding: .8rem 1.3rem; color: #fff; background: #125747; border: 0; border-radius: .55rem; font-weight: 700; cursor: pointer; }
    button:hover { background: #0c4337; }
    .notice { margin: 0 0 1.35rem; padding: .95rem; border: 1px solid #a7cdb7; border-radius: .55rem; background: #eaf6ed; }
    .notice p { margin: .2rem 0; }
    .error { border-color: #e0aaa0; color: #84291d; background: #fff0ed; }
    .screen { color: #f4f3e9; background: #0e1513; }
    .screen body { min-height: 100vh; display: grid; place-items: center; }
    .slide { display: grid; grid-template-rows: minmax(0, 1fr) auto; width: 100%; height: 100vh; height: 100dvh; margin: 0; text-align: center; }
    .slide img { display: block; min-height: 0; width: 100%; height: 100%; object-fit: contain; }
    .slide-caption { padding: clamp(.75rem, 2vh, 1.4rem) 1rem; border-top: 1px solid #455e53; background: #1c322b; overflow-wrap: anywhere; }
    .slide-caption h1 { font-family: Georgia, serif; font-weight: 500; font-size: clamp(1.5rem, 5.2vh, 4rem); }
    .slide-caption p { margin: .25rem auto 0; max-width: 70ch; }
    .slide-city { color: #b9deca; font-weight: 650; }
    .slide-note { color: #e3eee6; }
    .waiting { width: min(100% - 2rem, 40rem); padding: 2rem; text-align: center; }
    .waiting h1 { font-family: Georgia, serif; font-weight: 500; }
    .waiting p { color: #bfcdc6; }
</style>
