@php
    $emailChangeAttemptsExhausted = ($emailChangeVerification?->attempts ?? 0) >= 3
        || session('email_change_attempts_exhausted', false);
    $emailChangeCodeModalOpen = !$errors->has('email') && (
        session('email_change_step') === 'code'
        || $emailChangeVerification !== null
    );
@endphp

<div class="fixed inset-0 z-[1300] {{ $emailChangeCodeModalOpen ? 'flex' : 'hidden' }} items-center justify-center bg-[#231f20bf] px-4 py-4"
        role="dialog" aria-modal="true" aria-labelledby="email-change-code-title"
        aria-hidden="{{ $emailChangeCodeModalOpen ? 'false' : 'true' }}"
        data-email-change-code-modal
        data-open-on-load="{{ $emailChangeCodeModalOpen ? 'true' : 'false' }}"
        data-resend-at="{{ $emailChangeVerification?->resend_available_at?->timestamp ?? 0 }}"
        data-attempts-exhausted="{{ $emailChangeAttemptsExhausted ? 'true' : 'false' }}"
        data-resend-email="{{ $emailChangeVerification?->email ?? '' }}">
    <div class="relative w-full max-w-[460px] rounded-[10px] bg-white px-6 py-8 text-left sm:px-[50px]">
        <button type="submit" form="cancel-email-change-form" data-email-change-code-close aria-label="Закрыть окно"
                class="absolute right-[10px] top-[10px] flex h-[31px] w-[31px] cursor-pointer items-center justify-center text-[#231f20] hover:text-[#dc092e]">
            <svg class="h-[26.6px] w-[26.6px]" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                <path d="M3 3l14 14M17 3L3 17" stroke="currentColor" stroke-width="1.5"/>
            </svg>
        </button>
        <form id="email-change-verify-form" action="{{ route('profile.email.verify') }}" method="POST" novalidate
                class="flex flex-col">
            @csrf
            <h2 id="email-change-code-title" class="mb-5 text-[24px] text-center font-bold leading-[30px] text-[#231f20]">
                Введите код из email
            </h2>
            <p class="mb-6 flex flex-nowrap items-center justify-center gap-x-1 whitespace-nowrap text-[15px] text-[#231f20]">
                <span>Отправили на</span>
                <span class="font-medium">{{ $emailChangeVerification?->email }}</span>
                <button type="button" data-email-change-edit
                        class="cursor-pointer text-[#007eff] transition-colors hover:text-[#0064cc]">
                    Изменить
                </button>
            </p>
            <div class="mb-4">
                <div class="border-b border-[#bdbcbd] focus-within:border-[#231f20] mx-19"
                        data-email-code-wrap>
                    <input type="text" name="code" inputmode="numeric" autocomplete="one-time-code"
                            maxlength="4" pattern="[0-9]{4}" required
                            value="{{ old('code') }}"
                            @disabled($emailChangeAttemptsExhausted)
                            aria-label="Четырёхзначный код из письма"
                            class="h-[74px] w-full border-0 bg-transparent py-[14px] text-center text-[42px] font-normal text-[#231f20] caret-[#231f20] outline-none placeholder:text-transparent"
                            data-email-change-code>
                </div>
                <p class="mt-2 text-[15px] text-center leading-5 text-[#dc092e] {{ $errors->has('code') ? '' : 'hidden' }}"
                        role="alert" data-email-code-error>{{ $errors->first('code') }}</p>
            </div>
        </form>
        <div class="flex flex-col">
            <div class="mb-6 text-center text-[15px] leading-5 text-[#231f20]">
                <p>Нет кода? Проверьте папку спам</p>
                <div class="mt-1" aria-live="polite">
                    <span class="text-[#231f20]" data-email-code-countdown>
                        Запросить новый код через <span data-email-code-countdown-value></span>
                    </span>
                    <form action="{{ route('profile.email.resend') }}" method="POST">
                        @csrf
                        <button type="submit"
                                class="hidden cursor-pointer text-[#007eff] transition-colors hover:text-[#0064cc]"
                                data-email-code-resend>
                            Запросить новый код
                        </button>
                    </form>
                </div>
                @if(session('email_change_resend_error'))
                    <p class="mt-1 text-[15px] leading-5 text-[#dc092e]" role="alert">
                        {{ session('email_change_resend_error') }}
                    </p>
                @endif
            </div>
            <button type="submit" form="email-change-verify-form" disabled
                    class="h-[50px] w-full cursor-not-allowed rounded-[10px] border border-[#bdbbbc] bg-[#bdbbbc] text-center text-[15px] font-semibold text-white transition-colors duration-200 disabled:cursor-not-allowed enabled:cursor-pointer enabled:hover:bg-[#a80723]"
                    data-contact-submit data-email-code-submit>
                Подтвердить
            </button>
        </div>
    </div>
</div>
