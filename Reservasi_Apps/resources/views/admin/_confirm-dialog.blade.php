{{-- Shared confirmation dialog for admin actions.
     Requires an Alpine scope with: confirmOpen (bool), confirmTitle, confirmMessage,
     confirmLabel, confirmAction (url), confirmMethod ('PATCH'|'DELETE').
     Usage: <div x-data="{...}" ...> ... @include('admin._confirm-dialog') </div> --}}
<div x-show="confirmOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="admin-confirm-title" @keydown.escape.window="confirmOpen = false">
    <div class="absolute inset-0 bg-ink/80" @click="confirmOpen = false"></div>
    <div class="relative card-lux p-6 max-w-sm w-full shadow-pop" x-transition>
        <h2 id="admin-confirm-title" class="font-display text-xl text-cream" x-text="confirmTitle || 'Are you sure?'"></h2>
        <p class="text-sm text-muted mt-2 leading-relaxed" x-text="confirmMessage || ''"></p>
        <div class="flex flex-col sm:flex-row gap-3 mt-5">
            <button type="button" @click="confirmOpen = false" class="btn-outline-gold btn-compact flex-1">Keep Editing</button>
            <form :action="confirmAction" method="POST" class="flex-1">
                @csrf
                <input type="hidden" name="_method" :value="confirmMethod || 'PATCH'">
                <template x-if="confirmExtra"><input type="hidden" :name="confirmExtra.name" :value="confirmExtra.value"></template>
                <button type="submit" class="btn-danger btn-compact w-full" x-text="confirmLabel || 'Confirm'"></button>
            </form>
        </div>
    </div>
</div>
