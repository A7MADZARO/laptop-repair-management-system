<!doctype html>
<html lang="{{ $lang }}" dir="{{ $lang === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $copy[$state][0] }} · {{ $copy['shop'] }}</title>
    <style>
        * { box-sizing: border-box }
        body { margin: 0; background: #f3f6f3; color: #162f33; font: 1rem/1.6 "Segoe UI", Tahoma, sans-serif }
        main { max-width: 31rem; margin: clamp(1rem, 10vh, 7rem) auto; padding: 0 1rem }
        header { display: flex; align-items: center; gap: .75rem; font-weight: 700; font-size: 1.15rem; margin-block-end: 1.5rem }
        header span { background: #154c49; color: #ddff9e; display: grid; place-items: center; width: 2.5rem; height: 2.5rem; border-radius: .7rem; font-size: 1.65rem }
        section { padding: clamp(1.25rem, 6vw, 2rem); background: white; border: 1px solid #d4e1db; border-radius: 1.2rem; box-shadow: 0 .6rem 2rem #163d3010 }
        h1 { margin: 0; font-size: clamp(1.4rem, 5vw, 1.8rem); line-height: 1.35 }
        p { color: #47605e; margin: .6rem 0 1.6rem }
        label { display: block; font-weight: 600; margin-block-end: 1rem }
        input, .primary { display: block; font: inherit; width: 100%; padding: .7rem 1rem; border: 1px solid #8ca7a1; border-radius: .6rem }
        input { margin-block-start: .35rem; font-weight: 400; color: inherit }
        a { display: block; color: #155953; text-align: center; font-weight: 600 }
        form + a { margin-block-start: 1.1rem }
        .primary { background: #155953; color: white; font-weight: 600; text-decoration: none; cursor: pointer; border: none }
        .primary:hover { background: #123f3c }
        :focus-visible { outline: 3px solid #408b83; outline-offset: 3px }
        [role=alert] { color: #982620; padding: .75rem; border-radius: .5rem; background: #fff2ee }
    </style>
</head>
<body>
<main>
    <header><span aria-hidden="true">⌁</span>{{ $copy['shop'] }}</header>
    <section aria-labelledby="heading">
        <h1 id="heading">{{ $copy[$state][0] }}</h1>
        <p>{{ $copy[$state][1] }}</p>
        @if ($invalidInput)
            <p role="alert">{{ $copy[$state === 'activate' ? 'passwordError' : 'emailError'] }}</p>
        @endif
        @if ($state === 'activate')
            <form method="post">
                <label>{{ $copy['password'] }}
                    <input type="password" name="password" autocomplete="new-password" minlength="8" required>
                </label>
                <label>{{ $copy['confirm'] }}
                    <input type="password" name="password_confirmation" autocomplete="new-password" minlength="8" required>
                </label>
                <button class="primary">{{ $copy['submit'] }}</button>
            </form>
        @elseif ($state === 'expired')
            <form action="/api/v1/auth/resend-verification" method="post">
                <input type="hidden" name="lang" value="{{ $lang }}">
                <label>{{ $copy['address'] }}
                    <input type="email" name="email" dir="ltr" autocomplete="email" maxlength="255" required>
                </label>
                <button class="primary">{{ $copy['resend'] }}</button>
            </form>
        @endif
        @if (in_array($state, ['activate', 'expired'], true))
            <a href="{{ $login }}">{{ $copy['back'] }}</a>
        @else
            <a class="primary" href="{{ $login }}">{{ $copy['login'] }}</a>
        @endif
    </section>
</main>
</body>
</html>
