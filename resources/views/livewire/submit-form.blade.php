<div class="flex flex-col gap-6">
    @if ($submitted)
        <x-filament::section icon="heroicon-o-check-circle" icon-color="success">
            <x-slot name="heading">{{ __('feedback::feedback.receipt.heading') }}</x-slot>

            <div class="flex flex-col gap-4 text-sm leading-6">
                <p>
                    {{ __('feedback::feedback.receipt.reference') }}
                    <strong>{{ $reference }}</strong>
                </p>

                @if ($threadUrl)
                    <div class="bg-primary-50 ring-primary-600/10 dark:bg-primary-950 rounded-xl p-4 ring-1">
                        <p class="font-medium">{{ __('feedback::feedback.receipt.link') }}</p>
                        <p class="mt-1 text-gray-600 dark:text-gray-400">
                            {{ __('feedback::feedback.receipt.link_help') }}
                            {{ $emailed ? __('feedback::feedback.receipt.emailed') : __('feedback::feedback.receipt.not_emailed') }}
                        </p>
                        <a href="{{ $threadUrl }}" class="text-primary-600 mt-3 block break-all underline">
                            {{ $threadUrl }}
                        </a>
                    </div>
                @else
                    <p class="text-gray-600 dark:text-gray-400">
                        {{ __('feedback::feedback.receipt.no_link') }}
                    </p>
                @endif

                <div>
                    <x-filament::button wire:click="again" color="gray" outlined>
                        {{ __('feedback::feedback.receipt.again') }}
                    </x-filament::button>
                </div>
            </div>
        </x-filament::section>
    @else
        <div>
            <h1 class="text-2xl font-semibold tracking-tight">{{ __('feedback::feedback.form.heading') }}</h1>
            <p class="mt-1 text-sm text-gray-500">
                {{ __('feedback::feedback.form.intro') }}
            </p>
        </div>

        <form wire:submit="submit" class="flex flex-col gap-6">
            <x-filament::section>
                <div class="flex flex-col gap-5">
                    <div class="grid gap-5 sm:grid-cols-3">
                        <label class="flex flex-col gap-1.5 sm:col-span-1">
                            <span class="text-sm font-medium">{{ __('feedback::feedback.form.topic') }}</span>
                            <x-filament::input.wrapper :valid="! $errors->has('category')">
                                <x-filament::input.select wire:model="category">
                                    <option value="">{{ __('feedback::feedback.form.choose') }}</option>
                                    @foreach ($categories as $option)
                                        <option value="{{ $option }}">{{ $option }}</option>
                                    @endforeach
                                </x-filament::input.select>
                            </x-filament::input.wrapper>
                        </label>

                        <label class="flex flex-col gap-1.5 sm:col-span-2">
                            <span class="text-sm font-medium">
                                {{ __('feedback::feedback.form.subject') }}
                                <span class="text-danger-600">*</span>
                            </span>
                            <x-filament::input.wrapper :valid="! $errors->has('title')">
                                <x-filament::input
                                    type="text"
                                    wire:model="title"
                                    maxlength="120"
                                    placeholder="{{ __('feedback::feedback.form.subject_placeholder') }}"
                                />
                            </x-filament::input.wrapper>
                            @error('title')
                                <span class="text-danger-600 text-xs">{{ $message }}</span>
                            @enderror
                        </label>
                    </div>

                    <label class="flex flex-col gap-1.5">
                        <span class="text-sm font-medium">
                            {{ __('feedback::feedback.form.message') }}
                            <span class="text-danger-600">*</span>
                        </span>
                        <textarea
                            wire:model="message"
                            rows="6"
                            maxlength="5000"
                            placeholder="{{ __('feedback::feedback.form.message_placeholder') }}"
                            class="focus:ring-primary-600 block w-full rounded-lg border-0 bg-white px-3 py-2 text-sm shadow-sm ring-1 ring-gray-950/10 focus:ring-2 dark:bg-white/5 dark:ring-white/20"
                        ></textarea>
                        @error('message')
                            <span class="text-danger-600 text-xs">{{ $message }}</span>
                        @enderror
                    </label>
                </div>
            </x-filament::section>

            <x-filament::section icon="heroicon-o-eye-slash">
                <x-slot name="heading">{{ __('feedback::feedback.form.visibility') }}</x-slot>

                <div class="flex flex-col gap-4">
                    <div class="grid gap-3 sm:grid-cols-2">
                        <label
                            @class(['flex cursor-pointer flex-col gap-1 rounded-xl p-4 ring-1 transition', 'bg-primary-50 ring-primary-600 ring-2' => $is_anonymous !== '1', 'ring-gray-950/10 hover:bg-gray-50' => $is_anonymous === '1'])
                        >
                            <span class="flex items-center gap-2 text-sm font-medium">
                                <input type="radio" wire:model.live="is_anonymous" value="0" class="text-primary-600" />
                                {{ __('feedback::feedback.form.named') }}
                            </span>
                            <span class="text-xs text-gray-500">
                                {{ __('feedback::feedback.form.named_help') }}
                            </span>
                        </label>

                        <label
                            @class(['flex cursor-pointer flex-col gap-1 rounded-xl p-4 ring-1 transition', 'bg-primary-50 ring-primary-600 ring-2' => $is_anonymous === '1', 'ring-gray-950/10 hover:bg-gray-50' => $is_anonymous !== '1'])
                        >
                            <span class="flex items-center gap-2 text-sm font-medium">
                                <input type="radio" wire:model.live="is_anonymous" value="1" class="text-primary-600" />
                                {{ __('feedback::feedback.form.anonymous') }}
                            </span>
                            <span class="text-xs text-gray-500">
                                {{ __('feedback::feedback.form.anonymous_help') }}
                            </span>
                        </label>
                    </div>

                    @if ($is_anonymous === '1')
                        <div
                            class="bg-primary-50 text-primary-900 ring-primary-600/20 dark:bg-primary-950 dark:text-primary-100 flex gap-3 rounded-xl p-4 text-xs leading-5 ring-1"
                        >
                            <x-filament::icon icon="heroicon-o-information-circle" class="size-5 shrink-0" />
                            <p>
                                {{ __('feedback::feedback.form.anonymity') }}
                                {{ auth()->check() ? __('feedback::feedback.form.anonymity_member') : __('feedback::feedback.form.anonymity_guest') }}
                            </p>
                        </div>
                    @elseif (! auth()->check())
                        <label class="flex flex-col gap-1.5">
                            <span class="text-sm font-medium">
                                {{ __('feedback::feedback.form.name') }}
                                <span class="text-gray-400">{{ __('feedback::feedback.form.optional') }}</span>
                            </span>
                            <x-filament::input.wrapper>
                                <x-filament::input type="text" wire:model="name" maxlength="120" />
                            </x-filament::input.wrapper>
                        </label>
                    @endif
                </div>
            </x-filament::section>

            <x-filament::section icon="heroicon-o-envelope">
                <x-slot name="heading">{{ __('feedback::feedback.form.replies') }}</x-slot>

                <div class="flex flex-col gap-4">
                    <label class="flex items-start gap-3 text-sm">
                        <input type="checkbox" wire:model.live="wants_replies" class="text-primary-600 mt-1 rounded" />
                        <span>
                            <span class="font-medium">{{ __('feedback::feedback.form.wants_replies') }}</span>
                            <span class="block text-xs text-gray-500">
                                {{ __('feedback::feedback.form.wants_replies_help') }}
                            </span>
                        </span>
                    </label>

                    @if ($wants_replies)
                        <label class="flex flex-col gap-1.5">
                            <span class="text-sm font-medium">
                                {{ __('feedback::feedback.form.email') }}
                                <span class="text-gray-400">{{ __('feedback::feedback.form.optional') }}</span>
                            </span>
                            <x-filament::input.wrapper :valid="! $errors->has('contact_email')">
                                <x-filament::input
                                    type="email"
                                    wire:model="contact_email"
                                    placeholder="you@example.com"
                                />
                            </x-filament::input.wrapper>
                            @error('contact_email')
                                <span class="text-danger-600 text-xs">{{ $message }}</span>
                            @enderror

                            <span class="text-xs text-gray-500">
                                {{ __('feedback::feedback.form.email_help') }}
                            </span>
                        </label>
                    @endif
                </div>
            </x-filament::section>

            <input
                type="text"
                wire:model="website"
                tabindex="-1"
                autocomplete="off"
                class="hidden"
                aria-hidden="true"
            />

            @error('throttle')
                <p class="text-danger-600 text-sm">{{ $message }}</p>
            @enderror

            <div class="flex items-center justify-between gap-4">
                <p class="text-xs text-gray-500">
                    @auth
                        {{ __('feedback::feedback.form.signed_in', ['name' => auth()->user()->name]) }}
                    @endauth
                </p>
                <x-filament::button
                    type="submit"
                    size="lg"
                    icon="heroicon-o-paper-airplane"
                    wire:loading.attr="disabled"
                >
                    {{ __('feedback::feedback.form.submit') }}
                </x-filament::button>
            </div>
        </form>
    @endif
</div>
