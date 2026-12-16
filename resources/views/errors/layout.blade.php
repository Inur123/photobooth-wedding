<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex, nofollow">
        <title>@yield('title') — titip.moment</title>
        <style>
            * { box-sizing: border-box; }
            body { margin: 0; min-height: 100vh; min-height: 100dvh; display: flex; flex-direction: column; background: #fbf8f1; color: #26221f; font: 1rem/1.65 system-ui,sans-serif; }
            header, footer { padding: 1rem 5%; }
            header { border-bottom: 1px solid #26221f26; }
            header img { display: block; width: 8.5rem; height: auto; }
            main { display: grid; flex: 1; justify-items: center; align-content: center; padding: 3rem 5%; text-align: center; }
            h1 { margin: 1.5rem 0 0; font: 600 clamp(2.1rem,5vw,3.4rem)/1.15 Georgia,serif; letter-spacing: -.04em; }
            p { max-width: 28rem; margin: 1.25rem 0 1.75rem; color: #655d56; }
            nav, footer { display: flex; flex-wrap: wrap; align-items: center; justify-content: center; gap: .5rem 1.25rem; }
            a, button { font: 600 .875rem system-ui,sans-serif; color: inherit; cursor: pointer; display: inline-flex; align-items: center; justify-content: center; min-height: 2.75rem; text-underline-offset: .25rem; }
            button { background: none; border: 0; }
            .primary { padding: .8rem 1.5rem; border-radius: 99px; background: #c62620; color: white; text-decoration: none; }
            footer { border-top: 1px solid #26221f26; padding-bottom: max(1.5rem, env(safe-area-inset-bottom)); }
            footer a { font-size: .8rem; font-weight: 500; }
        </style>
    </head>
    <body>
        <header><a href="/"><img src="/images/titip-momen-logo-web.png" width="900" height="209" alt="titip.moment"></a></header>
        <main>
            <img src="/images/album-error.svg" alt="" width="150" height="115">
            <h1>@yield('title')</h1>
            <p>@yield('description')</p>
            <nav aria-label="Lanjutkan">
                @yield('actions')
            </nav>
        </main>
        <footer>
            <a href="/terms">Ketentuan layanan</a>
            <a href="/privacy">Kebijakan privasi</a>
            <a href="mailto:kontak@titipmoment.id">kontak@titipmoment.id</a>
        </footer>
    </body>
</html>
