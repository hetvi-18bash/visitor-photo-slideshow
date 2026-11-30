<style>
    * { box-sizing: border-box; }
    :root {
        color-scheme: light;
        font-family: system-ui, sans-serif;
        color: #192728;
        background: #edf3ef;
        line-height: 1.5;
    }
    body { margin: 0; }
    a { color: #125747; text-underline-offset: .2em; }
    :focus-visible { outline: 3px solid #1a7762; outline-offset: 4px; }
    .shell { width: min(100% - 2rem, 42rem); margin: clamp(1.5rem, 6vh, 4rem) auto; }
    .top { display: flex; flex-wrap: wrap; justify-content: space-between; gap: .5rem 1rem; margin-bottom: 1.25rem; }
    .top strong { font-weight: 700; }
    .card {
        padding: clamp(1.25rem, 5vw, 2.6rem);
        background: #fff;
        border: 1px solid #d7e3da;
        border-radius: 1.25rem;
        box-shadow: 0 12px 36px #243b2510;
    }
    h1 { margin: 0; font-size: clamp(2rem, 5vw, 3.1rem); letter-spacing: -.05em; line-height: 1.1; }
    .intro { margin: .75rem 0 1.75rem; color: #445654; }
    form { display: grid; gap: 1.25rem; }
    .field label { display: block; font-weight: 650; margin-bottom: .35rem; }
    .field input { width: 100%; padding: .72rem; border: 1px solid #8da6a1; border-radius: .55rem; color: inherit; }
    input, button { font: inherit; }
    input[type=file] { background: #f4f8f5; }
    input::file-selector-button { color: #125747; padding: .4rem .65rem; margin-right: .65rem; background: #e1eee6; border: 0; border-radius: .3rem; font: inherit; cursor: pointer; }
    .optional, .hint { color: #495c59; font-size: .89rem; font-weight: 400; }
    .hint { margin: .35rem 0 0; }
    .details { min-width: 0; margin: 0; padding: .75rem 1rem 1rem; border: 1px solid #d7e3da; border-radius: .55rem; }
    .details legend { padding-inline: .3rem; font-weight: 650; }
    .details > .hint { margin: 0 0 .85rem; }
    .detail-fields { display: grid; grid-template-columns: 1fr 2fr; gap: .8rem; }
    @media (max-width: 33rem) { .detail-fields { grid-template-columns: 1fr; } }
    .consent { display: flex; align-items: flex-start; gap: .7rem; padding: .9rem; background: #f1f6f3; border-radius: .55rem; }
    .consent input { flex: none; width: 1.15rem; height: 1.15rem; margin: .2rem 0 0; accent-color: #125747; }
    button { justify-self: start; padding: .75rem 1.3rem; color: #fff; background: #125747; border: 0; border-radius: .55rem; font-weight: 700; cursor: pointer; }
    button:hover { background: #0c4337; }
    .notice { margin: 0 0 1.35rem; padding: .95rem; border: 1px solid #a7cdb7; border-radius: .55rem; background: #eaf6ed; }
    .notice p { margin: .2rem 0; }
    .notice code { display: inline-block; margin-block: .28rem; font-size: 1.04rem; font-weight: 700; overflow-wrap: anywhere; }
    .error { border-color: #e0aaa0; color: #84291d; background: #fff0ed; }
    .screen { color: #f0f6f1; background: #101a18; }
    .screen body { min-height: 100vh; display: grid; place-items: center; }
    .slide { display: grid; grid-template-rows: minmax(0, 1fr) auto; width: 100%; height: 100vh; margin: 0; text-align: center; }
    .slide img { display: block; min-height: 0; width: 100%; height: 100%; object-fit: contain; }
    .slide-caption { padding: clamp(.75rem, 2vh, 1.4rem) 1rem; background: #172622; overflow-wrap: anywhere; }
    .slide-caption h1 { font-size: clamp(1.35rem, 4.5vh, 3rem); }
    .slide-caption p { margin: .25rem auto 0; max-width: 70ch; }
    .slide-city { color: #b4dfcb; font-weight: 650; }
    .slide-note { color: #e3eee6; }
    .waiting { width: min(100% - 2rem, 40rem); padding: 2rem; text-align: center; }
    .waiting p { color: #bfcdc6; }
</style>
