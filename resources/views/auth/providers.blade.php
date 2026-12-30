<div class="provider-list">
    @foreach (['google' => 'Google'] as $provider => $label)
        <a class="provider-button" href="{{ route('social.redirect', $provider) }}">Continue with {{ $label }}</a>
    @endforeach
</div>
