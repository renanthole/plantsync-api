@if (config('legal.contact_email'))
    pelo e-mail <a href="mailto:{{ config('legal.contact_email') }}">{{ config('legal.contact_email') }}</a>
@else
    pelo canal de atendimento da instituição em que você trabalha
@endif
