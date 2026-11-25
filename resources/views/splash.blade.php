<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>MITSU IN | Splash</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Noto+Sans+JP:wght@700;900&family=Plus+Jakarta+Sans:wght@500;700;800&display=swap"
        rel="stylesheet">
    <style>
        :root {
            --red: #b01526;
            --kanji-fill: rgba(110, 0, 18, .10);
            --kanji-line: rgba(90, 0, 14, .14);
            --on-red: #fff;
            --bg: #faf6f1;
            --fg: #1d1517;
            --muted: #6d5f62;
            --radius: 999px;
            --ease-io: cubic-bezier(.76, 0, .24, 1);
            --ease-out: cubic-bezier(.16, 1, .3, 1);
            --fs-word: clamp(1.5rem, 5vw, 4.25rem);
            --fs-hero: clamp(2.5rem, 7vw, 6rem);
            --fs-body: clamp(.95rem, 1.2vw, 1.15rem);
            --fs-ui: clamp(.7rem, .9vw, .85rem);
            color-scheme: light;
        }

        @media (prefers-color-scheme: dark) {
            :root:not([data-theme="light"]) {
                --bg: #17100f;
                --fg: #f6ece8;
                --muted: #b3a39f;
                color-scheme: dark;
            }
        }

        :root[data-theme="dark"] {
            --bg: #17100f;
            --fg: #f6ece8;
            --muted: #b3a39f;
            color-scheme: dark;
        }

        *,
        *::before,
        *::after {
            box-sizing: border-box;
            margin: 0;
        }

        html {
            height: 100%;
            scroll-padding-top: env(safe-area-inset-top, 0px);
        }

        html,
        body {
            overscroll-behavior: none;
        }

        * {
            scrollbar-width: thin;
            scrollbar-color: rgb(0 0 0 / .3) transparent;
        }

        body {
            min-height: 100%;
            background: var(--bg);
            color: var(--fg);
            font-family: "Plus Jakarta Sans", "Noto Sans JP", system-ui, sans-serif;
            -webkit-font-smoothing: antialiased;
        }

        html.locked,
        html.locked body {
            overflow: hidden;
            height: 100%;
        }

        /* ---------- Splash ---------- */
        .splash {
            position: fixed;
            inset: 0;
            z-index: 50;
            background: var(--red);
            color: var(--on-red);
            display: grid;
            place-items: center;
            overflow: visible;
            will-change: transform;
        }

        .splash__bg {
            position: absolute;
            inset: 0;
            overflow: hidden;
        }

        .kanji {
            position: absolute;
            right: 60%;
            top: 50%;
            font: 900 max(92vh, 62vw)/1 "Noto Sans JP", sans-serif;
            color: var(--kanji-fill);
            -webkit-text-stroke: 1px var(--kanji-line);
            transform: translateY(-50%);
            transform-origin: right center;
            user-select: none;
            will-change: transform;
        }

        .curve {
            position: absolute;
            left: -10%;
            right: -10%;
            top: calc(100% - 1px);
            height: clamp(40px, 9vw, 120px);
            background: var(--red);
            border-radius: 0 0 50% 50% / 0 0 100% 100%;
            transform-origin: top;
            will-change: transform;
        }

        .stage {
            position: relative;
            padding: 0 clamp(1.25rem, 5vw, 4rem);
            text-align: center;
        }

        .mask {
            overflow: hidden;
            padding-block: .14em;
            margin-block: -.14em;
        }

        .word {
            display: block;
            font-size: var(--fs-word);
            font-weight: 800;
            letter-spacing: -.03em;
            line-height: 1.1;
            white-space: nowrap;
            will-change: transform, opacity, filter;
        }

        .word.jp {
            font-family: "Noto Sans JP", sans-serif;
            font-weight: 900;
            letter-spacing: 0;
        }

        .wi {
            display: inline-block;
            will-change: transform, opacity, filter;
        }

        .pulse {
            position: absolute;
            left: 50%;
            top: 50%;
            width: 80vmax;
            aspect-ratio: 1;
            border-radius: 50%;
            background: rgba(255, 255, 255, .06);
            border: 1px solid rgba(255, 255, 255, .16);
            transform: translate(-50%, -50%) scale(.06);
            opacity: 0;
            pointer-events: none;
            will-change: transform, opacity;
        }

        .hud {
            position: absolute;
            left: 0;
            right: 0;
            bottom: 0;
            padding: clamp(1rem, 3vw, 2.25rem) clamp(1.25rem, 5vw, 4rem);
            padding-bottom: calc(clamp(1rem, 3vw, 2.25rem) + env(safe-area-inset-bottom, 0px));
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1.5rem;
            font-size: var(--fs-ui);
            font-weight: 700;
            letter-spacing: .12em;
            text-transform: uppercase;
        }

        .count {
            font-variant-numeric: tabular-nums;
            opacity: .85;
        }

        .skip {
            all: unset;
            cursor: pointer;
            opacity: .85;
            padding: .5rem .25rem;
            border-bottom: 1px solid currentColor;
            transition: opacity .3s;
        }

        .skip:hover,
        .skip:focus-visible {
            opacity: 1;
        }

        .bar {
            position: absolute;
            left: 0;
            bottom: 0;
            height: 3px;
            width: 100%;
            background: rgba(255, 255, 255, .9);
            transform: scaleX(0);
            transform-origin: left;
            transition: transform .3s var(--ease-out);
        }

        /* ---------- Page beneath ---------- */
        .page {
            min-height: 100vh;
            min-height: 100dvh;
            display: grid;
            align-content: center;
            justify-items: start;
            gap: 1.25rem;
            padding: calc(clamp(1.5rem, 6vw, 5rem) + env(safe-area-inset-top, 0px)) clamp(1.25rem, 6vw, 5rem) calc(clamp(1.5rem, 6vw, 5rem) + env(safe-area-inset-bottom, 0px));
            transform: translateY(8vh) scale(.97);
            transform-origin: center top;
            will-change: transform;
        }

        .eyebrow {
            font-size: var(--fs-ui);
            font-weight: 700;
            letter-spacing: .16em;
            text-transform: uppercase;
            color: var(--red);
        }

        .page h1 {
            font-size: var(--fs-hero);
            font-weight: 800;
            letter-spacing: -.035em;
            line-height: 1.02;
            max-width: 14ch;
        }

        .page p {
            font-size: var(--fs-body);
            color: var(--muted);
            max-width: 46ch;
            line-height: 1.6;
        }

        .btn {
            all: unset;
            cursor: pointer;
            margin-top: .5rem;
            padding: .9rem 1.6rem;
            border-radius: var(--radius);
            background: var(--red);
            color: #fff;
            font-weight: 700;
            font-size: var(--fs-ui);
            letter-spacing: .08em;
            text-transform: uppercase;
            transition: transform .5s var(--ease-out);
        }

        .btn:hover,
        .btn:focus-visible {
            transform: translateY(-3px);
        }

        .rv {
            opacity: 0;
            transform: translateY(28px);
            filter: blur(6px);
            transition: opacity .9s var(--ease-out), transform .9s var(--ease-out), filter .9s var(--ease-out);
        }

        .in .rv {
            opacity: 1;
            transform: none;
            filter: none;
        }

        .in .rv:nth-child(1) {
            transition-delay: .55s;
        }

        .in .rv:nth-child(2) {
            transition-delay: .65s;
        }

        .in .rv:nth-child(3) {
            transition-delay: .75s;
        }

        .in .rv:nth-child(4) {
            transition-delay: .85s;
        }

        @media (prefers-reduced-motion: reduce) {
            .rv {
                transform: none;
                filter: none;
            }

            .bar {
                transition: none;
            }
        }
    </style>
</head>

<body>

    <main class="page" id="page">
        <span class="eyebrow rv">MITSU IN</span>
        <h1 class="rv">Selamat datang.</h1>
        <p class="rv">Mulai perjalananmu dari sini.</p>
        <a class="btn rv" id="replay" href="/login">Mulai</a>
    </main>

    <div class="splash" id="splash" role="status" aria-live="polite" aria-label="Memuat halaman">
        <div class="splash__bg"><span class="kanji" id="kanji" aria-hidden="true">光</span></div>
        <div class="stage">
            <div class="mask"><span class="word" id="word">Selamat datang!</span></div>
        </div>
        <div class="hud">
            <span class="count" id="count">01 / 05</span>
            <button class="skip" id="skip" type="button">Lewati</button>
        </div>
        <div class="bar" id="bar"></div>
        <div class="curve" id="curve"></div>
    </div>

    <script>
        (function() {
            var WORDS = [{
                    t: "Selamat datang!"
                },
                {
                    t: "ようこそ!",
                    jp: true
                },
                {
                    t: "Youkoso!"
                },
                {
                    t: "Sugeng rawuh"
                },
                {
                    t: "Welcome"
                }
            ];
            var EASE_IO = "cubic-bezier(.76,0,.24,1)",
                EASE_OUT = "cubic-bezier(.16,1,.3,1)";
            var $ = function(id) {
                return document.getElementById(id);
            };
            var splash = $("splash"),
                word = $("word"),
                bar = $("bar"),
                count = $("count"),
                curve = $("curve"),
                kanji = $("kanji"),
                page = $("page"),
                root = document.documentElement;
            var reduce = matchMedia("(prefers-reduced-motion: reduce)").matches;
            var ROUNDS = 1; // berapa kali daftar kata diulang (1 = tanpa ulang)
            var STAGGER = 60; // jeda (ms) antar kata dalam satu frasa, mis. "Sugeng" → "rawuh"
            var bg = splash.querySelector(".splash__bg");

            // Pecah frasa jadi per kata supaya bisa dianimasikan bergantian.
            function setWord(w) {
                word.textContent = "";
                w.t.split(" ").forEach(function(part, k, a) {
                    var s = document.createElement("span");
                    s.className = "wi";
                    s.textContent = part;
                    word.appendChild(s);
                    if (k < a.length - 1) word.appendChild(document.createTextNode(" "));
                });
                word.classList.toggle("jp", !!w.jp);
                return Array.prototype.slice.call(word.children);
            }

            // Lingkaran tipis: kecil di tengah → membesar sambil memudar.
            function pulse() {
                if (reduce) return;
                var el = document.createElement("i");
                el.className = "pulse";
                bg.appendChild(el);
                var T = function(s) {
                    return "translate(-50%,-50%) scale(" + s + ")";
                };
                el.animate([{
                    transform: T(.06)
                }, {
                    transform: T(1.1)
                }], {
                    duration: 800,
                    easing: "cubic-bezier(.22,.61,.36,1)",
                    fill: "forwards"
                });
                var f = el.animate([{
                    opacity: 1
                }, {
                    opacity: 0
                }], {
                    duration: 800,
                    easing: "ease-in",
                    fill: "forwards"
                });
                f.onfinish = f.oncancel = function() {
                    el.remove();
                };
            }
            var run = 0,
                skipped = false;
            var sleep = function(ms) {
                return new Promise(function(r) {
                    setTimeout(r, ms);
                });
            };
            var pad = function(n) {
                return (n < 10 ? "0" : "") + n;
            };

            function wordKf(from, to) {
                var y = reduce ? "0" : "105%";
                var f = {
                    "in": [{
                        transform: "translateY(" + y + ")",
                        opacity: 0,
                        filter: reduce ? "none" : "blur(8px)"
                    }, {
                        transform: "none",
                        opacity: 1,
                        filter: "none"
                    }],
                    "out": [{
                        transform: "none",
                        opacity: 1,
                        filter: "none"
                    }, {
                        transform: "translateY(" + (reduce ? "0" : "-105%") + ")",
                        opacity: 0,
                        filter: reduce ? "none" : "blur(8px)"
                    }]
                };
                return f[from];
            }

            async function play() {
                var id = ++run;
                skipped = false;
                [splash, curve, kanji, page, word].forEach(function(el) {
                    el.getAnimations({
                        subtree: true
                    }).forEach(function(a) {
                        a.cancel();
                    });
                });
                splash.style.visibility = "visible";
                page.classList.remove("in");
                root.classList.add("locked");
                bar.style.transform = "scaleX(0)";
                if (!reduce) kanji.animate([{
                    transform: "translateY(-50%) scale(1.12)"
                }, {
                    transform: "translateY(-50%) scale(1)"
                }], {
                    duration: 3200,
                    easing: "cubic-bezier(.25,.1,.25,1)",
                    fill: "forwards"
                });

                var total = WORDS.length * ROUNDS;
                for (var i = 0; i < total; i++) {
                    if (id !== run || skipped) break;
                    var w = WORDS[i % WORDS.length];
                    var parts = setWord(w);
                    count.textContent = pad((i % WORDS.length) + 1) + " / " + pad(WORDS.length);
                    bar.style.transform = "scaleX(" + ((i + 1) / total) + ")";
                    pulse();
                    await Promise.all(parts.map(function(p, k) {
                        return p.animate(wordKf("in"), {
                            duration: reduce ? 200 : 300,
                            delay: reduce ? 0 : k * STAGGER,
                            easing: EASE_OUT,
                            fill: "both"
                        }).finished;
                    }));
                    await sleep(i === total - 1 ? 350 : 80);
                    if (id !== run || skipped) break;
                    if (i < total - 1) await Promise.all(parts.map(function(p, k) {
                        return p.animate(wordKf("out"), {
                            duration: reduce ? 150 : 200,
                            delay: reduce ? 0 : k * STAGGER,
                            easing: EASE_IO,
                            fill: "forwards"
                        }).finished;
                    }));
                }
                if (id !== run) return;

                // Slide up: curtain leaves, page settles into place, content reveals.
                var d = reduce ? 400 : 1100,
                    o = {
                        duration: d,
                        easing: EASE_IO,
                        fill: "forwards"
                    };
                if (reduce) {
                    splash.animate([{
                        opacity: 1
                    }, {
                        opacity: 0
                    }], o);
                } else {
                    // Morph: panel merah menyusut jadi lingkaran, lalu lingkaran itu meluncur ke atas.
                    var C = function(r) {
                        return "circle(" + r + " at 50% 50%)";
                    };
                    splash.animate([{
                            clipPath: C("62vmax"),
                            easing: EASE_IO,
                            offset: 0
                        },
                        {
                            clipPath: C("13vmin"),
                            offset: .55
                        },
                        {
                            clipPath: C("13vmin"),
                            offset: 1
                        }
                    ], {
                        duration: d,
                        fill: "forwards"
                    });
                    splash.animate([{
                            transform: "translateY(0)",
                            offset: 0
                        },
                        {
                            transform: "translateY(0)",
                            easing: EASE_IO,
                            offset: .35
                        },
                        {
                            transform: "translateY(-100%)",
                            offset: 1
                        }
                    ], {
                        duration: d,
                        fill: "forwards"
                    });
                    // Isi splash (teks, kanji, HUD) memudar duluan, jadi lingkarannya polos merah.
                    Array.prototype.forEach.call(splash.querySelectorAll(".splash__bg, .stage, .hud, .bar"),
                        function(el) {
                            el.animate([{
                                opacity: 1
                            }, {
                                opacity: 0
                            }], {
                                duration: d * .28,
                                easing: "ease-out",
                                fill: "forwards"
                            });
                        });
                    page.animate([{
                        transform: "translateY(8vh) scale(.97)"
                    }, {
                        transform: "none"
                    }], o);
                }
                page.classList.add("in");
                await sleep(d);
                if (id !== run) return;
                splash.style.visibility = "hidden";
                root.classList.remove("locked");
            }

            $("skip").addEventListener("click", function() {
                skipped = true;
            });
            $("replay").addEventListener("click", function() {
                window.scrollTo(0, 0);
                play();
            });
            (document.fonts && document.fonts.ready ? Promise.race([document.fonts.ready, sleep(1200)]) : Promise
                .resolve()).then(play);
        })();
    </script>
</body>

</html>
