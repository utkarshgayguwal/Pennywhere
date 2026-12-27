Hello,

{!! $intro !!}

{!! $url !!}

@foreach ($notes as $note)
{!! $note !!}

@endforeach
{!! config('app.name') !!}
