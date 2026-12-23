<x-guest-layout>
    <div class="mb-5">
        <h1 class="text-lg font-semibold text-ink dark:text-parchment-50">Create Student Account</h1>
        <p class="text-sm text-walnut-400 dark:text-walnut-200">Register with your student ID and email to access the library portal.</p>
    </div>

    <div x-data="documentScanner">
        <form method="POST" action="{{ route('register') }}" enctype="multipart/form-data" class="space-y-4">
            @csrf

            <!-- Student ID -->
            <div>
                <x-input-label for="student_id" :value="__('Student ID')" />
                <x-text-input id="student_id" class="block mt-1 w-full" type="text" name="student_id" :value="old('student_id')" required autofocus autocomplete="off" autocorrect="off" autocapitalize="characters" spellcheck="false" enterkeyhint="next" @if($errors->has('student_id')) aria-invalid="true" aria-describedby="student-id-error" @else aria-invalid="false" @endif />
                <x-input-error id="student-id-error" :messages="$errors->get('student_id')" class="mt-2" />
            </div>

            <!-- Name -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <x-input-label for="firstname" :value="__('First Name')" />
                    <x-text-input id="firstname" class="block mt-1 w-full" type="text" name="firstname" :value="old('firstname')" required autocomplete="given-name" />
                    <x-input-error :messages="$errors->get('firstname')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="lastname" :value="__('Last Name')" />
                    <x-text-input id="lastname" class="block mt-1 w-full" type="text" name="lastname" :value="old('lastname')" required autocomplete="family-name" />
                    <x-input-error :messages="$errors->get('lastname')" class="mt-2" />
                </div>
            </div>

            <!-- Email Address -->
            <div>
                <x-input-label for="email" :value="__('Email')" />
                <x-text-input id="email" class="block mt-1 w-full" type="email" name="email" :value="old('email')" required autocomplete="username" autocorrect="off" autocapitalize="none" spellcheck="false" enterkeyhint="next" @if($errors->has('email')) aria-invalid="true" aria-describedby="email-error" @else aria-invalid="false" @endif />
                <x-input-error id="email-error" :messages="$errors->get('email')" class="mt-2" />
            </div>

            <!-- Password -->
            <div>
                <x-input-label for="password" :value="__('Password')" />
                <x-text-input id="password" class="block mt-1 w-full"
                                type="password"
                                name="password"
                                minlength="8"
                                enterkeyhint="next"
                                required autocomplete="new-password" aria-describedby="password-hint" />
                <p id="password-hint" class="field-hint">Use at least 8 characters.</p>
                <x-input-error id="password-error" :messages="$errors->get('password')" class="mt-2" />
            </div>

            <!-- Confirm Password -->
            <div>
                <x-input-label for="password_confirmation" :value="__('Confirm Password')" />
                <x-text-input id="password_confirmation" class="block mt-1 w-full"
                                type="password"
                                name="password_confirmation" required autocomplete="new-password" />
                <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
            </div>

            <!-- Student ID document -->
            <div class="pt-1">
                <x-input-label for="document" :value="__('Student ID Document')" />
                <p class="mt-0.5 text-xs leading-snug text-walnut-600">
                    Scan or upload a clear photo of your school ID. A librarian reviews it before your account is verified.
                </p>

                <input x-ref="fileInput" id="document" name="document" type="file"
                    accept="image/jpeg,image/png,image/webp,application/pdf" class="sr-only"
                    x-on:change="onFileChange($event)" />

                <div x-show="!attached" class="mt-2 grid grid-cols-1 gap-2 sm:grid-cols-2">
                    <button type="button" x-on:click="openScanner()"
                        class="btn btn-secondary w-full">
                        <x-icon name="camera" class="h-4 w-4" />
                        Scan with camera
                    </button>
                    <button type="button" x-on:click="$refs.fileInput.click()"
                        class="btn btn-secondary w-full">
                        <x-icon name="upload" class="h-4 w-4" />
                        Upload a file
                    </button>
                </div>

                <div x-show="attached" x-cloak
                    class="mt-2 flex items-center gap-3 rounded-lg border border-parchment-300 bg-parchment-50/70 p-2.5">
                    <template x-if="preview && !previewIsPdf">
                        <img :src="preview" alt="Selected document preview"
                            class="h-14 w-14 shrink-0 rounded-md border border-parchment-300 object-cover" />
                    </template>
                    <template x-if="previewIsPdf">
                        <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-md border border-parchment-300 bg-parchment-100 text-burgundy-600">
                            <x-icon name="file" class="h-6 w-6" />
                        </span>
                    </template>

                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-medium text-ink" x-text="fileName" :title="fileName"></p>
                        <p class="text-xs text-walnut-500">
                            <span x-text="fileSize"></span> &middot; ready for librarian review
                        </p>
                    </div>

                    <div class="flex shrink-0 items-center gap-1">
                        <button type="button" x-on:click="openScanner()"
                            class="btn btn-ghost btn-icon" title="Scan again" aria-label="Scan again">
                            <x-icon name="camera" class="h-4 w-4" />
                        </button>
                        <button type="button" x-on:click="$refs.fileInput.click()"
                            class="btn btn-ghost btn-icon" title="Choose another file" aria-label="Choose another file">
                            <x-icon name="upload" class="h-4 w-4" />
                        </button>
                        <button type="button" x-on:click="clearFile()"
                            class="btn btn-ghost btn-icon" title="Remove document" aria-label="Remove document">
                            <x-icon name="close" class="h-4 w-4" />
                        </button>
                    </div>
                </div>

                <p x-show="error" x-text="error" x-cloak class="error-text"></p>
                <x-input-error :messages="$errors->get('document')" class="mt-2" />
            </div>

            <div class="flex flex-col-reverse gap-3 pt-2 sm:flex-row sm:items-center sm:justify-between">
                <a class="text-center font-script text-2xl font-semibold leading-none text-[#71552f] underline decoration-[#a8844f]/60 underline-offset-4 transition hover:text-[#4a3013] sm:text-left" href="{{ route('login') }}">
                    {{ __('Already registered?') }}
                </a>

                <x-primary-button class="w-full justify-center sm:w-auto">
                    {{ __('Register') }}
                </x-primary-button>
            </div>
        </form>

        <!-- Camera scanner -->
        <dialog x-ref="scannerPanel" closedby="any" aria-labelledby="scanner-title"
            class="parchment-dialog w-full max-w-lg p-0"
            x-on:close="open = false">
            <div class="relative w-full overflow-hidden rounded-xl border border-parchment-300 bg-paper shadow-warm-lg">
                <div class="flex items-center gap-2 border-b border-parchment-200 px-4 py-3">
                    <span class="flex h-8 w-8 items-center justify-center rounded-full bg-brass-500/15 text-brass-700">
                        <x-icon name="camera" class="h-4 w-4" />
                    </span>
                    <div class="min-w-0">
                        <h2 id="scanner-title" class="font-serif text-base font-semibold text-ink">Scan Student ID</h2>
                        <p class="text-xs text-walnut-500">Lay the ID flat and fill the frame with it.</p>
                    </div>
                    <button type="button" x-on:click="closeScanner()"
                        class="btn btn-ghost btn-icon ml-auto" aria-label="Close scanner">
                        <x-icon name="close" class="h-4 w-4" />
                    </button>
                </div>

                <div class="relative bg-walnut-950">
                    <video x-ref="video" x-show="!captured" autoplay playsinline muted
                        class="aspect-[4/3] w-full object-cover"></video>
                    <img x-show="captured" x-cloak :src="capturedImage" alt="Captured document preview"
                        class="aspect-[4/3] w-full bg-walnut-950 object-contain" />
                    <canvas x-ref="canvas" class="hidden"></canvas>

                    <!-- Framing guide -->
                    <div x-show="streaming && !captured" class="pointer-events-none absolute inset-5 rounded-lg border-2 border-dashed border-parchment-100/80">
                        <span class="absolute left-1/2 top-1/2 h-6 w-6 -translate-x-1/2 -translate-y-1/2 rounded-full border-2 border-parchment-100/60"></span>
                    </div>

                    <div x-show="starting && !captured" x-cloak
                        class="absolute inset-0 flex flex-col items-center justify-center gap-2 bg-walnut-950/80 text-parchment-100">
                        <span class="h-6 w-6 animate-spin rounded-full border-2 border-parchment-200/40 border-t-parchment-100"></span>
                        <span class="text-xs font-medium">Opening the camera&hellip;</span>
                    </div>
                </div>

                <div class="space-y-3 px-4 py-3">
                    <p x-show="error" x-text="error" x-cloak class="rounded-lg bg-burgundy-600/10 px-3 py-2 text-xs font-medium text-burgundy-700"></p>

                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <button type="button" x-on:click="closeScanner()" class="btn btn-ghost btn-sm">
                            Cancel
                        </button>

                        <div class="flex items-center gap-2">
                            <button type="button" x-show="!captured" x-on:click="$refs.fileInput.click()"
                                class="btn btn-secondary btn-sm">
                                <x-icon name="upload" class="h-4 w-4" />
                                Upload instead
                            </button>

                            <button type="button" x-show="!captured && streaming" x-on:click="capture()"
                                class="btn btn-primary btn-sm">
                                <x-icon name="camera" class="h-4 w-4" />
                                Capture
                            </button>

                            <button type="button" x-show="captured" x-cloak x-on:click="retake()"
                                class="btn btn-secondary btn-sm">
                                <x-icon name="refresh" class="h-4 w-4" />
                                Retake
                            </button>

                            <button type="button" x-show="captured" x-cloak x-on:click="useCapture()"
                                :disabled="preparing" class="btn btn-primary btn-sm">
                                <span x-show="!preparing" class="flex items-center gap-2">
                                    <x-icon name="check" class="h-4 w-4" />
                                    Use scan
                                </span>
                                <span x-show="preparing" x-cloak class="flex items-center gap-2">
                                    <span class="h-3.5 w-3.5 animate-spin rounded-full border-2 border-parchment-50/40 border-t-parchment-50"></span>
                                    Preparing&hellip;
                                </span>
                            </button>
                        </div>
                    </div>

                    <p class="flex items-center gap-1.5 text-[11px] leading-snug text-walnut-400">
                        <x-icon name="shield-check" class="h-3.5 w-3.5 shrink-0 text-moss-600" />
                        Stored privately; only library staff can review this document.
                    </p>
                </div>
            </div>
        </dialog>
    </div>
</x-guest-layout>
