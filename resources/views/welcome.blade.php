<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ config('app.name') }} · Panel administrativo</title>

        <meta name="description" content="Panel administrativo de Quantum: clientes, créditos, caja, inventario y planilla del taller de vehículos eléctricos y baterías de litio.">
        <meta name="author" content="The Sea Turtle">
        <meta name="theme-color" content="#05131a" media="(prefers-color-scheme: dark)">
        <meta name="theme-color" content="#f2faf6" media="(prefers-color-scheme: light)">

        <meta property="og:type" content="website">
        <meta property="og:site_name" content="{{ config('app.name') }}">
        <meta property="og:title" content="{{ config('app.name') }} · Panel administrativo">
        <meta property="og:description" content="Clientes, créditos, caja, inventario y planilla del taller, en un solo lugar.">

        <link rel="icon" href="{{ asset('favicon.ico') }}">

        <style>
            /*
             * Portada autocontenida: no depende del build de Vite ni de fuentes
             * externas. Si el build no incluye estas clases, la portada se ve
             * igual (antes salía sin estilos: texto con serif y botón roto).
             */
            :root {
                --bg: #f2faf6;
                --bg-2: #e3f3ec;
                --ink: #0b1f27;
                --ink-soft: #40606c;
                --accent: #0f8f7a;
                --accent-2: #14b8a6;
                --card: rgba(255, 255, 255, .72);
                --line: rgba(11, 31, 39, .12);
                --glow: rgba(20, 184, 166, .18);
            }

            @media (prefers-color-scheme: dark) {
                :root {
                    --bg: #05131a;
                    --bg-2: #082029;
                    --ink: #e8f6f3;
                    --ink-soft: #9db8c1;
                    --accent: #2dd4bf;
                    --accent-2: #22d3ee;
                    --card: rgba(255, 255, 255, .04);
                    --line: rgba(232, 246, 243, .12);
                    --glow: rgba(34, 211, 238, .16);
                }
            }

            *, *::before, *::after { box-sizing: border-box; }

            html, body { height: 100%; }

            body {
                margin: 0;
                min-height: 100dvh;
                display: flex;
                flex-direction: column;
                font-family: ui-sans-serif, system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
                color: var(--ink);
                background:
                    radial-gradient(1100px 520px at 50% -10%, var(--glow), transparent 65%),
                    linear-gradient(180deg, var(--bg) 0%, var(--bg-2) 100%);
                -webkit-font-smoothing: antialiased;
            }

            main {
                flex: 1;
                display: flex;
                flex-direction: column;
                align-items: center;
                justify-content: center;
                padding: 3rem 1.25rem 2rem;
                text-align: center;
            }

            .marca {
                display: inline-flex;
                align-items: center;
                gap: .6rem;
                padding: .4rem .85rem .4rem .5rem;
                border: 1px solid var(--line);
                border-radius: 999px;
                background: var(--card);
                font-size: .78rem;
                letter-spacing: .08em;
                text-transform: uppercase;
                color: var(--ink-soft);
                margin-bottom: 1.75rem;
            }

            .marca svg { width: 1.05rem; height: 1.05rem; color: var(--accent); }

            .logo {
                width: 5.25rem;
                height: 5.25rem;
                border-radius: 1.5rem;
                display: grid;
                place-items: center;
                background: linear-gradient(140deg, var(--accent), var(--accent-2));
                box-shadow: 0 18px 40px -16px var(--glow), inset 0 1px 0 rgba(255, 255, 255, .35);
                margin-bottom: 1.5rem;
            }

            .logo svg { width: 2.6rem; height: 2.6rem; color: #05131a; }

            h1 {
                margin: 0;
                font-size: clamp(2.4rem, 7vw, 3.6rem);
                font-weight: 800;
                letter-spacing: -.03em;
                line-height: 1.05;
            }

            .bajada {
                margin: .6rem 0 0;
                font-size: clamp(.95rem, 2.2vw, 1.1rem);
                color: var(--ink-soft);
                max-width: 34rem;
            }

            .acciones {
                margin-top: 2.25rem;
                display: flex;
                flex-wrap: wrap;
                gap: .75rem;
                justify-content: center;
            }

            .boton {
                display: inline-flex;
                align-items: center;
                gap: .55rem;
                padding: .85rem 1.5rem;
                border-radius: .85rem;
                background: linear-gradient(135deg, var(--accent), var(--accent-2));
                color: #04131a;
                font-weight: 700;
                font-size: .95rem;
                text-decoration: none;
                box-shadow: 0 14px 30px -14px var(--accent);
                transition: transform .15s ease, box-shadow .15s ease, filter .15s ease;
            }

            .boton:hover { transform: translateY(-1px); filter: brightness(1.06); box-shadow: 0 18px 34px -12px var(--accent); }
            .boton:focus-visible { outline: 2px solid var(--accent-2); outline-offset: 3px; }
            .boton svg { width: 1.05rem; height: 1.05rem; transition: transform .15s ease; }
            .boton:hover svg { transform: translateX(3px); }

            .modulos {
                margin-top: 2.75rem;
                display: flex;
                flex-wrap: wrap;
                gap: .5rem;
                justify-content: center;
                max-width: 36rem;
            }

            .modulo {
                font-size: .8rem;
                color: var(--ink-soft);
                border: 1px solid var(--line);
                background: var(--card);
                border-radius: .65rem;
                padding: .4rem .75rem;
            }

            footer {
                padding: 1.5rem 1.25rem 2rem;
                text-align: center;
                font-size: .8rem;
                color: var(--ink-soft);
                border-top: 1px solid var(--line);
            }

            footer a { color: inherit; text-decoration: none; border-bottom: 1px dotted var(--line); }

            @media (prefers-reduced-motion: reduce) {
                .boton, .boton svg { transition: none; }
            }
        </style>
    </head>
    <body>
        <main>
            <div class="logo" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M13 2 4.5 13.5H11L10 22l8.5-11.5H12L13 2Z"/>
                </svg>
            </div>

            <h1>{{ config('app.name') }}</h1>

            <p class="bajada">
                Panel administrativo del taller de vehículos eléctricos y baterías de litio:
                clientes, créditos, caja, inventario y planilla en un solo lugar.
            </p>

            <div class="acciones">
                <a class="boton" href="{{ url($login) }}">
                    Entrar al panel
                    <svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M10.293 3.293a1 1 0 011.414 0l5 5a1 1 0 010 1.414l-5 5a1 1 0 01-1.414-1.414L13.586 10H4a1 1 0 110-2h9.586l-3.293-3.293a1 1 0 010-1.414z" clip-rule="evenodd"/>
                    </svg>
                </a>
            </div>

            <div class="modulos" aria-hidden="true">
                <span class="modulo">Clientes</span>
                <span class="modulo">Créditos</span>
                <span class="modulo">Caja</span>
                <span class="modulo">Inventario</span>
                <span class="modulo">Planilla</span>
            </div>
        </main>

        <footer>
            {{ config('app.name') }} &copy; {{ date('Y') }} · Creado por <strong>The Sea Turtle</strong>
        </footer>
    </body>
</html>
