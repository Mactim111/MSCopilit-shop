<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"
  @if(isset($attributes) && $attributes->isNotEmpty()){{ $attributes }}@endif>
  <!-- Верхний чекбокс (верхняя грань у 0) и линия по центру y=3.75 -->
  <rect x="1.0" y="0.75" width="6.0" height="6.0" rx="1.1" />
  <polyline points="2.35,3.85 3.55,5.05 5.55,2.65" stroke-width="1.35" />
  <line x1="12.0" y1="3.75" x2="23.25" y2="3.75" />

  <!-- Центральный чекбокс (по горизонтальной центральной линии y=12.0) и линия по центру y=12.0 -->
  <rect x="1.0" y="9.0" width="6.0" height="6.0" rx="1.1" />
  <line x1="12.0" y1="12.0" x2="23.25" y2="12.0" />

  <!-- Нижний чекбокс (нижняя грань у 24) и линия по центру y=20.25 -->
  <rect x="1.0" y="17.25" width="6.0" height="6.0" rx="1.1" />
  <line x1="12.0" y1="20.25" x2="23.25" y2="20.25" />
</svg>