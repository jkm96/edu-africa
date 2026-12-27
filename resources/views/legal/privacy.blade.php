{{-- Every statement here must match what the code does. Change both together, and the date in config/legal.php. --}}
@php($link = 'text-primary underline underline-offset-2')

<x-layouts.base title="Privacy" description="What EduAfrika knows about you, why, and what you can ask us to do." width="max-w-3xl">
    <x-legal.section title="Who is responsible">
        <p>{{ config('legal.operator') }} runs this site and is responsible for the personal data it collects. Write to <a class="{{ $link }}" href="mailto:{{ config('legal.email') }}">{{ config('legal.email') }}</a> about anything on this page.</p>
        <p>EduAfrika is open source, so other people may run their own copies. This page is only about this site.</p>
    </x-legal.section>

    <x-legal.section title="What we collect, and why">
        <p>You can browse the site and read the data without giving your name or email address.</p>
        <ul>
            <li><strong>Email address</strong>, when you send a submission or sign in. We use it to confirm that it is yours, to send sign-in links and to tell you the result of a review. We do not publish it or use it for marketing.</li>
            <li><strong>Account</strong>, when you sign in: your email address, a name taken from the part before the @, and your role.</li>
            <li><strong>Submissions</strong>: what you send, when, and the result of the review. If a submission is approved, its content is published without your name or email address.</li>
            <li><strong>IP address and browser</strong>, in the session record that keeps the site working and secure. We also use the IP address to limit how often someone can send requests. With a submission we store only a scrambled form of it, to recognise abuse.</li>
            <li><strong>Staff accounts</strong>: name, email address, a protected form of the password, two-factor authentication details, and a history of reviews and edits.</li>
        </ul>
        <p>Giving us your email address is voluntary. Without it, you cannot send a submission or sign in.</p>
    </x-legal.section>

    <x-legal.section title="Our legal grounds">
        <p>Under section 30 of Kenya's Data Protection Act, 2019, we use this data:</p>
        <ul>
            <li>to do what you ask, such as handling your submission or signing you in</li>
            <li>for our legitimate interests in keeping the site secure, preventing abuse, and keeping a reliable public record of educational institutions</li>
        </ul>
    </x-legal.section>

    <x-legal.section title="How long we keep it">
        <ul>
            <li>Submissions whose email address is never confirmed: 7 days</li>
            <li>The scrambled IP address on a submission: 30 days</li>
            <li>Sign-in links: they work for 15 minutes, and unused ones are then deleted by a daily cleanup</li>
            <li>Session records: they expire after about two hours without activity, and are deleted some time after that</li>
            <li>Accounts and other submissions: until you ask us to erase them, or we no longer need them</li>
        </ul>
        <p>The cleanup runs once a day, so data can stay up to a day longer than stated.</p>
    </x-legal.section>

    <x-legal.section title="Cookies">
        <p>We use only the cookies the site needs: one for your session, one that protects forms, and one that keeps you signed in for 30 days if you choose that. There are no advertising or analytics cookies.</p>
    </x-legal.section>

    <x-legal.section title="Who else receives data">
        <ul>
            <li>Our hosting provider, {{ config('legal.host') }}, stores the site's data and sends its emails for us. It may keep technical logs that include IP addresses. If its servers are outside Kenya, your data is transferred there.</li>
            <li>The <a class="{{ $link }}" href="/docs">documentation page</a> loads fonts and scripts from Google Fonts, jsDelivr, unpkg and cdnjs. When you open it, these services see your IP address. No other page does this.</li>
            <li>Authorities, if the law requires it.</li>
        </ul>
        <p>We do not sell personal data.</p>
    </x-legal.section>

    <x-legal.section title="How we protect it">
        <p>Only staff can see who sent a submission, and staff accounts need a password and a code from an authenticator app. Passwords are not stored in readable form. No system is perfectly secure.</p>
    </x-legal.section>

    <x-legal.section title="Contact details of institutions">
        <p>We publish email addresses and phone numbers of institutions. They come from contributors and public sources, and are meant to be the institution's own details.</p>
        <p>If your personal details appear there, write to us and we will review your request. The data is open and can be downloaded, so we cannot recall copies that others already have.</p>
    </x-legal.section>

    <x-legal.section title="Your rights">
        <p>You can ask us to:</p>
        <ul>
            <li>tell you how your data is used, and give you a copy</li>
            <li>correct data that is wrong or out of date</li>
            <li>erase your account and remove your email address from your submissions</li>
            <li>stop using your data, if you object</li>
        </ul>
        <p>Write to <a class="{{ $link }}" href="mailto:{{ config('legal.email') }}">{{ config('legal.email') }}</a> from the address concerned, so that we know it is yours. Approved institution data stays published after erasure, but no longer linked to you.</p>
        <p>You can also complain to Kenya's <a class="{{ $link }}" href="https://www.odpc.go.ke/file-a-complaint" rel="noopener">Office of the Data Protection Commissioner</a>.</p>
    </x-legal.section>

    <x-legal.section title="Changes">
        <p>If this page changes, we update the date below.</p>
    </x-legal.section>

    <x-legal.updated />
</x-layouts.base>
