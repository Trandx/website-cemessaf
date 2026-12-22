@foreach (['success' => ['alert-success', 'circle-check'], 'error' => ['alert-danger', 'circle-alert'], 'warning' => ['alert-warning', 'triangle-alert'], 'info' => ['alert-info', 'info']] as $key => [$class, $icon])
    @if (session($key))
        <div class="alert {{ $class }} mb-4 mt-4" role="{{ $key === 'error' ? 'alert' : 'status' }}" data-flash>
            <x-icon :name="$icon" /> <span class="flex-1">{{ session($key) }}</span>
            <button type="button" class="opacity-70 hover:opacity-100" data-flash-close aria-label="Masquer"><x-icon name="x" class="[--icon-size:1rem]" /></button>
        </div>
    @endif
@endforeach
@if ($errors->any() && ! $errors->has('throttle'))
    <div class="alert alert-danger mb-4 mt-4" role="alert">
        <x-icon name="circle-alert" />
        <div><p>Le formulaire contient {{ $errors->count() > 1 ? $errors->count().' erreurs' : 'une erreur' }}. Corrigez les champs signalés.</p></div>
    </div>
@endif
@error('throttle')<div class="alert alert-danger mb-4 mt-4" role="alert"><x-icon name="circle-alert" /> {{ $message }}</div>@enderror
