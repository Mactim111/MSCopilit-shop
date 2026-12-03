@php
    $phoneChangeAttemptsExhausted = ($phoneChangeVerification?->attempts ?? 0) >= 3
        || session('phone_change_attempts_exhausted', false);
    $phoneChangeCodeModalOpen = !$errors->has('phone') && (
        session('phone_change_step') === 'code'
        || $phoneChangeVerification !== null
    );
@endphp

<div class="fixed inset-0 z-[1300] {{ $phoneChangeCodeModalOpen ? 'flex' : 'hidden' }} items-center justify-center bg-[#231f20bf] px-4 py-4"
        role="dialog" aria-modal="true" aria-labelledby="phone-change-code-title"
        aria-hidden="{{ $phoneChangeCodeModalOpen ? 'false' : 'true' }}"
        data-phone-change-code-modal
        data-open-on-load="{{ $phoneChangeCodeModalOpen ? 'true' : 'false' }}"
        data-resend-at="{{ $phoneChangeVerification?->resend_available_at?->timestamp ?? 0 }}"
        data-attempts-exhausted="{{ $phoneChangeAttemptsExhausted ? 'true' : 'false' }}"
        data-resend-phone="{{ $phoneChangeVerification?->phone ?? '' }}">
    <div class="relative min-h-[408px] w-full max-w-[473px] rounded-[10px] bg-white px-6 py-10 text-left sm:px-[50px]">
        <button type="submit" form="cancel-phone-change-form" data-phone-change-code-close aria-label="Закрыть окно"
                class="absolute right-[10px] top-[10px] flex h-[31px] w-[31px] cursor-pointer items-center justify-center text-[#231f20] hover:text-[#dc092e]">
            <svg class="h-[26.6px] w-[26.6px]" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                <path d="M3 3l14 14M17 3L3 17" stroke="currentColor" stroke-width="1.5"/>
            </svg>
        </button>
        <form id="phone-change-verify-form" action="{{ route('profile.phone.verify') }}" method="POST" novalidate
                data-phone-change-verify-form>
            @csrf
            <h2 id="phone-change-code-title" class="mb-5 text-[24px] text-center font-bold leading-[30px] text-[#231f20]">
                Введите код из Viber/SMS для привязки телефона
            </h2>
            <p class="mb-5 flex flex-nowrap items-center justify-center gap-x-1 whitespace-nowrap text-[15px] text-[#231f20]">
                <span>Отправили на</span>
                <span class="font-medium">{{ $phoneChangeVerification?->phone }}</span>
                <button type="button" data-phone-change-edit
                        class="cursor-pointer text-[#007eff] transition-colors hover:text-[#0064cc]">
                    Изменить
                </button>
            </p>
            <div class="mb-4">
                <div class="border-b border-[#bdbcbd] focus-within:border-[#231f20] mx-19"
                        data-phone-code-wrap>
                    <input type="text" name="code" inputmode="numeric" autocomplete="one-time-code"
                            maxlength="4" pattern="[0-9]{4}" required
                            value="{{ old('code') }}"
                            @disabled($phoneChangeAttemptsExhausted)
                            aria-label="Четырёхзначный код из Viber или SMS"
                            class="h-[74px] w-full border-0 bg-transparent py-[14px] text-center text-[42px] font-normal text-[#231f20] caret-[#231f20] outline-none placeholder:text-transparent"
                            data-phone-change-code>
                </div>
                <p class="mt-2 text-[15px] text-center leading-5 text-[#dc092e] {{ $errors->has('code') ? '' : 'hidden' }}"
                        role="alert" data-phone-code-error>{{ $errors->first('code') }}</p>
            </div>
        </form>
        <div class="flex flex-col">
            <div class="mb-6 text-center text-[15px] leading-5 text-[#231f20]">
                <p>Нет кода? Проверьте папку Бизнес-чаты в Viber</p>
                <div class="mt-1" aria-live="polite">
                    <span class="text-[#231f20]" data-phone-code-countdown>
                        Запросить новый код через <span data-phone-code-countdown-value></span>
                    </span>
                    <form action="{{ route('profile.phone.resend') }}" method="POST">
                        @csrf
                        <button type="submit"
                                class="hidden cursor-pointer text-[#007eff] transition-colors hover:text-[#0064cc]"
                                data-phone-code-resend>
                            Запросить новый код
                        </button>
                    </form>
                </div>
                @if(session('phone_change_resend_error'))
                    <p class="mt-1 text-[15px] leading-5 text-[#dc092e]" role="alert">
                        {{ session('phone_change_resend_error') }}
                    </p>
                @endif
            </div>
            <button type="submit" form="phone-change-verify-form" disabled
                    class="h-[50px] w-full cursor-not-allowed rounded-[10px] border border-[#bdbbbc] bg-[#bdbbbc] text-center text-[15px] font-semibold text-white transition-colors duration-200 disabled:cursor-not-allowed enabled:cursor-pointer enabled:hover:bg-[#a80723]"
                    data-phone-code-submit>
                Подтвердить
            </button>
        </div>
    </div>
</div>
