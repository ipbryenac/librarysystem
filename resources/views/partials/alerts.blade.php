@if (session('success'))
    <div x-data="{ show: true }" x-show="show" x-transition class="alert alert-success mb-5">
        <x-icon name="check" class="mt-0.5 h-4 w-4 shrink-0" />
        <span>{{ session('success') }}</span>
        <button type="button" class="alert-close" @click="show = false" aria-label="Dismiss">
            <x-icon name="close" class="h-4 w-4" />
        </button>
    </div>
@endif

@if (session('error'))
    <div x-data="{ show: true }" x-show="show" x-transition class="alert alert-error mb-5">
        <x-icon name="alert" class="mt-0.5 h-4 w-4 shrink-0" />
        <span>{{ session('error') }}</span>
        <button type="button" class="alert-close" @click="show = false" aria-label="Dismiss">
            <x-icon name="close" class="h-4 w-4" />
        </button>
    </div>
@endif

@if (session('status'))
    <div x-data="{ show: true }" x-show="show" x-transition class="alert alert-success mb-5">
        <x-icon name="check" class="mt-0.5 h-4 w-4 shrink-0" />
        <span>{{ session('status') }}</span>
        <button type="button" class="alert-close" @click="show = false" aria-label="Dismiss">
            <x-icon name="close" class="h-4 w-4" />
        </button>
    </div>
@endif
