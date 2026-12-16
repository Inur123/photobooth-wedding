titip.moment

{{ $greeting }}

@foreach ($introLines as $line)
{{ $line }}
@endforeach

{{ $actionText }}
{!! $actionUrl !!}

Tautan berlaku selama {{ $minutes }} menit.

@foreach ($outroLines as $line)
{{ $line }}
@endforeach

Butuh bantuan? kontak@titipmoment.id
