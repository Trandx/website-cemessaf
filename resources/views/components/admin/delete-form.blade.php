@props(['action', 'label'])
<form method="POST" action="{{ $action }}" data-confirm="Supprimer définitivement {{ $label }} ? Cette action est irréversible." data-confirm-label="Supprimer">
    @csrf @method('DELETE')
    <button class="btn btn-ghost btn-icon btn-sm text-danger" title="Supprimer"><x-icon name="trash-2" class="[--icon-size:1rem]" /><span class="sr-only">Supprimer</span></button>
</form>
