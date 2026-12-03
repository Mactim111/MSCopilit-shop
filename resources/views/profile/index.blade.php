@extends('layouts.main')

@section('title', 'Личные данные')

@section('content')

{{-- Хлебные крошки --}}
<div class="max-w-[1500px] py-[24px] mx-auto flex items-center text-[13px] text-[#7b7979]">
    <x-breadcrumbs :items="[
        ['title' => 'Главная', 'url' => route('home')],
        ['title' => 'Личный кабинет', 'url' => route('profile')],
        ['title' => 'Личные данные'],
    ]" />
</div>


{{-- Основная двухколоночная часть --}}

<div class="max-w-[1500px] mx-auto mb-[70px] mt-6 flex flex-col items-start gap-6 md:flex-row">

    <x-profile-sidebar active="personal" :tab-mode="true" />

    <main class="w-full min-w-0 max-w-[1152px] flex-1">
        <section data-profile-panel="personal"
                    class="w-full rounded-[10px] border border-[#e5e5e5] p-5 text-left md:p-8">
            <h1 class="mb-8 text-left text-[26px] font-semibold text-[#231f20]">Личные данные</h1>

            <form action="{{ route('profile.update') }}"
                    method="POST"
                    novalidate
                    class="text-left"
                    data-profile-personal-form>
                @csrf
                <div class="mb-8 grid grid-cols-1 gap-x-[14px] gap-y-8 sm:grid-cols-2 lg:grid-cols-3">
                    <div class="max-w-[350px]">
                        <label for="profile-name" class="mb-2 block text-[13px] text-[#231f20] font-semibold">
                            Имя <span class="text-[#DC092E] font-semibold">*</span>
                        </label>
                        <input id="profile-name" name="name" required maxlength="60"
                                value="{{ old('name', $user->name) }}"
                                class="h-[47px] w-full rounded-[10px] border border-[#bdbbbc] bg-white px-4 pt-[14px] pb-3 text-left text-[14px] text-[#231f20] outline-none focus:border-black"
                                data-profile-editable>
                        <p class="mt-1 hidden text-[12px] text-[#dc092e]" data-profile-field-error="name"></p>
                    </div>

                    <div class="max-w-[350px]">
                        <span class="mb-2 block text-[13px] text-[#231f20] font-semibold">
                            Пол <span class="text-[#DC092E] font-semibold">*</span>
                        </span>
                        <div class="flex h-[47px] w-full items-center gap-4" role="radiogroup" aria-label="Пол">
                            <label class="flex h-full cursor-pointer items-center gap-2 text-[15px] text-[#231f20]">
                                <input class="peer sr-only" type="radio" name="gender" value="male"
                                        @checked(old('gender', $user->gender) === 'male') required data-profile-editable>
                                <span class="relative flex h-5 w-5 items-center justify-center rounded-full border border-[#e5e5e5] bg-white after:hidden after:h-[6px] after:w-[6px] after:rounded-full after:bg-white peer-checked:border-[#dc092e] peer-checked:bg-[#dc092e] peer-checked:after:block"></span>
                                Мужской
                            </label>
                            <label class="flex h-full cursor-pointer items-center gap-2 text-[15px] text-[#231f20]">
                                <input class="peer sr-only" type="radio" name="gender" value="female"
                                        @checked(old('gender', $user->gender) === 'female') required data-profile-editable>
                                <span class="relative flex h-5 w-5 items-center justify-center rounded-full border border-[#e5e5e5] bg-white after:hidden after:h-[6px] after:w-[6px] after:rounded-full after:bg-white peer-checked:border-[#dc092e] peer-checked:bg-[#dc092e] peer-checked:after:block"></span>
                                Женский
                            </label>
                        </div>
                        <p class="mt-1 hidden text-[12px] text-[#dc092e]" data-profile-field-error="gender"></p>
                    </div>

                    <div class="max-w-[350px]">
                        <div class="mb-2 flex items-center justify-between text-[13px] text-[#231f20]">
                            <label for="profile-phone" class="font-semibold">Телефон <span class="text-[#DC092E] font-semibold">*</span></label>
                            <button type="button" data-open-contact-modal="phone"
                                    class="cursor-pointer text-[14px] text-[#007EFF] transition-all duration-200 hover:text-[#0064cc]">
                                Изменить
                            </button>
                        </div>
                        <div class="relative">
                            <input id="profile-phone" value="{{ $user->phone }}" readonly
                                class="h-[47px] w-full cursor-not-allowed rounded-[10px] border border-[#bdbbbc] bg-white px-4 py-3 text-left text-[14px] text-[#9f9d9e] outline-none">
                        </div>
                    </div>

                    <div class="max-w-[350px]">
                        <label for="profile-last-name" class="mb-2 block text-[13px] text-[#231f20] font-semibold">Фамилия</label>
                        <input id="profile-last-name" name="last_name" maxlength="60"
                                value="{{ old('last_name', $user->last_name) }}"
                                class="h-[47px] w-full rounded-[10px] border border-[#bdbbbc] bg-white px-4 pt-[14px] pb-3 text-left text-[14px] text-[#231f20] outline-none focus:border-black"
                                data-profile-editable>
                        <p class="mt-1 hidden text-[12px] text-[#dc092e]" data-profile-field-error="last_name"></p>
                    </div>

                    <div class="max-w-[350px]">
                        <div class="mb-2 flex items-center justify-between text-[13px] text-[#231f20]">
                            <label for="profile-birth-date" class="font-semibold">Дата рождения</label>
                            <button type="button"
                                    class="{{ $user->birth_date ? '' : 'hidden' }} text-[14px] text-[#007EFF] transition-all duration-200 hover:text-[#0064cc] cursor-pointer"
                                    data-birthday-clear>
                                Удалить
                            </button>
                        </div>
                        <div class="relative">
                            <input id="profile-birth-date" name="birth_date" readonly
                                    value="{{ old('birth_date') ? \Illuminate\Support\Carbon::parse(old('birth_date'))->format('d.m.Y') : $user->birth_date?->format('d.m.Y') }}"
                                    placeholder="ДД.ММ.ГГГГ"
                                    class="h-[47px] w-full cursor-pointer rounded-[10px] border border-[#bdbbbc] bg-white px-4 pt-[14px] pb-3 text-left text-[14px] text-[#231f20] placeholder:text-[#9f9d9e] outline-none focus:border-black"
                                    data-birthday-input data-profile-editable>
                            <span class="pointer-events-none absolute right-[14px] top-1/2 -translate-y-1/2">
                                @include('products.icons.calendar')
                            </span>
                        </div>
                        <p class="mt-1 hidden text-[12px] text-[#dc092e]" data-profile-field-error="birth_date"></p>
                    </div>

                    <div class="max-w-[350px]">
                        <div class="mb-2 flex items-center justify-between text-[13px] text-[#231f20]">
                            <label for="profile-email" class="font-semibold">Email <span class="text-[#DC092E] font-semibold">*</span></label>
                            <button type="button" data-open-contact-modal="email"
                                    class="cursor-pointer text-[14px] text-[#007EFF] transition-all duration-200 hover:text-[#0064cc]">
                                Изменить
                            </button>
                        </div>
                        <div class="relative">
                            <input id="profile-email" value="{{ $user->email }}" readonly
                                    class="h-[47px] w-full cursor-not-allowed rounded-[10px] border border-[#bdbbbc] bg-[#f2f2f2] px-4 pt-[14px] pb-3 text-left text-[14px] text-[#9f9d9e] outline-none">
                        </div>
                    </div>
                </div>

                <p class="mb-4 hidden text-[13px] text-[#dc092e]" role="alert" data-profile-form-error></p>
                <button type="submit" disabled
                        class="h-[47px] w-[207px] cursor-not-allowed rounded-[10px] border border-[#bdbbbc] bg-[#bdbbbc] text-center text-[15px] font-semibold text-white transition-colors duration-200 disabled:cursor-not-allowed enabled:cursor-pointer enabled:hover:bg-[#a80723]"
                        data-profile-save>
                    Сохранить
                </button>
            </form>
        </section>

        @foreach([
            'bonuses' => 'Мои бонусы',
            'notifications' => 'Настройки уведомлений',
            'store' => 'Любимый магазин',
        ] as $tab => $title)
            <section data-profile-panel="{{ $tab }}"
                        class="hidden w-full rounded-[10px] border border-[#e5e5e5] p-8 text-left">
                <h1 class="mb-4 text-[15px] font-semibold text-[#231f20]">{{ $title }}</h1>
                <p class="text-[15px] text-[#8c8c8c]">Раздел будет добавлен позже.</p>
            </section>
        @endforeach
    </main>
</div>

<div class="fixed inset-0 z-[1300] {{ $errors->has('phone') || session('phone_change_step') === 'phone' ? 'flex' : 'hidden' }} items-center justify-center bg-[#231f20bf] px-4 py-4"
        role="dialog" aria-modal="true" aria-labelledby="change-phone-title"
        aria-hidden="{{ $errors->has('phone') || session('phone_change_step') === 'phone' ? 'false' : 'true' }}"
        data-contact-modal="phone"
        data-open-on-load="{{ $errors->has('phone') || session('phone_change_step') === 'phone' ? 'true' : 'false' }}">
    <form action="{{ route('profile.phone.update') }}" method="POST" novalidate
            class="relative w-full max-w-[415px] rounded-[10px] bg-white px-6 py-8 text-left sm:px-[50px]"
            data-contact-form="phone">
        @csrf
        <button type="submit" form="cancel-phone-change-form" data-contact-modal-close aria-label="Закрыть окно"
                class="absolute right-[10px] top-[10px] flex h-[31px] w-[31px] cursor-pointer items-center justify-center text-[#231f20] hover:text-[#dc092e]">
            <svg class="h-[26.6px] w-[26.6px]" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                <path d="M3 3l14 14M17 3L3 17" stroke="currentColor" stroke-width="1.5"/>
            </svg>
        </button>
        <div class="flex flex-col gap-6">
            <h2 id="change-phone-title" class="pr-8 text-[24px] font-bold text-nowrap text-[#231f20]">
                Привязать новый телефон
            </h2>
            <div>
                <label for="change-phone" class="mb-2 block text-[15px] text-[#231f20]">
                    Телефон <span class="font-bold text-[#dc092e]">*</span>
                </label>
                <input id="change-phone" name="phone" type="tel" inputmode="tel" autocomplete="tel"
                        value="{{ old('phone', $phoneChangeVerification?->phone) }}" placeholder="+375 (__) ___-__-__"
                        maxlength="19" required
                        pattern="\+375 \([0-9]{2}\) [0-9]{3}-[0-9]{2}-[0-9]{2}"
                        class="h-[50px] w-full rounded-[10px] border {{ $errors->has('phone') ? 'border-[#dc092e]' : 'border-[#bdbbbc]' }} bg-white px-4 text-left text-[14px] text-[#231f20] outline-none transition-colors placeholder:text-[#bdbbbc] focus:border-[#231f20]"
                        data-contact-input="phone"
                        data-server-invalid="{{ $errors->has('phone') ? 'true' : 'false' }}"
                        aria-invalid="{{ $errors->has('phone') ? 'true' : 'false' }}">
                <p class="mt-1 text-[15px] leading-5 text-[#dc092e] {{ $errors->has('phone') ? '' : 'hidden' }}"
                        role="alert" data-contact-error="phone">{{ $errors->first('phone') }}</p>
            </div>
            <div class="mt-2">
                <button type="submit" disabled
                        class="h-[50px] w-full cursor-not-allowed rounded-[10px] border border-[#bdbbbc] bg-[#bdbbbc] text-center text-[15px] font-semibold text-white transition-colors duration-200 disabled:cursor-not-allowed enabled:cursor-pointer enabled:hover:bg-[#a80723]"
                        data-contact-submit>
                    Получить код
                </button>
                <p class="mt-6 text-[14px] text-[#231f20]">
                    <span class="font-bold text-[#dc092e]">*</span>
                    Поля обязательные для заполнения
                </p>
            </div>
        </div>
    </form>
</div>

<form id="cancel-phone-change-form" action="{{ route('profile.phone.cancel') }}" method="POST"
        class="hidden" data-cancel-contact-form="phone">
    @csrf
</form>

@include('profile.partials.phone-change-code-modal')
@include('profile.partials.phone-change-success-modal')

<div class="fixed inset-0 z-[1300] {{ $errors->has('email') ? 'flex' : 'hidden' }} items-center justify-center bg-[#231f20bf] px-4 py-4"
        role="dialog" aria-modal="true" aria-labelledby="change-email-title"
        aria-hidden="{{ $errors->has('email') ? 'false' : 'true' }}"
        data-contact-modal="email" data-open-on-load="{{ $errors->has('email') ? 'true' : 'false' }}">
    <form action="{{ route('profile.email.update') }}" method="POST" novalidate
            class="relative w-full max-w-[512px] rounded-[10px] bg-white px-6 py-8 text-left sm:px-[50px]"
            data-contact-form="email">
        @csrf
        <button type="submit" form="cancel-email-change-form" data-contact-modal-close aria-label="Закрыть окно"
                class="absolute right-[10px] top-[10px] flex h-[31px] w-[31px] cursor-pointer items-center justify-center text-[#231f20] hover:text-[#dc092e]">
            <svg class="h-[26.6px] w-[26.6px]" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                <path d="M3 3l14 14M17 3L3 17" stroke="currentColor" stroke-width="1.5"/>
            </svg>
        </button>
        <div class="flex flex-col gap-6">
            <div>
                <h2 id="change-email-title" class="pr-8 text-[24px] font-bold text-nowrap text-[#231f20] text-center">
                    Привязать новый Email
                </h2>
            </div>
            <div class="text-3.75 text-left text-[#231f20]">
                Внесите адрес электронной почты, чтобы узнавать о снижении цены на любимые товары, новинках, персональных скидках и начислении бонусов.
            </div>
            <div>
                <label for="change-email" class="mb-1 block text-[15px] text-[#231f20]">
                    Email <span class="font-bold text-[#dc092e]">*</span>
                </label>
                <input id="change-email" name="email" type="email" inputmode="email" autocomplete="email"
                        value="{{ old('email', $emailChangeVerification?->email) }}" required maxlength="255"
                        pattern="[^@\s]+@[^@\s]+\.[^@\s]+"
                        class="h-[50px] w-full rounded-[10px] border {{ $errors->has('email') ? 'border-[#dc092e]' : 'border-[#bdbbbc]' }} bg-white px-4 text-left text-[14px] text-[#231f20] outline-none transition-colors focus:border-[#231f20]"
                        data-contact-input="email"
                        data-server-invalid="{{ $errors->has('email') ? 'true' : 'false' }}"
                        aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}">
                <p class="text-[15px] leading-5 text-[#dc092e] {{ $errors->has('email') ? '' : 'hidden' }}"
                        role="alert" data-contact-error="email">{{ $errors->first('email') }}</p>
            </div>
            <div class="mt-2">
                <button type="submit" disabled
                        class="h-[50px] w-full cursor-not-allowed rounded-[10px] border border-[#bdbbbc] bg-[#bdbbbc] text-center text-[15px] font-semibold text-white transition-colors duration-200 disabled:cursor-not-allowed enabled:cursor-pointer enabled:hover:bg-[#a80723]"
                        data-contact-submit>
                    Получить код
                </button>
                <p class="mt-6 text-[14px] text-[#231f20]">
                    <span class="font-bold text-[#dc092e]">*</span>
                    Поля обязательные для заполнения
                </p>
            </div>
        </div>
    </form>
</div>

<form id="cancel-email-change-form" action="{{ route('profile.email.cancel') }}" method="POST"
        class="hidden" data-cancel-contact-form="email">
    @csrf
</form>

@include('profile.partials.email-change-code-modal')
@include('profile.partials.email-change-success-modal')

<div class="fixed inset-0 z-[1200] hidden items-center justify-center bg-[#231f20bf] px-4 py-4"
        role="dialog" aria-modal="true" aria-labelledby="profile-save-success-title" data-profile-success-modal>
    <div class="relative flex h-[188px] w-[432px] max-w-full flex-col justify-center rounded-[10px] bg-white py-8 pl-[50px] pr-10">
        <button type="button" data-profile-success-close aria-label="Закрыть окно"
                class="absolute right-[10px] top-[10px] flex h-[31px] w-[31px] cursor-pointer items-center justify-center text-[#231f20] hover:text-[#dc092e]">
            <svg class="h-[26.6px] w-[26.6px]" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                <path d="M3 3l14 14M17 3L3 17" stroke="currentColor" stroke-width="1.5"/>
            </svg>
        </button>
        <div class="flex w-full flex-col gap-4">
            <p id="profile-save-success-title" class="mb-4 text-center text-[24px] text-[#231f20] font-bold text-nowrap">
                Данные успешно обновлены</p>
            <button type="button" data-profile-success-close
                    class="h-[48px] w-full cursor-pointer rounded-[10px] border border-[#dc092e] bg-[#dc092e] px-[14px] py-3 text-center text-[15px] font-semibold text-white 
                    transition-colors duration-200 hover:bg-[#a80723] hover:border-[#a80723] focus:bg-[#a80723] focus:border-[#dc092e]">
                OK
            </button>
        </div>
    </div>
</div>

<div class="fixed z-[100] hidden h-[268px] w-[261px] rounded-[3px] border border-[#d6d6d6] bg-white px-2 py-[6px] shadow-sm"
        data-birthday-calendar aria-label="Календарь даты рождения">
    <span class="absolute -top-[7px] left-1/2 hidden h-3 w-3 -translate-x-1/2 rotate-45 border-l border-t border-[#d6d6d6] bg-white"
            data-calendar-arrow="top"></span>
    <span class="absolute -bottom-[7px] left-1/2 hidden h-3 w-3 -translate-x-1/2 rotate-45 border-b border-r border-[#d6d6d6] bg-white"
            data-calendar-arrow="bottom"></span>
    <div class="relative z-[1] bg-white">
        <div class="mb-2 flex h-8 items-center justify-between gap-2">
            <button type="button" aria-label="Предыдущий месяц" data-calendar-prev
                    class="flex h-7 w-7 items-center justify-center text-[#8c8c8c] hover:text-[#231f20]">
                @include('products.icons.chevron-left-thin')
            </button>
            <div class="flex min-w-0 flex-1 items-center justify-center gap-12 text-[12px]">
                <button type="button" data-calendar-month
                        class="min-w-[72px] rounded-[4px] px-2 py-2 text-center hover:bg-[#f6f6f6]">
                </button>
                <button type="button" data-calendar-year
                        class="min-w-[48px] rounded-[4px] px-2 py-2 text-center hover:bg-[#f6f6f6]">
                </button>
            </div>
            <button type="button" aria-label="Следующий месяц" data-calendar-next
                    class="flex h-7 w-7 items-center justify-center text-[#8c8c8c] hover:text-[#231f20]">
                @include('products.icons.chevron-right-thin')
            </button>
        </div>
        <div class="h-[210px]" data-calendar-content></div>
    </div>
</div>

@endsection
