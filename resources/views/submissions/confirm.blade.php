<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="referrer" content="no-referrer">
        <title>Confirm your submission</title>
    </head>
    <body>
        <main>
            @if ($confirmed)
                <h1>Submission confirmed</h1>
                <p>A moderator will review it. Your reference is {{ $submission->reference }}.</p>
            @else
                <h1>Confirm your submission</h1>
                <p>Press the button to send your submission for review.</p>
                <p>
                    By confirming, you agree to publish it under
                    <a href="https://creativecommons.org/licenses/by/4.0/">CC BY 4.0</a>
                    and confirm that you have the right to do so.
                </p>
                <form method="post" action="{{ request()->fullUrl() }}">
                    @csrf
                    <button type="submit">Confirm</button>
                </form>
            @endif
        </main>
    </body>
</html>
