@props(['cancel', 'label' => 'Enregistrer'])
<div class="sticky bottom-0 z-10 -mx-3 mt-4 flex justify-end gap-2 border-t border-line bg-page/95 px-3 py-2 backdrop-blur sm:-mx-5 sm:px-5">
    <a href="{{ $cancel }}" class="btn btn-ghost">Annuler</a>
    <button type="submit" class="btn btn-primary"><x-icon name="check" /> {{ $label }}</button>
</div>
