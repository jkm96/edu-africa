@php($link = 'text-primary underline underline-offset-2')

<x-layouts.base title="Terms of use" description="The rules for using this site, its API and its data." width="max-w-3xl">
    <x-legal.section title="These terms">
        <p>{{ config('legal.operator') }} (“we”) runs this site and its API. By using them, you accept these terms. If you do not accept them, please do not use the site or the API.</p>
        <p>Our <a class="{{ $link }}" href="{{ route('privacy') }}">privacy page</a> explains how we handle personal data.</p>
    </x-legal.section>

    <x-legal.section title="Check the data before you rely on it">
        <p>Much of the data comes from the public. We review submissions, and some come from partners and are published after automatic checks only. The data can still be wrong, incomplete or out of date.</p>
        <p>It is general information. It is not advice, and not proof that an institution or program is accredited. Before you apply, pay fees, hire someone or make another important decision, check with the institution and the responsible regulator.</p>
        <p>A listing does not mean that we recommend an institution, or that it is connected with us or endorses us.</p>
    </x-legal.section>

    <x-legal.section title="Using the data and the code">
        <p>The data is under <a class="{{ $link }}" href="https://creativecommons.org/licenses/by/4.0/" rel="noopener">CC BY 4.0</a>: you may use it, also commercially, if you give credit, link to the licence and say what you changed. The source code is under the MIT License. These terms do not limit the rights those licences give you.</p>
        <p>Names and logos of institutions belong to their owners and are not covered by the licence.</p>
    </x-legal.section>

    <x-legal.section title="What you send us">
        <p>When you send a submission, you confirm that:</p>
        <ul>
            <li>you have the right to share it, and agree to publish it under CC BY 4.0</li>
            <li>it is accurate as far as you know</li>
            <li>it contains no private person's details, and nothing unlawful, misleading or defamatory</li>
        </ul>
        <p>We may edit, reject or remove any submission. You are responsible for what you send.</p>
    </x-legal.section>

    <x-legal.section title="Fair use">
        <p>Do not get around the request limits, disrupt the service, try to access other people's accounts or data, or use the site unlawfully. We may limit or stop access for anyone who does.</p>
    </x-legal.section>

    <x-legal.section title="Corrections and removal">
        <p>If something here is wrong, breaks the law or infringes your rights, write to <a class="{{ $link }}" href="mailto:{{ config('legal.email') }}">{{ config('legal.email') }}</a>. Say which page or record you mean and what the problem is. We will review it, and correct or remove it where needed. You can also <a class="{{ $link }}" href="{{ route('contribute.home') }}">suggest a correction</a> yourself.</p>
    </x-legal.section>

    <x-legal.section title="No warranty, and limits on liability">
        <p>The site, the API and the data are free and provided “as is” and “as available”. As far as the law allows, we give no warranty of any kind, including that they are accurate, available, or fit for a particular purpose. We may change or stop them at any time.</p>
        <p>As far as the law allows, we and the project's contributors are not liable for any loss or damage that comes from using the site, the API or the data, or from not being able to use them.</p>
        <p>Nothing in these terms excludes liability or removes rights, including consumer rights, where the law does not allow it.</p>
    </x-legal.section>

    <x-legal.section title="Law and disputes">
        <p>The laws of Kenya apply to these terms, and the courts of Kenya decide disputes. Please write to us first, so that we can try to solve the problem.</p>
        <p>If part of these terms is not valid, the rest still applies.</p>
    </x-legal.section>

    <x-legal.section title="Changes">
        <p>We may change these terms. The new version applies from the date below. If you keep using the site after that, you accept it.</p>
    </x-legal.section>

    <x-legal.updated />
</x-layouts.base>
