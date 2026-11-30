<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin Login | Bright Beginnings Childcare</title>
    <link rel="icon" href="{{ asset('sun.svg') }}">
    <link rel="stylesheet" href="{{ asset('css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>

<body class="loginPage">
    <main class="loginShell">
        <section class="loginWelcome"><a class="brand" href="{{ route('login') }}"><img src="{{ asset('sun.svg') }}"
                    width="44" height="44" alt=""><span>Bright
                    Beginnings<small>CHILDCARE</small></span></a>
            <div class="welcomeCopy"><span class="welcomeTag">A PLACE TO GROW</span>
                <h1>Little Steps,<br>Bright Futures.</h1>
                <p>Thoughtful care starts with the little details.<br>A simple space to keep every day organised.</p>
            </div>
            <div class="growthArt" aria-hidden="true">
                <div class="artSun"></div>
                <div class="artStem stemOne"></div>
                <div class="artStem stemTwo"></div>
                <div class="artStem stemThree"></div>
                <div class="artGround"></div>
            </div>
            <span class="welcomeFooter">Care · Learn · Grow</span>
        </section>
        <section class="loginForm">
            <p class="eyebrow">CENTRE ADMINISTRATION</p>
            <h2>Welcome back</h2>
            <p class="text-secondary mb-4">Sign in to manage your childcare centre.</p>
            @include('partials.messages')
            <form action="{{ route('login.store') }}" method="post">@csrf
                <x-field name="username" label="Username" autocomplete="username" maxlength="50"
                    :required="true" />
                <x-field name="password" label="Password" type="password" autocomplete="current-password"
                    :required="true" />
                <button class="btn btn-primary w-100 mt-2" type="submit">Sign in</button>
            </form>
            <p class="loginNote">Authorised administrator access only.</p>
        </section>
    </main>
</body>

</html>
